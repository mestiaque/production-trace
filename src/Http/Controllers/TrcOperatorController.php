<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcOperatorRequest;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperator;

class TrcOperatorController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_operator.list');

        $operators = TrcOperator::query()
            ->with('line')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%')->orWhere('card_no', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.operators.index', compact('operators', 'linesOptions'));
    }

    public function store(TrcOperatorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcOperator::create($data);

        return back()->with('success', 'Operator created successfully.');
    }

    public function update(TrcOperatorRequest $request, TrcOperator $operator): RedirectResponse
    {
        $operator->update($request->validated());

        return back()->with('success', 'Operator updated successfully.');
    }

    public function destroy(TrcOperator $operator): RedirectResponse
    {
        $this->authorize('trc_operator.delete');

        $operator->delete();

        return back()->with('success', 'Operator deleted successfully.');
    }
}
