<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\MerchandisingTrace\Models\Style;
use ME\ProductionTrace\Http\Requests\TrcStyleWorkflowRequest;
use ME\ProductionTrace\Models\TrcStyleWorkflow;
use ME\ProductionTrace\Models\TrcWorkflowStage;

class TrcStyleWorkflowController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_style_workflow.list');

        $styleWorkflows = TrcStyleWorkflow::query()
            ->with(['style', 'workflowStage'])
            ->when($request->filled('style_id'), fn ($q) => $q->where('style_id', $request->style_id))
            ->orderByRaw('style_id is null desc')
            ->orderBy('sequence')
            ->paginate(30)
            ->withQueryString();

        $stylesOptions = Style::query()->active()->orderBy('name')->get();
        $workflowStageOptions = TrcWorkflowStage::query()->active()->orderBy('sequence')->get();

        return view('production-trace::admin.style-workflows.index', compact('styleWorkflows', 'stylesOptions', 'workflowStageOptions'));
    }

    public function store(TrcStyleWorkflowRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        TrcStyleWorkflow::create($data);

        return back()->with('success', 'Style workflow route step created successfully.');
    }

    public function update(TrcStyleWorkflowRequest $request, TrcStyleWorkflow $styleWorkflow): RedirectResponse
    {
        $styleWorkflow->update($request->validated());

        return back()->with('success', 'Style workflow route step updated successfully.');
    }

    public function destroy(TrcStyleWorkflow $styleWorkflow): RedirectResponse
    {
        $this->authorize('trc_style_workflow.delete');

        $styleWorkflow->delete();

        return back()->with('success', 'Style workflow route step deleted successfully.');
    }
}
