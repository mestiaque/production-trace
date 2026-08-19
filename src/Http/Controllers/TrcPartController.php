<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcPartRequest;
use ME\ProductionTrace\Models\TrcPart;

class TrcPartController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_part.list');

        $parts = TrcPart::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('sort_order')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.parts.index', compact('parts'));
    }

    public function store(TrcPartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcPart::create($data);

        return back()->with('success', 'Part created successfully.');
    }

    public function update(TrcPartRequest $request, TrcPart $part): RedirectResponse
    {
        $part->update($request->validated());

        return back()->with('success', 'Part updated successfully.');
    }

    public function destroy(TrcPart $part): RedirectResponse
    {
        $this->authorize('trc_part.delete');

        $part->delete();

        return back()->with('success', 'Part deleted successfully.');
    }
}
