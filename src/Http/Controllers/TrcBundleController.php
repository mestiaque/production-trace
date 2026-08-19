<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcBundle;

class TrcBundleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_cutting.list');

        $bundles = TrcBundle::query()
            ->with(['cutting', 'part', 'size', 'color', 'planLine.planStyle'])
            ->when($request->filled('search'), fn ($q) => $q->where('bundle_no', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('cutting_id'), fn ($q) => $q->where('cutting_id', $request->cutting_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.bundles.index', compact('bundles'));
    }
}
