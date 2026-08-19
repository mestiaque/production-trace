<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcBundleQcInspectionRequest;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcBundleQcInspection;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\BundleQcService;

/**
 * work/prompt2.md §6 Module 04 — scan-driven bundle QC. Mirrors the
 * fabric-inspection scan-then-inspect flow: scan resolves a bundle code,
 * lands on that bundle's inspection form (also showing its QC history and
 * any open replacement-cutting request), store records the pass/reject and
 * runs the completeness gate via BundleQcService.
 */
class TrcBundleQcController extends Controller
{
    public function index(): View
    {
        $this->authorize('trc_bundle_qc.add');

        return view('production-trace::admin.bundle-qc.index');
    }

    public function resolve(Request $request, BarcodeService $barcodes): RedirectResponse
    {
        $this->authorize('trc_bundle_qc.add');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);

        if (! $barcode || $barcode->type !== 'bundle' || ! $barcode->barcodeable) {
            return redirect()->route('tracing.bundle-qc.index')
                ->with('error', "\"{$request->code}\" is not a registered bundle code.");
        }

        return redirect()->route('tracing.bundle-qc.create', ['bundle_id' => $barcode->barcodeable_id]);
    }

    public function create(Request $request): View
    {
        $this->authorize('trc_bundle_qc.add');

        $bundle = TrcBundle::with(['cutting', 'part', 'size', 'color', 'planLine.planStyle', 'qcInspections.inspector', 'replacementCuttings'])
            ->findOrFail($request->query('bundle_id'));

        $defectTypesOptions = TrcDefectType::query()->active()->orderBy('name')->get();
        $openReplacement = $bundle->replacementCuttings->firstWhere('status', 'cut');
        $balance = $openReplacement
            ? $openReplacement->cut_qty - $openReplacement->received_qty
            : $bundle->bundle_qty - $bundle->ok_qty - $bundle->reject_qty;

        return view('production-trace::admin.bundle-qc.create', compact('bundle', 'defectTypesOptions', 'openReplacement', 'balance'));
    }

    public function store(TrcBundleQcInspectionRequest $request, BundleQcService $bundleQc): RedirectResponse
    {
        $bundle = TrcBundle::findOrFail($request->input('bundle_id'));

        $inspection = $bundleQc->inspect($bundle, $request->validated(), $request->user());

        return redirect()->route('tracing.bundle-qc.show', $inspection)
            ->with('success', "Inspection recorded for bundle {$bundle->bundle_no}.");
    }

    public function show(TrcBundleQcInspection $inspection): View
    {
        $this->authorize('trc_bundle_qc.view');

        $inspection->load(['bundle.cutting', 'bundle.part', 'bundle.size', 'bundle.replacementCuttings', 'defects.defectType', 'inspector']);

        return view('production-trace::admin.bundle-qc.show', compact('inspection'));
    }
}
