<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcBuyerApprovalRequest;
use ME\ProductionTrace\Http\Requests\TrcBuyerInspectionRequest;
use ME\ProductionTrace\Models\TrcBuyerInspection;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\BuyerApprovalGateService;
use ME\ProductionTrace\Services\BuyerApprovalService;
use ME\ProductionTrace\Services\BuyerInspectionService;

/**
 * work/prompt2.md §6 Modules 11 + 12 — Buyer Final QC/Inspection and
 * Buyer Final Approval/Release live on the same show page: an inspection
 * is created first, then approved/released against it, and the
 * "Released for packing" banner (the packing gate) is shown right there.
 */
class TrcBuyerInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_buyer_inspection.list');

        $inspections = TrcBuyerInspection::query()
            ->with(['planLine.planStyle', 'buyer', 'approval'])
            ->when($request->filled('result'), fn ($q) => $q->where('result', $request->result))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.buyer-inspections.index', compact('inspections'));
    }

    public function create(Request $request): View
    {
        $this->authorize('trc_buyer_inspection.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();
        $buyersOptions = \ME\MerchandisingTrace\Models\Buyer::query()->orderBy('name')->get();
        $defectTypesOptions = TrcDefectType::query()->active()->stage('final')->orderBy('name')->get();
        $parent = $request->filled('parent_id') ? TrcBuyerInspection::find($request->query('parent_id')) : null;

        return view('production-trace::admin.buyer-inspections.create', compact('planLinesOptions', 'buyersOptions', 'defectTypesOptions', 'parent'));
    }

    public function store(TrcBuyerInspectionRequest $request, BuyerInspectionService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['defects'] = collect($data['defects'] ?? [])->filter(fn ($d) => ! empty($d['defect_type_id']))->values()->all();

        $parentId = $request->input('parent_inspection_id');
        if ($parentId) {
            $parent = TrcBuyerInspection::findOrFail($parentId);
            $inspection = $service->createReInspection($parent, $data, $request->file('report_file'), $request->user());
        } else {
            $inspection = $service->create($data, $request->file('report_file'), $request->user());
        }

        return redirect()->route('tracing.buyer-inspections.show', $inspection)->with('success', "Inspection {$inspection->inspection_no} recorded.");
    }

    public function reInspectCreate(TrcBuyerInspection $inspection): RedirectResponse
    {
        $this->authorize('trc_buyer_inspection.add');

        return redirect()->route('tracing.buyer-inspections.create', ['parent_id' => $inspection->id]);
    }

    public function show(TrcBuyerInspection $inspection, BuyerApprovalGateService $gate): View
    {
        $this->authorize('trc_buyer_inspection.view');

        $inspection->load(['planLine.planStyle', 'buyer', 'defects.defectType', 'approval', 'parent', 'reInspections']);
        $releasedQty = $gate->releasedQtyForPlanLine($inspection->planLine);

        return view('production-trace::admin.buyer-inspections.show', compact('inspection', 'releasedQty'));
    }

    public function approve(TrcBuyerInspection $inspection, TrcBuyerApprovalRequest $request, BuyerApprovalService $service): RedirectResponse
    {
        try {
            $service->approve($inspection, $request->validated(), $request->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.buyer-inspections.show', $inspection)->with('success', 'Approval/release recorded.');
    }
}
