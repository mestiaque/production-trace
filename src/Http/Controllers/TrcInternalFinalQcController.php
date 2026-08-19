<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcInternalFinalQcRequest;
use ME\ProductionTrace\Models\TrcAqlTable;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcInternalFinalInspection;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\AqlLookupService;
use ME\ProductionTrace\Services\InternalFinalQcService;

/**
 * work/prompt2.md §6 Module 10 — Internal Final QC (AQL).
 */
class TrcInternalFinalQcController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_internal_final_qc.list');

        $inspections = TrcInternalFinalInspection::query()
            ->with('planLine.planStyle')
            ->when($request->filled('result'), fn ($q) => $q->where('result', $request->result))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.internal-final-qc.index', compact('inspections'));
    }

    public function create(): View
    {
        $this->authorize('trc_internal_final_qc.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();
        $defectTypesOptions = TrcDefectType::query()->active()->stage('final')->orderBy('name')->get();
        $aqlTable = TrcAqlTable::query()->orderBy('lot_min')->get(['lot_min', 'lot_max', 'sample_size', 'aql_level', 'accept_qty', 'reject_qty']);

        return view('production-trace::admin.internal-final-qc.create', compact('planLinesOptions', 'defectTypesOptions', 'aqlTable'));
    }

    public function store(TrcInternalFinalQcRequest $request, InternalFinalQcService $service): RedirectResponse
    {
        try {
            $inspection = $service->inspect($request->validated(), $request->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.internal-final-qc.show', $inspection)
            ->with('success', "Inspection {$inspection->inspection_no} recorded — result: " . strtoupper($inspection->result) . ".");
    }

    public function show(TrcInternalFinalInspection $inspection): View
    {
        $this->authorize('trc_internal_final_qc.view');

        $inspection->load(['planLine.planStyle', 'defects.defectType', 'inspector']);

        return view('production-trace::admin.internal-final-qc.show', compact('inspection'));
    }

    public function lookupAql(Request $request, AqlLookupService $aql): \Illuminate\Http\JsonResponse
    {
        $request->validate(['offered_qty' => ['required', 'integer', 'min:1'], 'aql_level' => ['required', 'numeric']]);

        try {
            $row = $aql->lookup((int) $request->offered_qty, (float) $request->aql_level);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['sample_size' => $row->sample_size, 'accept_qty' => $row->accept_qty, 'reject_qty' => $row->reject_qty]);
    }
}
