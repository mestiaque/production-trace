<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcPartProcessJobRequest;
use ME\ProductionTrace\Http\Requests\TrcPartProcessQcRequest;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcPartProcessJob;
use ME\ProductionTrace\Models\TrcPartProcessJobItem;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcVendor;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\PartProcessJobService;
use ME\ProductionTrace\Services\PartProcessQcService;

/**
 * work/prompt2.md §6 Module 05 — Issue (scan bundles → job), Receive, QC
 * scan, Job close, all against one job's show page rather than separate
 * pages per action, since every action operates on the same job + its
 * items and the operator needs to see running balances while working.
 */
class TrcPartProcessJobController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_part_process.list');

        $jobs = TrcPartProcessJob::query()
            ->with(['vendor', 'planLine.planStyle'])
            ->withCount('items')
            ->when($request->filled('process_type'), fn ($q) => $q->where('process_type', $request->process_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.part-process-jobs.index', compact('jobs'));
    }

    public function create(): View
    {
        $this->authorize('trc_part_process.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();
        $vendorsOptions = TrcVendor::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.part-process-jobs.create', compact('planLinesOptions', 'vendorsOptions'));
    }

    public function store(TrcPartProcessJobRequest $request, PartProcessJobService $jobs): RedirectResponse
    {
        $job = $jobs->createJob($request->validated(), $request->user());

        return redirect()->route('tracing.part-process-jobs.show', $job)->with('success', "Job {$job->job_no} created. Scan bundles to issue them into it.");
    }

    public function show(TrcPartProcessJob $job): View
    {
        $this->authorize('trc_part_process.view');

        $job->load(['vendor', 'planLine.planStyle', 'items.bundle.part', 'items.bundle.size', 'items.qcInspections']);
        $defectTypesOptions = TrcDefectType::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.part-process-jobs.show', compact('job', 'defectTypesOptions'));
    }

    public function addBundle(TrcPartProcessJob $job, Request $request, BarcodeService $barcodes, PartProcessJobService $jobs): RedirectResponse
    {
        $this->authorize('trc_part_process.add');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            return back()->with('error', "\"{$request->code}\" is not a registered bundle code.");
        }

        try {
            $jobs->issueBundle($job, $barcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Bundle {$barcode->code} issued into {$job->job_no}.");
    }

    public function receive(TrcPartProcessJobItem $item, Request $request, PartProcessJobService $jobs): RedirectResponse
    {
        $this->authorize('trc_part_process.receive');

        $request->validate([
            'receive_qty' => ['required', 'integer', 'min:0'],
            'loss_qty' => ['nullable', 'integer', 'min:0'],
            'reject_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $jobs->receive($item, (int) $request->receive_qty, (int) $request->input('loss_qty', 0), (int) $request->input('reject_qty', 0), $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Receipt recorded.');
    }

    public function qc(TrcPartProcessQcRequest $request, PartProcessQcService $qc): RedirectResponse
    {
        $item = TrcPartProcessJobItem::findOrFail($request->input('job_item_id'));

        $data = $request->validated();
        $data['defects'] = collect($data['defects'] ?? [])->filter(fn ($d) => ! empty($d['defect_type_id']))->values()->all();

        try {
            $qc->inspect($item, $data, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "QC recorded for bundle {$item->bundle->bundle_no}.");
    }

    public function close(TrcPartProcessJob $job, Request $request, PartProcessJobService $jobs): RedirectResponse
    {
        $this->authorize('trc_part_process.edit');

        try {
            $jobs->closeJob($job, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Job {$job->job_no} closed.");
    }
}
