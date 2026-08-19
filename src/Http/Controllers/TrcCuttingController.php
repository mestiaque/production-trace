<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcCuttingRequest;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcFabricIssue;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcStylePart;
use ME\ProductionTrace\Services\BundleGenerationService;
use ME\ProductionTrace\Services\CuttingService;

class TrcCuttingController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_cutting.list');

        $cuttings = TrcCutting::query()
            ->with(['planLine.planStyle', 'planLine.color'])
            ->withCount('bundles')
            ->when($request->filled('search'), fn ($q) => $q->where('cut_no', 'like', '%' . $request->search . '%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.cuttings.index', compact('cuttings'));
    }

    public function create(Request $request, CuttingService $cuttingService): View
    {
        $this->authorize('trc_cutting.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();

        $selectedPlanLineId = $request->query('plan_line_id');
        $planLine = null;
        $parts = collect();
        $requiredQtyMatrix = [];
        $fabricIssuesOptions = collect();

        if ($selectedPlanLineId) {
            $planLine = TrcPlanLine::with('planStyle', 'color', 'sizes.size')->findOrFail($selectedPlanLineId);
            $parts = $planLine->planStyle->style_id
                ? TrcStylePart::where('style_id', $planLine->planStyle->style_id)->with('part')->get()
                : collect();

            foreach ($parts as $stylePart) {
                foreach ($planLine->sizes as $planLineSize) {
                    $requiredQtyMatrix[$stylePart->part_id][$planLineSize->size_id] = $cuttingService->requiredQty($planLine, $stylePart->part_id, $planLineSize->size_id);
                }
            }

            $fabricIssuesOptions = TrcFabricIssue::where('plan_line_id', $planLine->id)->get();
        }

        return view('production-trace::admin.cuttings.create', compact('planLinesOptions', 'selectedPlanLineId', 'planLine', 'parts', 'requiredQtyMatrix', 'fabricIssuesOptions'));
    }

    public function store(TrcCuttingRequest $request, CuttingService $cuttingService): RedirectResponse
    {
        try {
            $cutting = $cuttingService->create($request->validated(), $request->user(), (bool) $request->user()->can('trc_cutting.approve'));
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.cuttings.show', $cutting)->with('success', "Cutting {$cutting->cut_no} created successfully.");
    }

    public function show(TrcCutting $cutting): View
    {
        $this->authorize('trc_cutting.view');

        $cutting->load(['planLine.planStyle', 'planLine.color', 'items.part', 'items.size', 'bundles.part', 'bundles.size', 'fabricIssue']);
        $defaultBundleQty = config('production-trace.default_bundle_qty', 10);

        return view('production-trace::admin.cuttings.show', compact('cutting', 'defaultBundleQty'));
    }

    public function generateBundles(TrcCutting $cutting, Request $request, BundleGenerationService $bundleService): RedirectResponse
    {
        $this->authorize('trc_cutting.edit');

        $request->validate(['bundle_size' => ['required', 'integer', 'min:1']]);

        try {
            $created = $bundleService->generate($cutting, (int) $request->bundle_size);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$created} bundle(s) generated successfully.");
    }
}
