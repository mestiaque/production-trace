<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcFabricIssueRequest;
use ME\ProductionTrace\Models\TrcFabricIssue;
use ME\ProductionTrace\Models\TrcFabricRoll;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\FabricDocumentNumberService;
use ME\ProductionTrace\Services\FabricIssueService;

class TrcFabricIssueController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fabric_issue.list');

        $issues = TrcFabricIssue::query()
            ->with(['planLine.planStyle', 'issuedBy'])
            ->withCount('items')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.fabric-issues.index', compact('issues'));
    }

    public function create(Request $request): View
    {
        $this->authorize('trc_fabric_issue.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();

        $selectedPlanLineId = $request->query('plan_line_id');
        $issuableRolls = $selectedPlanLineId
            ? TrcFabricRoll::query()->issuable()->where('plan_line_id', $selectedPlanLineId)->with('receiptItem.fabric')->get()
            : collect();

        return view('production-trace::admin.fabric-issues.create', compact('planLinesOptions', 'selectedPlanLineId', 'issuableRolls'));
    }

    public function store(TrcFabricIssueRequest $request, FabricIssueService $issueService, FabricDocumentNumberService $documentNumbers): RedirectResponse
    {
        try {
            $issue = $issueService->issue($request->validated(), $request->user(), $documentNumbers);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.fabric-issues.show', $issue)->with('success', "Fabric issue {$issue->issue_no} created successfully.");
    }

    public function show(TrcFabricIssue $issue): View
    {
        $this->authorize('trc_fabric_issue.view');

        $issue->load(['planLine.color', 'planLine.planStyle', 'items.roll.receiptItem.fabric', 'issuedBy', 'receivedBy']);

        return view('production-trace::admin.fabric-issues.show', compact('issue'));
    }
}
