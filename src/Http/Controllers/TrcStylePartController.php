<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\MerchandisingTrace\Models\Style;
use ME\ProductionTrace\Http\Requests\TrcStylePartRequest;
use ME\ProductionTrace\Models\TrcPart;
use ME\ProductionTrace\Models\TrcStylePart;

class TrcStylePartController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_style_part.list');

        $styleParts = TrcStylePart::query()
            ->with(['style', 'part'])
            ->when($request->filled('style_id'), fn ($q) => $q->where('style_id', $request->style_id))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stylesOptions = Style::query()->active()->orderBy('name')->get();
        $partsOptions = TrcPart::query()->active()->orderBy('sort_order')->get();

        return view('production-trace::admin.style-parts.index', compact('styleParts', 'stylesOptions', 'partsOptions'));
    }

    public function store(TrcStylePartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcStylePart::create($data);

        return back()->with('success', 'Style/Part mapping created successfully.');
    }

    public function update(TrcStylePartRequest $request, TrcStylePart $stylePart): RedirectResponse
    {
        $stylePart->update($request->validated());

        return back()->with('success', 'Style/Part mapping updated successfully.');
    }

    public function destroy(TrcStylePart $stylePart): RedirectResponse
    {
        $this->authorize('trc_style_part.delete');

        $stylePart->delete();

        return back()->with('success', 'Style/Part mapping deleted successfully.');
    }
}
