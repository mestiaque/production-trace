<?php

namespace ME\ProductionTrace\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use ME\MerchandisingTrace\Models\Buyer;
use ME\ProductionTrace\Exports\TrcGenericArrayExport;
use ME\ProductionTrace\Http\Requests\TrcQualityActionRequest;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\TrcExtendedReportService;

/**
 * src/work/report.md — the 6 report formats built on top of
 * TrcExtendedReportService. Same index/show/export shape as
 * MerchandisingTrace's ReportController, one generic view per action
 * instead of six bespoke ones.
 */
class TrcExtendedReportController extends Controller
{
    public function index(): View
    {
        $this->authorize('trc_reports.view');

        return view('production-trace::admin.reports.extended.index', [
            'reports' => TrcExtendedReportService::REPORTS,
        ]);
    }

    public function show(Request $request, string $key, TrcExtendedReportService $reports): View
    {
        $this->authorize('trc_reports.view');

        abort_unless(array_key_exists($key, TrcExtendedReportService::REPORTS), 404);

        $filters = $this->filtersFrom($request);
        $data = $reports->run($key, $filters);

        return view('production-trace::admin.reports.extended.show', [
            'key' => $key,
            'title' => TrcExtendedReportService::REPORTS[$key],
            'headers' => $data['headers'],
            'rows' => $data['rows'],
            'filters' => $filters,
            'buyersOptions' => Buyer::query()->active()->orderBy('name')->get(),
            'planLinesOptions' => TrcPlanLine::query()->with('planStyle')->orderByDesc('id')->limit(200)->get(),
            'defectTypesOptions' => $key === 'quality_dhu_rft' ? TrcDefectType::query()->active()->orderBy('name')->get() : collect(),
        ]);
    }

    public function exportExcel(Request $request, string $key, TrcExtendedReportService $reports)
    {
        $this->authorize('trc_reports.view');

        abort_unless(array_key_exists($key, TrcExtendedReportService::REPORTS), 404);

        $data = $reports->run($key, $this->filtersFrom($request));

        return Excel::download(new TrcGenericArrayExport($data['headers'], $data['rows']), "{$key}.xlsx");
    }

    public function exportPdf(Request $request, string $key, TrcExtendedReportService $reports)
    {
        $this->authorize('trc_reports.view');

        abort_unless(array_key_exists($key, TrcExtendedReportService::REPORTS), 404);

        $data = $reports->run($key, $this->filtersFrom($request));

        $pdf = Pdf::loadView('production-trace::admin.reports.extended.pdf', [
            'title' => TrcExtendedReportService::REPORTS[$key],
            'headers' => $data['headers'],
            'rows' => $data['rows'],
        ])->setPaper('a4', 'landscape');

        return $pdf->download("{$key}.pdf");
    }

    public function saveQualityAction(TrcQualityActionRequest $request, TrcExtendedReportService $reports): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $reports->saveQualityAction($data);

        return back()->with('success', 'Quality action saved.');
    }

    private function filtersFrom(Request $request): array
    {
        return array_filter($request->only(['date_from', 'date_to', 'plan_line_id', 'buyer_id', 'po_no']));
    }
}
