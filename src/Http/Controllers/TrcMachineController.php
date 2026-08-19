<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcMachineRequest;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcMachine;

class TrcMachineController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_machine.list');

        $machines = TrcMachine::query()
            ->with('line')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.machines.index', compact('machines', 'linesOptions'));
    }

    public function store(TrcMachineRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcMachine::create($data);

        return back()->with('success', 'Machine created successfully.');
    }

    public function update(TrcMachineRequest $request, TrcMachine $machine): RedirectResponse
    {
        $machine->update($request->validated());

        return back()->with('success', 'Machine updated successfully.');
    }

    public function destroy(TrcMachine $machine): RedirectResponse
    {
        $this->authorize('trc_machine.delete');

        $machine->delete();

        return back()->with('success', 'Machine deleted successfully.');
    }
}
