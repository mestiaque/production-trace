<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcCapacityPlanRequest;
use ME\ProductionTrace\Models\TrcCapacityPlan;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\CapacityPlanningService;

class TrcCapacityPlanController extends Controller
{
    public function __construct(private CapacityPlanningService $capacityPlanning)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('trc_capacity_plan.list');

        $capacityPlans = TrcCapacityPlan::query()
            ->with(['line', 'planLine'])
            ->when($request->filled('line_id'), fn ($q) => $q->where('line_id', $request->line_id))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('plan_date', $request->date))
            ->orderByDesc('plan_date')
            ->orderBy('line_id')
            ->paginate(30)
            ->withQueryString();

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();
        // planStyle.style.smv feeds the SMV auto-fill in the form — a PO's
        // SMV comes from its style master (set on the style in Merchandising),
        // never re-typed here.
        $planLinesOptions = TrcPlanLine::query()->with('planStyle.style')->latest('id')->limit(200)->get();

        return view('production-trace::admin.capacity-plans.index', compact('capacityPlans', 'linesOptions', 'planLinesOptions'));
    }

    public function store(TrcCapacityPlanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $this->capacityPlanning->save($data);

        return back()->with('success', 'Capacity plan saved successfully — capacity and any manpower shortage were computed automatically.');
    }

    public function update(TrcCapacityPlanRequest $request, TrcCapacityPlan $capacityPlan): RedirectResponse
    {
        $this->capacityPlanning->save($request->validated(), $capacityPlan);

        return back()->with('success', 'Capacity plan updated successfully.');
    }

    public function destroy(TrcCapacityPlan $capacityPlan): RedirectResponse
    {
        $this->authorize('trc_capacity_plan.delete');

        $capacityPlan->delete();

        return back()->with('success', 'Capacity plan deleted successfully.');
    }
}
