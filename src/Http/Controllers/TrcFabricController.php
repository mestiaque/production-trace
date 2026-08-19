<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcFabricRequest;
use ME\ProductionTrace\Models\TrcFabric;

class TrcFabricController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fabric.list');

        $fabrics = TrcFabric::query()
            ->when($request->filled('search'), fn ($q) => $q->where('fabric_code', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.fabrics.index', compact('fabrics'));
    }

    public function store(TrcFabricRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcFabric::create($data);

        return back()->with('success', 'Fabric created successfully.');
    }

    public function update(TrcFabricRequest $request, TrcFabric $fabric): RedirectResponse
    {
        $fabric->update($request->validated());

        return back()->with('success', 'Fabric updated successfully.');
    }

    public function destroy(TrcFabric $fabric): RedirectResponse
    {
        $this->authorize('trc_fabric.delete');

        $fabric->delete();

        return back()->with('success', 'Fabric deleted successfully.');
    }
}
