<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcProductRequest;
use ME\ProductionTrace\Models\TrcProduct;

class TrcProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_product.list');

        $products = TrcProduct::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.products.index', compact('products'));
    }

    public function store(TrcProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcProduct::create($data);

        return back()->with('success', 'Product created successfully.');
    }

    public function update(TrcProductRequest $request, TrcProduct $product): RedirectResponse
    {
        $product->update($request->validated());

        return back()->with('success', 'Product updated successfully.');
    }

    public function destroy(TrcProduct $product): RedirectResponse
    {
        $this->authorize('trc_product.delete');

        $product->delete();

        return back()->with('success', 'Product deleted successfully.');
    }
}
