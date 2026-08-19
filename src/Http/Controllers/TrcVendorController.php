<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcVendorRequest;
use ME\ProductionTrace\Models\TrcVendor;

class TrcVendorController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_vendor.list');

        $vendors = TrcVendor::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.vendors.index', compact('vendors'));
    }

    public function store(TrcVendorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcVendor::create($data);

        return back()->with('success', 'Vendor created successfully.');
    }

    public function update(TrcVendorRequest $request, TrcVendor $vendor): RedirectResponse
    {
        $vendor->update($request->validated());

        return back()->with('success', 'Vendor updated successfully.');
    }

    public function destroy(TrcVendor $vendor): RedirectResponse
    {
        $this->authorize('trc_vendor.delete');

        $vendor->delete();

        return back()->with('success', 'Vendor deleted successfully.');
    }
}
