<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcFabricInspectionRequest;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcFabricInspection;
use ME\ProductionTrace\Models\TrcFabricRoll;
use ME\ProductionTrace\Services\FabricInspectionService;

class TrcFabricInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fabric_inspection.list');

        $inspections = TrcFabricInspection::query()
            ->with(['roll.planLine.color', 'inspector'])
            ->when($request->filled('result'), fn ($q) => $q->where('result', $request->result))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.fabric-inspections.index', compact('inspections'));
    }

    public function create(Request $request): View
    {
        $this->authorize('trc_fabric_inspection.add');

        $roll = TrcFabricRoll::with(['receiptItem.fabric', 'planLine.color'])->findOrFail($request->query('roll_id'));
        $defectTypesOptions = TrcDefectType::query()->active()->stage('fabric')->orderBy('name')->get();
        $threshold = config('production-trace.fabric_qc_pass_threshold', 20);

        return view('production-trace::admin.fabric-inspections.create', compact('roll', 'defectTypesOptions', 'threshold'));
    }

    public function store(TrcFabricInspectionRequest $request, FabricInspectionService $inspectionService): RedirectResponse
    {
        $roll = TrcFabricRoll::findOrFail($request->input('fabric_roll_id'));

        $inspection = $inspectionService->inspect($roll, $request->validated(), $request->user());

        return redirect()->route('tracing.fabric-receipts.show', $roll->receiptItem->fabric_receipt_id)
            ->with('success', "Inspection recorded — roll {$roll->roll_no} is now \"{$inspection->result}\" ({$inspection->points_per_100sqyd} pts/100sqyd).");
    }

    public function show(TrcFabricInspection $inspection): View
    {
        $this->authorize('trc_fabric_inspection.view');

        $inspection->load(['roll.planLine.color', 'roll.receiptItem.fabric', 'defects.defectType', 'inspector']);

        return view('production-trace::admin.fabric-inspections.show', compact('inspection'));
    }
}
