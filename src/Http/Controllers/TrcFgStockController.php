<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcFgStock;
use ME\ProductionTrace\Models\TrcLocation;

/**
 * work/prompt2.md §6 Module 14 — FG stock report: plan / style / color /
 * size / carton / piece / location.
 */
class TrcFgStockController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fg_stock.view');

        $stock = TrcFgStock::query()
            ->with(['planLine.planStyle', 'size', 'color', 'location'])
            ->when($request->filled('location_id'), fn ($q) => $q->where('location_id', $request->location_id))
            ->when($request->filled('plan_line_id'), fn ($q) => $q->where('plan_line_id', $request->plan_line_id))
            ->orderBy('plan_line_id')
            ->paginate(30)
            ->withQueryString();

        $locationsOptions = TrcLocation::query()->orderBy('name')->get();

        return view('production-trace::admin.fg-stock.index', compact('stock', 'locationsOptions'));
    }
}
