<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcReplacementCutting;
use ME\ProductionTrace\Services\ReplacementCuttingService;

/**
 * work/prompt2.md §6 Module 04 — requests are auto-raised by BundleQcService
 * when a bundle QC pass comes up short; this controller is only the cutting
 * department's side of closing them (entering how much was actually cut).
 */
class TrcReplacementCuttingController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_replacement_cutting.list');

        $requests = TrcReplacementCutting::query()
            ->with(['bundle.cutting', 'bundle.part', 'bundle.size', 'requestedBy', 'cutBy'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.replacement-cuttings.index', compact('requests'));
    }

    public function recordCut(TrcReplacementCutting $replacementCutting, Request $request, ReplacementCuttingService $service): RedirectResponse
    {
        $this->authorize('trc_replacement_cutting.edit');

        $request->validate(['cut_qty' => ['required', 'integer', 'min:1']]);

        $service->recordCut($replacementCutting, (int) $request->cut_qty, $request->user());

        return back()->with('success', "Recorded {$request->cut_qty} pcs cut for {$replacementCutting->ref_no}. Re-scan the bundle in Bundle QC to receive it.");
    }
}
