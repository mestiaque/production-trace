<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcTrimRequest;
use ME\ProductionTrace\Models\TrcTrim;

class TrcTrimController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_trim.list');

        $trims = TrcTrim::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.trims.index', compact('trims'));
    }

    public function store(TrcTrimRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcTrim::create($data);

        return back()->with('success', 'Trim created successfully.');
    }

    public function update(TrcTrimRequest $request, TrcTrim $trim): RedirectResponse
    {
        $trim->update($request->validated());

        return back()->with('success', 'Trim updated successfully.');
    }

    public function destroy(TrcTrim $trim): RedirectResponse
    {
        $this->authorize('trc_trim.delete');

        $trim->delete();

        return back()->with('success', 'Trim deleted successfully.');
    }
}
