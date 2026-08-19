<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcDefectTypeRequest;
use ME\ProductionTrace\Models\TrcDefectType;

class TrcDefectTypeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_defect_type.list');

        $defectTypes = TrcDefectType::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->stage))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.defect-types.index', compact('defectTypes'));
    }

    public function store(TrcDefectTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcDefectType::create($data);

        return back()->with('success', 'Defect type created successfully.');
    }

    public function update(TrcDefectTypeRequest $request, TrcDefectType $defectType): RedirectResponse
    {
        $defectType->update($request->validated());

        return back()->with('success', 'Defect type updated successfully.');
    }

    public function destroy(TrcDefectType $defectType): RedirectResponse
    {
        $this->authorize('trc_defect_type.delete');

        $defectType->delete();

        return back()->with('success', 'Defect type deleted successfully.');
    }
}
