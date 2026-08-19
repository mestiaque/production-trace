<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcPackingListRequest;
use ME\ProductionTrace\Models\TrcPackingList;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\BuyerApprovalGateService;
use ME\ProductionTrace\Services\CartonService;
use ME\ProductionTrace\Services\PackingListService;

/**
 * work/prompt2.md §6 Module 13 Screen 1 — Packing List create + ratio
 * builder; carton creation/scan lives in TrcCartonController (Screen 2).
 */
class TrcPackingListController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_packing_list.list');

        $packingLists = TrcPackingList::query()
            ->with(['planLine.planStyle', 'buyer'])
            ->withCount('cartons')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.packing-lists.index', compact('packingLists'));
    }

    public function create(): View
    {
        $this->authorize('trc_packing_list.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();

        return view('production-trace::admin.packing-lists.create', compact('planLinesOptions'));
    }

    public function store(TrcPackingListRequest $request, PackingListService $service): RedirectResponse
    {
        $packingList = $service->create($request->validated(), $request->user());

        return redirect()->route('tracing.packing-lists.show', $packingList)->with('success', "Packing list {$packingList->pl_no} created.");
    }

    public function show(TrcPackingList $packingList, BuyerApprovalGateService $gate): View
    {
        $this->authorize('trc_packing_list.view');

        $packingList->load(['planLine.planStyle', 'planLine.sizes.size', 'buyer', 'ratios.size', 'cartons' => fn ($q) => $q->orderBy('carton_no')]);
        $sizesOptions = $packingList->planLine->sizes;

        $releasedQty = $gate->releasedQtyForPlanLine($packingList->planLine);
        $packedQty = (int) \ME\ProductionTrace\Models\TrcPlanLineSize::where('plan_line_id', $packingList->planLine->id)->sum('packed_qty');

        return view('production-trace::admin.packing-lists.show', compact('packingList', 'sizesOptions', 'releasedQty', 'packedQty'));
    }

    public function setRatios(TrcPackingList $packingList, Request $request, PackingListService $service): RedirectResponse
    {
        $this->authorize('trc_packing_list.add');

        $request->validate([
            'ratios' => ['required', 'array'],
            'ratios.*.size_id' => ['required', 'integer'],
            'ratios.*.ratio_qty' => ['required', 'integer', 'min:1'],
        ]);

        $rows = collect($request->input('ratios'))->map(fn ($r) => ['size_id' => $r['size_id'], 'color_id' => null, 'ratio_qty' => $r['ratio_qty']])->all();
        $service->setRatios($packingList, $rows, $request->user());

        return back()->with('success', 'Packing ratio saved.');
    }

    public function openCarton(TrcPackingList $packingList, Request $request, CartonService $cartons): RedirectResponse
    {
        $this->authorize('trc_carton.add');

        $carton = $cartons->openCarton($packingList, $request->user());

        return redirect()->route('tracing.cartons.show', $carton);
    }

    public function complete(TrcPackingList $packingList, Request $request, CartonService $cartons): RedirectResponse
    {
        $this->authorize('trc_packing_list.add');

        try {
            $cartons->completePackingList($packingList, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Packing list {$packingList->pl_no} marked completed.");
    }
}
