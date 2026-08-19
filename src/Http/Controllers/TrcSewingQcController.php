<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcSewingQcBatchRequest;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcReworkLog;
use ME\ProductionTrace\Models\TrcSewingQcDefect;
use ME\ProductionTrace\Models\TrcSewingQcInspection;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\SewingQcService;

/**
 * work/prompt2.md §6 Module 07 — QC station: scan piece (endline) or enter
 * qty for traffic-light (inline), plus a DHU/Pareto report.
 */
class TrcSewingQcController extends Controller
{
    public function endline(Request $request): View
    {
        $this->authorize('trc_sewing_qc.add');

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();
        $defectTypesOptions = TrcDefectType::query()->active()->stage('sewing')->orderBy('name')->get();

        return view('production-trace::admin.sewing-qc.endline', [
            'linesOptions' => $linesOptions,
            'defectTypesOptions' => $defectTypesOptions,
            'lineId' => $request->query('line_id'),
        ]);
    }

    public function endlineStore(Request $request, BarcodeService $barcodes, SewingQcService $sewingQc): RedirectResponse
    {
        $this->authorize('trc_sewing_qc.add');

        $request->validate([
            'line_id' => ['required', 'integer', 'exists:trc_lines,id'],
            'garment_code' => ['required', 'string', 'max:64'],
            'action' => ['required', 'string', 'in:pass,rework,reject,pass_after_rework'],
            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.qty' => ['nullable', 'integer', 'min:1'],
        ]);

        $back = redirect()->route('tracing.sewing-qc.endline', ['line_id' => $request->line_id]);

        $garmentBarcode = $barcodes->resolve($request->garment_code);
        if (! $garmentBarcode || $garmentBarcode->type !== 'garment' || ! $garmentBarcode->barcodeable) {
            return $back->with('error', "\"{$request->garment_code}\" is not a registered garment piece code.");
        }

        $defects = collect($request->input('defects', []))->filter(fn ($d) => ! empty($d['defect_type_id']))->values()->all();

        try {
            $sewingQc->inspectPiece($garmentBarcode->barcodeable, $request->action, $defects, $request->user());
        } catch (\RuntimeException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', "Piece {$garmentBarcode->code} recorded as \"{$request->action}\".");
    }

    public function inline(): View
    {
        $this->authorize('trc_sewing_qc.add');

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();
        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();
        $defectTypesOptions = TrcDefectType::query()->active()->stage('sewing')->orderBy('name')->get();

        return view('production-trace::admin.sewing-qc.inline', compact('linesOptions', 'planLinesOptions', 'defectTypesOptions'));
    }

    public function inlineStore(TrcSewingQcBatchRequest $request, SewingQcService $sewingQc): RedirectResponse
    {
        $data = $request->validated();
        $data['defects'] = collect($data['defects'] ?? [])->filter(fn ($d) => ! empty($d['defect_type_id']))->values()->all();

        $inspection = $sewingQc->inspectBatch($data, $request->user());

        return redirect()->route('tracing.sewing-qc.inline')->with('success', "Inline inspection saved — DHU {$inspection->dhu}%.");
    }

    public function report(Request $request): View
    {
        $this->authorize('trc_sewing_qc.view');

        $from = $request->query('from', now()->subDays(7)->toDateString());
        $to = $request->query('to', now()->toDateString());
        $lineId = $request->query('line_id');

        $inspections = TrcSewingQcInspection::query()
            ->with('line')
            ->whereBetween('inspection_date', [$from, $to])
            ->when($lineId, fn ($q) => $q->where('line_id', $lineId));

        $totals = (clone $inspections)->selectRaw('SUM(inspected_qty) as inspected, SUM(defect_qty) as defects')->first();
        $manualDhu = $totals && $totals->inspected > 0 ? round(($totals->defects / $totals->inspected) * 100, 2) : 0;

        $byLine = (clone $inspections)
            ->selectRaw('line_id, SUM(inspected_qty) as inspected, SUM(defect_qty) as defects, SUM(pass_qty) as pass_qty, SUM(rework_qty) as rework_qty, SUM(reject_qty) as reject_qty')
            ->groupBy('line_id')
            ->with('line')
            ->get()
            ->map(function ($row) {
                $row->dhu = $row->inspected > 0 ? round(($row->defects / $row->inspected) * 100, 2) : 0;
                return $row;
            });

        $inspectionIds = (clone $inspections)->pluck('id');
        $pareto = TrcSewingQcDefect::whereIn('sewing_qc_inspection_id', $inspectionIds)
            ->selectRaw('defect_type_id, SUM(qty) as total_qty')
            ->groupBy('defect_type_id')
            ->orderByDesc('total_qty')
            ->with('defectType')
            ->limit(15)
            ->get();

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.sewing-qc.report', compact('from', 'to', 'lineId', 'manualDhu', 'byLine', 'pareto', 'linesOptions'));
    }

    public function reworkLogs(Request $request): View
    {
        $this->authorize('trc_sewing_qc.view');

        $logs = TrcReworkLog::query()
            ->with(['garmentUnit.planLineSize.planLine.planStyle', 'defectType', 'byUser'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status), fn ($q) => $q->where('status', 'pending'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.sewing-qc.rework-logs', compact('logs'));
    }
}
