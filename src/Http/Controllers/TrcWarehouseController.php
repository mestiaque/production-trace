<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcWarehouseRequest;
use ME\ProductionTrace\Models\TrcWarehouse;

class TrcWarehouseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_warehouse.list');

        $warehouses = TrcWarehouse::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.warehouses.index', compact('warehouses'));
    }

    public function store(TrcWarehouseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcWarehouse::create($data);

        return back()->with('success', 'Warehouse created successfully.');
    }

    public function update(TrcWarehouseRequest $request, TrcWarehouse $warehouse): RedirectResponse
    {
        $warehouse->update($request->validated());

        return back()->with('success', 'Warehouse updated successfully.');
    }

    public function destroy(TrcWarehouse $warehouse): RedirectResponse
    {
        $this->authorize('trc_warehouse.delete');

        $warehouse->delete();

        return back()->with('success', 'Warehouse deleted successfully.');
    }
}
