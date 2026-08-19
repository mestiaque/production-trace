<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcGarmentProcessJobRequest;
use ME\ProductionTrace\Http\Requests\TrcGarmentProcessQcRequest;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcGarmentProcessJob;
use ME\ProductionTrace\Models\TrcGarmentProcessJobItem;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcVendor;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\GarmentProcessJobService;
use ME\ProductionTrace\Services\GarmentProcessQcService;

/**
 * work/prompt2.md §6 Module 08 (P10) — Washing & Garment Print. Same
 * single-show-page pattern as TrcPartProcessJobController from P7: scan
 * to issue, inline receive/QC forms per piece, close.
 */
class TrcGarmentProcessJobController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_garment_process.list');

        $jobs = TrcGarmentProcessJob::query()
            ->with(['vendor', 'planLine.planStyle'])
            ->withCount('items')
            ->when($request->filled('process_type'), fn ($q) => $q->where('process_type', $request->process_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.garment-process-jobs.index', compact('jobs'));
    }

    public function create(): View
    {
        $this->authorize('trc_garment_process.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();
        $vendorsOptions = TrcVendor::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.garment-process-jobs.create', compact('planLinesOptions', 'vendorsOptions'));
    }

    public function store(TrcGarmentProcessJobRequest $request, GarmentProcessJobService $jobs): RedirectResponse
    {
        $job = $jobs->createJob($request->validated(), $request->user());

        return redirect()->route('tracing.garment-process-jobs.show', $job)->with('success', "Job {$job->job_no} created. Scan garment pieces to issue them into it.");
    }

    public function show(TrcGarmentProcessJob $job): View
    {
        $this->authorize('trc_garment_process.view');

        $job->load(['vendor', 'planLine.planStyle', 'items.garmentUnit.planLineSize.size', 'items.qcInspections']);
        $defectTypesOptions = TrcDefectType::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.garment-process-jobs.show', compact('job', 'defectTypesOptions'));
    }

    public function addGarment(TrcGarmentProcessJob $job, Request $request, BarcodeService $barcodes, GarmentProcessJobService $jobs): RedirectResponse
    {
        $this->authorize('trc_garment_process.add');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            return back()->with('error', "\"{$request->code}\" is not a registered garment piece code.");
        }

        try {
            $jobs->issueGarment($job, $barcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Piece {$barcode->code} issued into {$job->job_no}.");
    }

    public function receive(TrcGarmentProcessJobItem $item, Request $request, GarmentProcessJobService $jobs): RedirectResponse
    {
        $this->authorize('trc_garment_process.receive');

        $request->validate(['outcome' => ['required', 'string', 'in:received,loss,reject']]);

        try {
            $jobs->receive($item, $request->outcome, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Receipt recorded.');
    }

    public function qc(TrcGarmentProcessQcRequest $request, GarmentProcessQcService $qc): RedirectResponse
    {
        $item = TrcGarmentProcessJobItem::findOrFail($request->input('job_item_id'));

        $data = $request->validated();
        $data['defects'] = collect($data['defects'] ?? [])->filter(fn ($d) => ! empty($d['defect_type_id']))->values()->all();

        try {
            $qc->inspect($item, $data, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "QC recorded for piece {$item->garmentUnit->code}.");
    }

    public function close(TrcGarmentProcessJob $job, Request $request, GarmentProcessJobService $jobs): RedirectResponse
    {
        $this->authorize('trc_garment_process.edit');

        try {
            $jobs->closeJob($job, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Job {$job->job_no} closed.");
    }
}
