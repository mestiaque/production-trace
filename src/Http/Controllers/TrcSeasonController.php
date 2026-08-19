<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcSeasonRequest;
use ME\ProductionTrace\Models\TrcSeason;

class TrcSeasonController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_season.list');

        $seasons = TrcSeason::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.seasons.index', compact('seasons'));
    }

    public function store(TrcSeasonRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcSeason::create($data);

        return back()->with('success', 'Season created successfully.');
    }

    public function update(TrcSeasonRequest $request, TrcSeason $season): RedirectResponse
    {
        $season->update($request->validated());

        return back()->with('success', 'Season updated successfully.');
    }

    public function destroy(TrcSeason $season): RedirectResponse
    {
        $this->authorize('trc_season.delete');

        $season->delete();

        return back()->with('success', 'Season deleted successfully.');
    }
}
