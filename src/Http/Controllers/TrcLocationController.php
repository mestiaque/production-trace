<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcLocationRequest;
use ME\ProductionTrace\Models\TrcLocation;
use ME\ProductionTrace\Models\TrcWarehouse;

class TrcLocationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_location.list');

        $locations = TrcLocation::query()
            ->with('warehouse')
            ->when($request->filled('warehouse_id'), fn ($q) => $q->where('warehouse_id', $request->warehouse_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $warehousesOptions = TrcWarehouse::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.locations.index', compact('locations', 'warehousesOptions'));
    }

    public function store(TrcLocationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcLocation::create($data);

        return back()->with('success', 'Location created successfully.');
    }

    public function update(TrcLocationRequest $request, TrcLocation $location): RedirectResponse
    {
        $location->update($request->validated());

        return back()->with('success', 'Location updated successfully.');
    }

    public function destroy(TrcLocation $location): RedirectResponse
    {
        $this->authorize('trc_location.delete');

        $location->delete();

        return back()->with('success', 'Location deleted successfully.');
    }
}
