<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use ME\ProductionTrace\Exports\TrcDailyKpiExport;
use ME\ProductionTrace\Http\Requests\TrcDailyTargetRequest;
use ME\ProductionTrace\Models\TrcDailyTarget;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\DailyKpiReportService;

/**
 * work/prompt2.md §6 Module 16 — Daily Target/Achievement/DHU report
 * (the report itself, exactly as specified) plus two of the "other
 * required reports" from that section: Order/PO status (#1) and WIP by
 * stage (#2). The remaining ten reports and the three dashboards are a
 * stated scope trim for this pass — each would reasonably be its own
 * follow-up slice; building all of them here would roughly double this
 * phase's size for reports that mostly recombine data already visible on
 * their owning module's own screens (cutting report on Cuttings, bundle
 * ageing on Bundles, etc.).
 */
class TrcReportController extends Controller
{
    public function dailyKpi(Request $request, DailyKpiReportService $service): View
    {
        $this->authorize('trc_reports.view');

        $filters = [
            'date_from' => $request->query('date_from', now()->subDays(6)->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'plan_line_id' => $request->query('plan_line_id'),
            'line_id' => $request->query('line_id'),
            'process' => $request->query('process'),
        ];

        $rows = $service->build($filters);

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();
        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.reports.daily-kpi', array_merge($filters, compact('rows', 'planLinesOptions', 'linesOptions')));
    }

    public function dailyKpiExport(Request $request, DailyKpiReportService $service)
    {
        $this->authorize('trc_reports.view');

        $filters = [
            'date_from' => $request->query('date_from', now()->subDays(6)->toDateString()),
            'date_to' => $request->query('date_to', now()->toDateString()),
            'plan_line_id' => $request->query('plan_line_id'),
            'line_id' => $request->query('line_id'),
            'process' => $request->query('process'),
        ];

        $rows = $service->build($filters);

        return Excel::download(new TrcDailyKpiExport($rows), 'daily-kpi-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function setTarget(TrcDailyTargetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['set_by'] = $request->user()->id;

        TrcDailyTarget::updateOrCreate([
            'date' => $data['date'],
            'stage' => $data['stage'],
            'plan_line_id' => $data['plan_line_id'] ?? null,
            'line_id' => $data['line_id'] ?? null,
            'department_id' => null,
        ], ['target_qty' => $data['target_qty'], 'set_by' => $data['set_by']]);

        return back()->with('success', 'Daily target saved.');
    }

    public function orderStatus(Request $request): View
    {
        $this->authorize('trc_reports.view');

        $planLines = TrcPlanLine::query()
            ->with(['planStyle', 'color', 'sizes.size'])
            ->when($request->filled('plan_line_id'), fn ($q) => $q->where('id', $request->plan_line_id))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $planLinesOptions = TrcPlanLine::query()->with('planStyle')->orderByDesc('id')->limit(200)->get();

        return view('production-trace::admin.reports.order-status', compact('planLines', 'planLinesOptions'));
    }

    public function wip(Request $request): View
    {
        $this->authorize('trc_reports.view');

        $byStage = TrcGarmentUnit::query()
            ->selectRaw('current_stage, COUNT(*) as qty')
            ->where('status', 'active')
            ->groupBy('current_stage')
            ->orderByDesc('qty')
            ->pluck('qty', 'current_stage');

        return view('production-trace::admin.reports.wip', compact('byStage'));
    }
}
