<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcWorkflowStageRequest;
use ME\ProductionTrace\Models\TrcWorkflowStage;

class TrcWorkflowStageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_workflow_stage.list');

        $workflowStages = TrcWorkflowStage::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->orderBy('sequence')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.workflow-stages.index', compact('workflowStages'));
    }

    public function store(TrcWorkflowStageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcWorkflowStage::create($data);

        return back()->with('success', 'Workflow stage created successfully.');
    }

    public function update(TrcWorkflowStageRequest $request, TrcWorkflowStage $workflowStage): RedirectResponse
    {
        $workflowStage->update($request->validated());

        return back()->with('success', 'Workflow stage updated successfully.');
    }

    public function destroy(TrcWorkflowStage $workflowStage): RedirectResponse
    {
        $this->authorize('trc_workflow_stage.delete');

        $workflowStage->delete();

        return back()->with('success', 'Workflow stage deleted successfully.');
    }
}
