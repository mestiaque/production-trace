<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ME\MerchandisingTrace\Models\Buyer;
use ME\MerchandisingTrace\Models\Color;
use ME\MerchandisingTrace\Models\Style;
use ME\ProductionTrace\Http\Requests\TrcProductionPlanRequest;
use ME\ProductionTrace\Models\TrcFabric;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcProduct;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Models\TrcSeason;
use ME\ProductionTrace\Models\TrcSizeGroup;
use ME\ProductionTrace\Services\PlanBuilderService;
use ME\ProductionTrace\Services\PlanConfirmService;
use ME\ProductionTrace\Services\PlanNumberService;

class TrcProductionPlanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_production_plan.list');

        $plans = TrcProductionPlan::query()
            ->with(['buyer', 'product', 'season'])
            ->withCount('styles')
            ->when($request->filled('search'), fn ($q) => $q->where('plan_no', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.production-plans.index', compact('plans'));
    }

    public function create(): View
    {
        $this->authorize('trc_production_plan.add');

        return view('production-trace::admin.production-plans.create', $this->formOptions());
    }

    public function store(TrcProductionPlanRequest $request, PlanNumberService $planNumbers, PlanBuilderService $planBuilder): RedirectResponse
    {
        $data = $request->validated();

        $plan = DB::transaction(function () use ($data, $planNumbers, $planBuilder) {
            $plan = TrcProductionPlan::create([
                'plan_no' => $planNumbers->next(),
                'buyer_id' => $data['buyer_id'],
                'product_id' => $data['product_id'],
                'season_id' => $data['season_id'] ?? null,
                'size_group_id' => $data['size_group_id'],
                'up_date' => $data['up_date'],
                'order_ref' => $data['order_ref'] ?? null,
                'status' => 'draft',
                'remarks' => $data['remarks'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $planBuilder->saveStyles($plan, $data['styles']);

            return $plan;
        });

        return redirect()->route('tracing.production-plans.show', $plan)->with('success', "Plan {$plan->plan_no} created successfully.");
    }

    public function show(TrcProductionPlan $plan): View
    {
        $this->authorize('trc_production_plan.view');

        $plan->load(['buyer', 'product', 'season', 'sizeGroup.items.size', 'styles.style', 'styles.lines.color', 'styles.lines.fabric', 'styles.lines.sizes.size', 'styles.lines.sizes.garmentUnits']);

        return view('production-trace::admin.production-plans.show', compact('plan'));
    }

    public function edit(TrcProductionPlan $plan): View
    {
        $this->authorize('trc_production_plan.edit');

        $plan->load(['styles.lines.sizes']);

        return view('production-trace::admin.production-plans.edit', ['plan' => $plan] + $this->formOptions());
    }

    public function update(TrcProductionPlanRequest $request, TrcProductionPlan $plan, PlanBuilderService $planBuilder): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $plan, $planBuilder) {
            $plan->update([
                'buyer_id' => $data['buyer_id'],
                'product_id' => $data['product_id'],
                'season_id' => $data['season_id'] ?? null,
                'size_group_id' => $data['size_group_id'],
                'up_date' => $data['up_date'],
                'order_ref' => $data['order_ref'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            // Full-replace styles/lines/sizes on every save — simpler and safe
            // pre-confirm; once confirmed, garment_units already exist and
            // are keyed off plan_line_size id, so deleting+recreating lines
            // here would orphan them. Editing after confirm is blocked in
            // the view (no edit link shown) — see show.blade.php.
            $plan->styles()->delete();
            $planBuilder->saveStyles($plan, $data['styles']);
        });

        return redirect()->route('tracing.production-plans.show', $plan)->with('success', "Plan {$plan->plan_no} updated successfully.");
    }

    public function confirm(TrcProductionPlan $plan, PlanConfirmService $confirmService): RedirectResponse
    {
        $this->authorize('trc_production_plan.approve');

        try {
            $confirmService->confirm($plan);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.production-plans.show', $plan)->with('success', "Plan {$plan->plan_no} confirmed — garment piece codes generated.");
    }

    public function destroy(TrcProductionPlan $plan): RedirectResponse
    {
        $this->authorize('trc_production_plan.delete');

        if ($plan->status !== 'draft') {
            return back()->with('error', 'Only a draft plan can be deleted.');
        }

        $plan->delete();

        return redirect()->route('tracing.production-plans.index')->with('success', 'Plan deleted successfully.');
    }

    public function labels(TrcProductionPlan $plan): View
    {
        $this->authorize('trc_production_plan.view');

        $units = TrcGarmentUnit::query()
            ->whereIn('plan_line_size_id', $plan->styles()
                ->join('trc_plan_lines', 'trc_plan_lines.plan_style_id', '=', 'trc_plan_styles.id')
                ->join('trc_plan_line_sizes', 'trc_plan_line_sizes.plan_line_id', '=', 'trc_plan_lines.id')
                ->pluck('trc_plan_line_sizes.id'))
            ->with(['planLineSize.size', 'planLineSize.planLine.color', 'planLineSize.planLine.planStyle'])
            ->orderBy('id')
            ->get();

        return view('production-trace::admin.production-plans.labels', compact('plan', 'units'));
    }

    private function formOptions(): array
    {
        return [
            'buyersOptions' => Buyer::query()->active()->orderBy('name')->get(),
            'productsOptions' => TrcProduct::query()->active()->orderBy('name')->get(),
            'seasonsOptions' => TrcSeason::query()->active()->orderBy('year', 'desc')->get(),
            'sizeGroupsOptions' => TrcSizeGroup::query()->active()->with('items.size')->orderBy('name')->get(),
            'stylesOptions' => Style::query()->active()->orderBy('name')->get(),
            'colorsOptions' => Color::query()->active()->orderBy('name')->get(),
            'fabricsOptions' => TrcFabric::query()->active()->orderBy('fabric_code')->get(),
        ];
    }
}
