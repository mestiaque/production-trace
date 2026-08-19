<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcDepartmentRequest;
use ME\ProductionTrace\Models\TrcDepartment;

class TrcDepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_department.list');

        $departments = TrcDepartment::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.departments.index', compact('departments'));
    }

    public function store(TrcDepartmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcDepartment::create($data);

        return back()->with('success', 'Department created successfully.');
    }

    public function update(TrcDepartmentRequest $request, TrcDepartment $department): RedirectResponse
    {
        $department->update($request->validated());

        return back()->with('success', 'Department updated successfully.');
    }

    public function destroy(TrcDepartment $department): RedirectResponse
    {
        $this->authorize('trc_department.delete');

        $department->delete();

        return back()->with('success', 'Department deleted successfully.');
    }
}
