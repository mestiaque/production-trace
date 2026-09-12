<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use ME\MerchandisingTrace\Models\Bom;
use ME\MerchandisingTrace\Models\FabricConsumption;
use ME\MerchandisingTrace\Models\MaterialBooking;
use ME\MerchandisingTrace\Models\MaterialReceipt;
use ME\MerchandisingTrace\Models\SalesContractPo;
use ME\ProductionTrace\Models\TrcBundleQcDefect;
use ME\ProductionTrace\Models\TrcBundleQcInspection;
use ME\ProductionTrace\Models\TrcBuyerApproval;
use ME\ProductionTrace\Models\TrcBuyerInspection;
use ME\ProductionTrace\Models\TrcBuyerInspectionDefect;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcCuttingItem;
use ME\ProductionTrace\Models\TrcDailyTarget;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcFabricIssueItem;
use ME\ProductionTrace\Models\TrcFinishingRecord;
use ME\ProductionTrace\Models\TrcGarmentProcessQc;
use ME\ProductionTrace\Models\TrcGarmentProcessQcDefect;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperatorLineAssignment;
use ME\ProductionTrace\Models\TrcPackingList;
use ME\ProductionTrace\Models\TrcPartProcessQc;
use ME\ProductionTrace\Models\TrcPartProcessQcDefect;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcQualityAction;
use ME\ProductionTrace\Models\TrcSewingInput;
use ME\ProductionTrace\Models\TrcSewingOutput;
use ME\ProductionTrace\Models\TrcSewingQcInspection;

/**
 * src/work/report.md — the 6 report formats whose underlying data already
 * exists across production-trace + merchandising-trace (see the approved
 * plan for the full column→source mapping). Same shape as Merchandising's
 * own ReportService: REPORTS const + run($key,$filters) => ['headers','rows'],
 * one row per header-labelled assoc array so it renders through one
 * generic table/export, same as that package's 14 reports.
 *
 * Every %/efficiency figure goes through KpiService/IECalculationService —
 * never inline math — matching DailyKpiReportService's own rule.
 */
class TrcExtendedReportService
{
    public const REPORTS = [
        'daily_cutting' => 'Daily Cutting Production Report',
        'order_po_status' => 'Daily Order / PO Status Report',
        'sewing_io_wip' => 'Daily Sewing Input–Output–WIP Report',
        'finishing_packing' => 'Daily Finishing & Packing Report',
        'quality_dhu_rft' => 'Daily Quality DHU & RFT Report',
        'pre_production_readiness' => 'Pre-Production Readiness Report',
        'material_shortage' => 'Daily Material Shortage Report',
    ];

    private const WIP_DAYS_HIGH = 3.0;

    private const WIP_DAYS_WATCH = 1.0;

    public function __construct(
        private readonly KpiService $kpi,
        private readonly IECalculationService $ie,
        private readonly DailyKpiReportService $dailyKpi,
    ) {}

    public function run(string $key, array $filters = []): array
    {
        return match ($key) {
            'daily_cutting' => $this->dailyCuttingProduction($filters),
            'order_po_status' => $this->orderPoStatus($filters),
            'sewing_io_wip' => $this->sewingInputOutputWip($filters),
            'finishing_packing' => $this->finishingPacking($filters),
            'quality_dhu_rft' => $this->qualityDhuRft($filters),
            'pre_production_readiness' => $this->preProductionReadiness($filters),
            'material_shortage' => $this->materialShortage($filters),
            default => ['headers' => [], 'rows' => []],
        };
    }

    private function dateRange(array $filters): array
    {
        return [
            Carbon::parse($filters['date_from'] ?? now()->subDays(6)->toDateString())->startOfDay(),
            Carbon::parse($filters['date_to'] ?? now()->toDateString())->endOfDay(),
        ];
    }

    /**
     * The one bridge every report needs: production's plan line has no
     * buyer/style/PO of its own (§ traceability chain lives on the
     * merchandising side) — resolved the same way ShipmentPlanService and
     * ProductionHandoverService already do it.
     */
    private function poFor(TrcPlanLine $planLine): ?SalesContractPo
    {
        static $cache = [];

        if (! array_key_exists($planLine->id, $cache)) {
            $cache[$planLine->id] = SalesContractPo::query()
                ->with(['salesContract.buyer', 'salesContract.merchandiser', 'style', 'productType'])
                ->where('production_plan_line_id', $planLine->id)
                ->first();
        }

        return $cache[$planLine->id];
    }

    private function applyPoFilters(array $rows, array $filters): array
    {
        if ($buyerId = $filters['buyer_id'] ?? null) {
            $rows = array_values(array_filter($rows, fn ($r) => ($r['__buyer_id'] ?? null) == $buyerId));
        }
        if ($poNo = $filters['po_no'] ?? null) {
            $rows = array_values(array_filter($rows, fn ($r) => str_contains(strtolower((string) ($r['PO No.'] ?? '')), strtolower($poNo))));
        }

        return array_map(fn ($r) => Arr::except($r, ['__buyer_id']), $rows);
    }

    // ---------------------------------------------------------------
    // 1) Daily Cutting Production Report
    // ---------------------------------------------------------------

    private function dailyCuttingProduction(array $filters): array
    {
        [$from, $to] = $this->dateRange($filters);
        $headers = ['Date', 'Buyer', 'Style No.', 'PO No.', 'Colour', 'Planned Cut', 'Actual Cut', 'Cut Reject', 'Recut Qty', 'Net Good Cut', 'Cut Balance', 'Achievement %', 'Fabric Issued (m)', 'Marker Efficiency %', 'Standard Cons./Pc', 'Actual Cons./Pc', 'Consumption Var. %', 'Remarks'];

        $cuttings = TrcCutting::query()
            ->with(['planLine.color', 'items', 'fabricIssue.items'])
            ->whereBetween('cut_date', [$from->toDateString(), $to->toDateString()])
            ->when($filters['plan_line_id'] ?? null, fn ($q, $v) => $q->where('plan_line_id', $v))
            ->get()
            ->groupBy(fn (TrcCutting $c) => $c->cut_date->toDateString().'|'.$c->plan_line_id);

        $rows = [];
        foreach ($cuttings as $key => $group) {
            [$date, $planLineId] = explode('|', $key, 2);
            $planLine = $group->first()->planLine;
            if (! $planLine) {
                continue;
            }

            $po = $this->poFor($planLine);
            $actualCut = (int) $group->sum(fn (TrcCutting $c) => $c->items->sum('cut_qty'));
            $cutReject = (int) $group->sum(fn (TrcCutting $c) => $c->items->sum('rejected_qty'));
            $recutQty = (int) $group->sum(fn (TrcCutting $c) => $c->items->sum('replaced_qty'));
            $netGoodCut = $actualCut - $cutReject;
            $fabricIssuedM = (float) $group->sum(fn (TrcCutting $c) => $c->fabricIssue?->items->sum('issued_qty') ?? 0);

            $plannedCut = (int) TrcDailyTarget::query()
                ->whereDate('date', $date)->where('stage', 'cutting')->where('plan_line_id', $planLineId)
                ->sum('target_qty');

            $orderQty = (int) $planLine->sizes()->sum('order_qty');
            $cumulativeItems = TrcCuttingItem::query()
                ->whereHas('cutting', fn ($q) => $q->where('plan_line_id', $planLineId)->whereDate('cut_date', '<=', $date))
                ->selectRaw('SUM(cut_qty) as cut, SUM(rejected_qty) as rejected')->first();
            $cumulativeNet = (int) ($cumulativeItems->cut ?? 0) - (int) ($cumulativeItems->rejected ?? 0);
            $cutBalance = max(0, $orderQty - $cumulativeNet);

            $consumption = FabricConsumption::query()
                ->where('style_id', $po?->style_id)->where('color_id', $planLine->color_id)->first();
            $standardCons = $consumption?->yy !== null ? (float) $consumption->yy : null;
            $markerEff = $consumption?->marker_efficiency !== null ? (float) $consumption->marker_efficiency : null;
            $actualCons = $actualCut > 0 ? round($fabricIssuedM / $actualCut, 4) : null;
            $consVarPct = ($standardCons && $actualCons !== null)
                ? round((($actualCons - $standardCons) / $standardCons) * 100, 2)
                : null;

            $rows[] = [
                'Date' => $date,
                'Buyer' => $po?->salesContract?->buyer?->name ?? '-',
                'Style No.' => $po?->style?->style_no ?? '-',
                'PO No.' => $po?->po_no ?? $planLine->po_number,
                'Colour' => $planLine->color?->name ?? '-',
                'Planned Cut' => $plannedCut,
                'Actual Cut' => $actualCut,
                'Cut Reject' => $cutReject,
                'Recut Qty' => $recutQty,
                'Net Good Cut' => $netGoodCut,
                'Cut Balance' => $cutBalance,
                'Achievement %' => $this->kpi->achievementPercent($actualCut, $plannedCut),
                'Fabric Issued (m)' => round($fabricIssuedM, 2),
                'Marker Efficiency %' => $markerEff ?? '—',
                'Standard Cons./Pc' => $standardCons ?? '—',
                'Actual Cons./Pc' => $actualCons ?? '—',
                'Consumption Var. %' => $consVarPct ?? '—',
                'Remarks' => $group->pluck('remarks')->filter()->implode('; ') ?: '-',
                '__buyer_id' => $po?->salesContract?->buyer_id,
            ];
        }

        usort($rows, fn ($a, $b) => $a['Date'] <=> $b['Date']);

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }

    // ---------------------------------------------------------------
    // 2) Daily Order / PO Status Report
    // ---------------------------------------------------------------

    private function orderPoStatus(array $filters): array
    {
        $headers = ['Date', 'Buyer', 'Style No.', 'PO No.', 'Product', 'Colour', 'Order Qty', 'Ex-Factory Date', 'Current Stage', 'Cut Qty', 'Sewing Qty', 'Finished Qty', 'Packed Qty', 'Shipped Qty', 'Balance Qty', 'Completion %', 'Delay Days', 'Risk Status', 'Responsible', 'Remarks'];

        $planLines = TrcPlanLine::query()
            ->with(['color', 'sizes'])
            ->when($filters['plan_line_id'] ?? null, fn ($q, $v) => $q->where('id', $v))
            ->get();

        $rows = [];
        $today = now()->startOfDay();

        foreach ($planLines as $planLine) {
            $po = $this->poFor($planLine);
            $orderQty = (int) $planLine->sizes->sum('order_qty');
            $cutQty = (int) $planLine->sizes->sum('cut_qty');
            $sewingQty = (int) $planLine->sizes->sum('sewn_qty');
            $finishedQty = (int) $planLine->sizes->sum('finished_qty');
            $packedQty = (int) $planLine->sizes->sum('packed_qty');
            $shippedQty = (int) $planLine->sizes->sum('shipped_qty');
            $balanceQty = max(0, $orderQty - $shippedQty);

            $stageQtys = ['Cutting' => $cutQty, 'Sewing' => $sewingQty, 'Finishing' => $finishedQty, 'Packing' => $packedQty, 'Shipment' => $shippedQty];
            $currentStage = 'Shipped';
            foreach ($stageQtys as $label => $qty) {
                if ($qty < $orderQty) {
                    $currentStage = $label;
                    break;
                }
            }

            $exFactory = $po?->fty_committed_delivery;
            $delayDays = ($exFactory && $shippedQty < $orderQty) ? (int) ($today->diffInDays($exFactory, false) * -1) : 0;
            $completionPct = $this->kpi->achievementPercent($shippedQty, $orderQty);

            $riskStatus = 'On Track';
            if ($delayDays > 0) {
                $riskStatus = 'Delayed';
            } elseif ($exFactory && $today->diffInDays($exFactory, false) <= 3 && $completionPct < 90) {
                $riskStatus = 'At Risk';
            }

            $rows[] = [
                'Date' => now()->toDateString(),
                'Buyer' => $po?->salesContract?->buyer?->name ?? '-',
                'Style No.' => $po?->style?->style_no ?? '-',
                'PO No.' => $po?->po_no ?? $planLine->po_number,
                'Product' => $po?->productType?->name ?? '-',
                'Colour' => $planLine->color?->name ?? '-',
                'Order Qty' => $orderQty,
                'Ex-Factory Date' => $exFactory?->toDateString() ?? '—',
                'Current Stage' => $currentStage,
                'Cut Qty' => $cutQty,
                'Sewing Qty' => $sewingQty,
                'Finished Qty' => $finishedQty,
                'Packed Qty' => $packedQty,
                'Shipped Qty' => $shippedQty,
                'Balance Qty' => $balanceQty,
                'Completion %' => $completionPct,
                'Delay Days' => max(0, $delayDays),
                'Risk Status' => $riskStatus,
                'Responsible' => $po?->salesContract?->merchandiser?->name ?? '-',
                'Remarks' => $planLine->remarks ?? '-',
                '__buyer_id' => $po?->salesContract?->buyer_id,
            ];
        }

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }

    // ---------------------------------------------------------------
    // 3) Daily Sewing Input–Output–WIP Report
    // ---------------------------------------------------------------

    private function sewingInputOutputWip(array $filters): array
    {
        [$from, $to] = $this->dateRange($filters);
        $headers = ['Date', 'Line', 'Buyer', 'Style No.', 'PO No.', 'Colour', 'Order Qty', 'Opening WIP', 'Daily Input', 'Good Output', 'Alteration', 'Reject', 'Closing WIP', 'Input–Output Balance', 'SMV', 'Operators', 'Helpers', 'Working Min./Person', 'Earned Minutes', 'Available Minutes', 'Efficiency %', 'WIP Days', 'WIP Status', 'Owner', 'Remarks'];

        $planLineIds = TrcSewingInput::query()
            ->whereBetween('input_date', [$from->toDateString(), $to->toDateString()])
            ->when($filters['plan_line_id'] ?? null, fn ($q, $v) => $q->where('plan_line_id', $v))
            ->distinct()->pluck('plan_line_id');

        $rows = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $dateStr = $date->toDateString();

            foreach ($planLineIds as $planLineId) {
                $planLine = TrcPlanLine::with('color')->find($planLineId);
                if (! $planLine) {
                    continue;
                }

                $lineId = TrcSewingInput::where('plan_line_id', $planLineId)->whereDate('input_date', $dateStr)->value('line_id')
                    ?? TrcSewingOutput::where('plan_line_id', $planLineId)->whereDate('output_date', $dateStr)->value('line_id');

                $dailyInput = (int) TrcSewingInput::where('plan_line_id', $planLineId)->whereDate('input_date', $dateStr)->sum('input_qty');
                $priorInput = (int) TrcSewingInput::where('plan_line_id', $planLineId)->whereDate('input_date', '<', $dateStr)->sum('input_qty');

                $goodOutput = (int) TrcSewingOutput::where('plan_line_id', $planLineId)->whereDate('output_date', $dateStr)->sum('output_qty');
                $priorOutput = (int) TrcSewingOutput::where('plan_line_id', $planLineId)->whereDate('output_date', '<', $dateStr)->sum('output_qty');

                $qc = TrcSewingQcInspection::where('plan_line_id', $planLineId)->whereDate('inspection_date', $dateStr)
                    ->selectRaw('SUM(rework_qty) as rework, SUM(reject_qty) as reject')->first();
                $alteration = (int) ($qc->rework ?? 0);
                $reject = (int) ($qc->reject ?? 0);

                $priorReject = (int) TrcSewingQcInspection::where('plan_line_id', $planLineId)->whereDate('inspection_date', '<', $dateStr)->sum('reject_qty');

                $openingWip = max(0, $priorInput - ($priorOutput + $priorReject));
                $closingWip = max(0, $openingWip + $dailyInput - ($goodOutput + $reject));

                if ($dailyInput === 0 && $goodOutput === 0 && $alteration === 0 && $reject === 0 && $openingWip === 0) {
                    continue; // no activity at all for this line/PO/date — not worth a row
                }

                $po = $this->poFor($planLine);
                $smv = (float) ($po?->cost_smv ?? 0);

                $assignments = TrcOperatorLineAssignment::query()
                    ->whereDate('date', $dateStr)
                    ->when($lineId, fn ($q) => $q->where('line_id', $lineId))
                    ->with('operator')
                    ->get();
                $operators = $assignments->filter(fn ($a) => ! str_contains(strtolower($a->operator->designation ?? ''), 'helper'))->count();
                $helpers = $assignments->filter(fn ($a) => str_contains(strtolower($a->operator->designation ?? ''), 'helper'))->count();
                $headcount = max(1, $operators + $helpers);
                $workingMinPerPerson = 480; // standard 8-hour shift; no per-factory calendar override tracked yet

                $availableMinutes = $headcount * $workingMinPerPerson;
                $earnedMinutes = round($goodOutput * $smv, 1);
                $efficiencyPct = $smv > 0 ? $this->ie->lineEfficiencyPercent($goodOutput, $smv, $headcount, $workingMinPerPerson) : 0.0;

                $recentAvgOutput = (int) TrcSewingOutput::where('plan_line_id', $planLineId)
                    ->whereBetween('output_date', [Carbon::parse($dateStr)->subDays(6)->toDateString(), $dateStr])
                    ->avg('output_qty') ?: max($goodOutput, 1);
                $wipDays = $recentAvgOutput > 0 ? round($closingWip / $recentAvgOutput, 1) : 0.0;
                $wipStatus = $wipDays > self::WIP_DAYS_HIGH ? 'High' : ($wipDays > self::WIP_DAYS_WATCH ? 'Watch' : 'Normal');

                $rows[] = [
                    'Date' => $dateStr,
                    'Line' => $lineId ? (TrcLine::find($lineId)?->name ?? "Line #{$lineId}") : '-',
                    'Buyer' => $po?->salesContract?->buyer?->name ?? '-',
                    'Style No.' => $po?->style?->style_no ?? '-',
                    'PO No.' => $po?->po_no ?? $planLine->po_number,
                    'Colour' => $planLine->color?->name ?? '-',
                    'Order Qty' => (int) $planLine->sizes()->sum('order_qty'),
                    'Opening WIP' => $openingWip,
                    'Daily Input' => $dailyInput,
                    'Good Output' => $goodOutput,
                    'Alteration' => $alteration,
                    'Reject' => $reject,
                    'Closing WIP' => $closingWip,
                    'Input–Output Balance' => $dailyInput - ($goodOutput + $alteration + $reject),
                    'SMV' => $smv ?: '—',
                    'Operators' => $operators,
                    'Helpers' => $helpers,
                    'Working Min./Person' => $workingMinPerPerson,
                    'Earned Minutes' => $earnedMinutes,
                    'Available Minutes' => $availableMinutes,
                    'Efficiency %' => $efficiencyPct,
                    'WIP Days' => $wipDays,
                    'WIP Status' => $wipStatus,
                    'Owner' => $po?->salesContract?->merchandiser?->name ?? '-',
                    'Remarks' => '-',
                    '__buyer_id' => $po?->salesContract?->buyer_id,
                ];
            }
        }

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }

    // ---------------------------------------------------------------
    // 4) Daily Finishing & Packing Report
    // ---------------------------------------------------------------

    private function finishingPacking(array $filters): array
    {
        [$from, $to] = $this->dateRange($filters);
        $headers = ['Date', 'Buyer', 'Style No.', 'PO No.', 'Colour', 'Order Qty', 'Opening WIP', 'Received', 'Thread Trimmed', 'Ironed', 'Inspected', 'Alteration', 'Rejected', 'Metal Detected', 'Folded', 'Poly Completed', 'Packed Today', 'Cumulative Packed', 'Carton Qty', 'Closing WIP', 'Process Ach. %', 'Order Balance', 'QA Release', 'Owner', 'Remarks'];

        $planLineIds = TrcFinishingRecord::query()
            ->whereBetween('output_at', [$from->toDateString(), $to->endOfDay()])
            ->when($filters['plan_line_id'] ?? null, fn ($q, $v) => $q->where('plan_line_id', $v))
            ->distinct()->pluck('plan_line_id');

        $rows = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $dateStr = $date->toDateString();

            foreach ($planLineIds as $planLineId) {
                $planLine = TrcPlanLine::with('color')->find($planLineId);
                if (! $planLine) {
                    continue;
                }

                $recordsToday = TrcFinishingRecord::where('plan_line_id', $planLineId)->whereDate('output_at', $dateStr)->get();
                if ($recordsToday->isEmpty()) {
                    continue;
                }

                $received = $recordsToday->count();
                $threadTrimmed = $recordsToday->where('thread_trimmed', true)->count();
                $ironed = $recordsToday->where('pressed', true)->count();
                $inspected = $recordsToday->where('measured', true)->count();
                $metalDetected = $recordsToday->where('metal_detection_done', true)->count();
                $polyCompleted = $recordsToday->where('poly_ready', true)->count();
                $alteration = $recordsToday->where('result', 'rework')->count();
                $rejected = $recordsToday->where('result', 'reject')->count();
                $folded = $recordsToday->whereIn('result', ['pass'])->count(); // no separate "folded" flag — pass-through pieces are folded before poly

                $priorFinished = TrcFinishingRecord::where('plan_line_id', $planLineId)->whereDate('output_at', '<', $dateStr)->where('result', 'pass')->count();
                $priorReceived = TrcFinishingRecord::where('plan_line_id', $planLineId)->whereDate('output_at', '<', $dateStr)->count();
                $openingWip = max(0, $priorReceived - $priorFinished);
                $closingWip = max(0, $openingWip + $received - ($recordsToday->where('result', 'pass')->count() + $rejected));

                $packedToday = (int) TrcPackingList::where('plan_line_id', $planLineId)->whereDate('pack_date', $dateStr)->sum('total_qty');
                $cumulativePacked = (int) TrcPackingList::where('plan_line_id', $planLineId)->whereDate('pack_date', '<=', $dateStr)->sum('total_qty');
                $cartonQty = (int) TrcPackingList::where('plan_line_id', $planLineId)->whereDate('pack_date', $dateStr)->sum('total_cartons');

                $orderQty = (int) $planLine->sizes()->sum('order_qty');
                $orderBalance = max(0, $orderQty - $cumulativePacked);
                $processAchPct = $this->kpi->achievementPercent($cumulativePacked, $orderQty);

                $qaRelease = TrcBuyerApproval::whereHas('inspection', fn ($q) => $q->where('plan_line_id', $planLineId)->whereDate('inspection_date', $dateStr))
                    ->exists() ? 'Released' : 'Pending';

                $po = $this->poFor($planLine);

                $rows[] = [
                    'Date' => $dateStr,
                    'Buyer' => $po?->salesContract?->buyer?->name ?? '-',
                    'Style No.' => $po?->style?->style_no ?? '-',
                    'PO No.' => $po?->po_no ?? $planLine->po_number,
                    'Colour' => $planLine->color?->name ?? '-',
                    'Order Qty' => $orderQty,
                    'Opening WIP' => $openingWip,
                    'Received' => $received,
                    'Thread Trimmed' => $threadTrimmed,
                    'Ironed' => $ironed,
                    'Inspected' => $inspected,
                    'Alteration' => $alteration,
                    'Rejected' => $rejected,
                    'Metal Detected' => $metalDetected,
                    'Folded' => $folded,
                    'Poly Completed' => $polyCompleted,
                    'Packed Today' => $packedToday,
                    'Cumulative Packed' => $cumulativePacked,
                    'Carton Qty' => $cartonQty,
                    'Closing WIP' => $closingWip,
                    'Process Ach. %' => $processAchPct,
                    'Order Balance' => $orderBalance,
                    'QA Release' => $qaRelease,
                    'Owner' => $po?->salesContract?->merchandiser?->name ?? '-',
                    'Remarks' => '-',
                    '__buyer_id' => $po?->salesContract?->buyer_id,
                ];
            }
        }

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }

    // ---------------------------------------------------------------
    // 5) Daily Quality DHU & RFT Report — built on DailyKpiReportService,
    //    per plan line (that service aggregates across every plan line
    //    when none is given, so each PO is driven through it separately
    //    to get the Buyer/Style/PO/Line grain report.md asks for).
    // ---------------------------------------------------------------

    private function qualityDhuRft(array $filters): array
    {
        [$from, $to] = $this->dateRange($filters);
        $headers = ['Date', 'Line', 'Buyer', 'Style No.', 'PO No.', 'Inspection Point', 'Checked Pcs', 'Defective Pcs', 'Total Defects', 'Alteration Qty', 'Reject Qty', 'DHU %', 'RFT %', 'Alteration %', 'Reject %', 'Critical Defects', 'Major Defects', 'Minor Defects', 'Top Defect 1', 'Count 1', 'Top Defect 2', 'Count 2', 'Root Cause', 'Corrective Action', 'Owner', 'Due Date', 'Action Status'];

        $planLines = TrcPlanLine::query()
            ->when($filters['plan_line_id'] ?? null, fn ($q, $v) => $q->where('id', $v))
            ->get();

        $defectTypes = TrcDefectType::all()->keyBy('id');
        $actions = TrcQualityAction::whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()
            ->groupBy(fn ($a) => $a->date->toDateString().'|'.$a->plan_line_id.'|'.$a->process);

        $rows = [];
        foreach ($planLines as $planLine) {
            $poRows = $this->dailyKpi->build([
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
                'plan_line_id' => $planLine->id,
                'line_id' => null,
                'process' => null,
            ]);
            if (empty($poRows)) {
                continue;
            }

            $po = $this->poFor($planLine);

            foreach ($poRows as $row) {
                if ($row['process'] === 'overall' || $row['inspected'] == 0) {
                    continue;
                }

                $checked = (int) $row['inspected'];
                $defective = (int) $row['defect'];
                $reject = (int) $row['reject'];
                $rework = (int) $row['rework'];
                $rft = max(0, $checked - $defective);

                $severity = $this->defectSeverityBreakdown($row['process'], $row['date'], $planLine->id, $defectTypes);

                $action = $actions->get($row['date'].'|'.$planLine->id.'|'.$row['process'])?->first();

                $rows[] = [
                    'Date' => $row['date'],
                    'Line' => $row['line_dept'],
                    'Buyer' => $po?->salesContract?->buyer?->name ?? '-',
                    'Style No.' => $po?->style?->style_no ?? '-',
                    'PO No.' => $po?->po_no ?? $planLine->po_number,
                    'Inspection Point' => ucfirst(str_replace('_', ' ', $row['process'])),
                    'Checked Pcs' => $checked,
                    'Defective Pcs' => $defective,
                    'Total Defects' => $severity['total'] ?? $defective,
                    'Alteration Qty' => $rework,
                    'Reject Qty' => $reject,
                    'DHU %' => $row['dhu_pct'],
                    'RFT %' => $this->kpi->rftPercent($rft, $checked),
                    'Alteration %' => $this->kpi->reworkPercent($rework, $checked),
                    'Reject %' => $this->kpi->rejectPercent($reject, $checked),
                    'Critical Defects' => $severity['critical'] ?? '—',
                    'Major Defects' => $severity['major'] ?? '—',
                    'Minor Defects' => $severity['minor'] ?? '—',
                    'Top Defect 1' => $severity['top'][0][0] ?? '—',
                    'Count 1' => $severity['top'][0][1] ?? '—',
                    'Top Defect 2' => $severity['top'][1][0] ?? '—',
                    'Count 2' => $severity['top'][1][1] ?? '—',
                    'Root Cause' => $action?->root_cause ?? '',
                    'Corrective Action' => $action?->corrective_action ?? '',
                    'Owner' => $action?->owner?->name ?? '-',
                    'Due Date' => $action?->due_date?->toDateString() ?? '',
                    'Action Status' => $action?->status ?? ($row['qc_status'] === 'ALERT' ? 'open' : '-'),
                    '__buyer_id' => $po?->salesContract?->buyer_id,
                ];
            }
        }

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }

    /**
     * Only cutting/embroidery/washing/printing/buyer_qc have an itemized
     * defect-type breakdown anywhere in the schema (trc_*_qc_defects /
     * trc_buyer_inspections' critical|major|minor_found columns) — sewing,
     * finishing and packing only ever recorded an aggregate defect_qty, so
     * those three correctly return nulls here rather than a fabricated
     * severity split.
     */
    private function defectSeverityBreakdown(string $process, string $date, int $planLineId, Collection $defectTypes): array
    {
        $pivot = match ($process) {
            'cutting' => $this->pivotQtyByDefectType(
                TrcBundleQcDefect::class, 'bundle_qc_inspection_id',
                TrcBundleQcInspection::query()
                    ->whereDate('inspection_date', $date)
                    ->whereHas('bundle', fn ($b) => $b->where('plan_line_id', $planLineId))
                    ->pluck('id')
            ),
            'embroidery' => $this->pivotQtyByDefectType(
                TrcPartProcessQcDefect::class, 'part_process_qc_id',
                TrcPartProcessQc::query()
                    ->whereDate('created_at', $date)
                    ->whereHas('jobItem.job', fn ($j) => $j->where('process_type', 'embroidery')->where('plan_line_id', $planLineId))
                    ->pluck('id')
            ),
            'washing' => $this->pivotQtyByDefectType(
                TrcGarmentProcessQcDefect::class, 'garment_process_qc_id',
                TrcGarmentProcessQc::query()
                    ->whereDate('created_at', $date)
                    ->whereHas('jobItem.job', fn ($j) => $j->where('process_type', 'wash')->where('plan_line_id', $planLineId))
                    ->pluck('id')
            ),
            'printing' => $this->pivotQtyByDefectType(
                TrcGarmentProcessQcDefect::class, 'garment_process_qc_id',
                TrcGarmentProcessQc::query()
                    ->whereDate('created_at', $date)
                    ->whereHas('jobItem.job', fn ($j) => $j->where('process_type', 'print')->where('plan_line_id', $planLineId))
                    ->pluck('id')
            ),
            'buyer_qc' => null,
            default => null,
        };

        if ($process === 'buyer_qc') {
            $insp = TrcBuyerInspection::whereDate('inspection_date', $date)->where('plan_line_id', $planLineId)
                ->selectRaw('SUM(critical_found) as critical, SUM(major_found) as major, SUM(minor_found) as minor')->first();
            $topDefects = TrcBuyerInspectionDefect::query()
                ->whereHas('inspection', fn ($q) => $q->whereDate('inspection_date', $date)->where('plan_line_id', $planLineId))
                ->selectRaw('defect_type_id, SUM(qty) as qty')->groupBy('defect_type_id')->orderByDesc('qty')->limit(2)->get();

            $critical = (int) ($insp->critical ?? 0);
            $major = (int) ($insp->major ?? 0);
            $minor = (int) ($insp->minor ?? 0);

            return [
                'critical' => $critical, 'major' => $major, 'minor' => $minor,
                'total' => $critical + $major + $minor,
                'top' => $topDefects->map(fn ($d) => [$defectTypes->get($d->defect_type_id)?->name ?? 'Unknown', (int) $d->qty])->all(),
            ];
        }

        if ($pivot === null || $pivot->isEmpty()) {
            return ['critical' => null, 'major' => null, 'minor' => null, 'total' => null, 'top' => []];
        }

        $critical = $major = $minor = $total = 0;
        $named = $pivot->map(function ($qty, $defectTypeId) use ($defectTypes, &$critical, &$major, &$minor, &$total) {
            $type = $defectTypes->get($defectTypeId);
            $total += $qty;
            match ($type?->severity) {
                'critical' => $critical += $qty,
                'major' => $major += $qty,
                'minor' => $minor += $qty,
                default => null,
            };

            return [$type?->name ?? 'Unknown', (int) $qty];
        })->sortByDesc(fn ($pair) => $pair[1])->values();

        return ['critical' => $critical, 'major' => $major, 'minor' => $minor, 'total' => $total, 'top' => $named->take(2)->all()];
    }

    /**
     * @return Collection<int, int> qty summed per defect_type_id
     */
    private function pivotQtyByDefectType(string $modelClass, string $parentKey, Collection $parentIds): Collection
    {
        if ($parentIds->isEmpty()) {
            return collect();
        }

        return $modelClass::query()->whereIn($parentKey, $parentIds)
            ->selectRaw('defect_type_id, SUM(qty) as qty')->groupBy('defect_type_id')
            ->pluck('qty', 'defect_type_id')->map(fn ($q) => (int) $q);
    }

    /**
     * Called from TrcExtendedReportController::saveQualityAction() — the
     * one write path this phase adds (Root Cause/Corrective Action/Owner/
     * Due Date/Status have no other source anywhere in the schema).
     */
    public function saveQualityAction(array $data): TrcQualityAction
    {
        return TrcQualityAction::updateOrCreate(
            ['date' => $data['date'], 'plan_line_id' => $data['plan_line_id'], 'process' => $data['process']],
            [
                'line_id' => $data['line_id'] ?? null,
                'defect_type_id' => $data['defect_type_id'] ?? null,
                'root_cause' => $data['root_cause'] ?? null,
                'corrective_action' => $data['corrective_action'] ?? null,
                'owner_id' => $data['owner_id'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'status' => $data['status'] ?? 'open',
                'created_by' => $data['created_by'],
            ]
        );
    }

    // ---------------------------------------------------------------
    // 6) Pre-Production Readiness Report
    // ---------------------------------------------------------------

    private function preProductionReadiness(array $filters): array
    {
        $headers = ['Date', 'Buyer', 'Style No.', 'PO No.', 'Product', 'PP Meeting Plan', 'Tech Pack', 'PP Sample', 'Size Set', 'Fabric', 'Trims', 'Pattern', 'Marker', 'Wash Approval', 'Testing', 'PP Meeting', 'Other Approval', 'Readiness %', 'Overall Status', 'Owner', 'Missing Item / Action'];

        $pos = SalesContractPo::query()
            ->with(['salesContract.buyer', 'salesContract.merchandiser', 'style', 'productType', 'tnaPlan.tasks'])
            // Deliberately not restricted to "not yet handed over": the
            // handover gate (PreFlightChecklistService) only blocks on 2 of
            // these 10 items, so a PO already in production can still be
            // usefully shown as short on Tech Pack/Pattern/Marker/Testing.
            ->whereHas('tnaPlan')
            ->when($filters['buyer_id'] ?? null, fn ($q, $v) => $q->whereHas('salesContract', fn ($q2) => $q2->where('buyer_id', $v)))
            ->when($filters['po_no'] ?? null, fn ($q, $v) => $q->where('po_no', 'like', "%{$v}%"))
            ->get();

        $rows = [];
        foreach ($pos as $po) {
            $tasks = $po->tnaPlan?->tasks->keyBy('task_code') ?? collect();

            $passed = fn (string $code) => (bool) ($tasks->get($code)?->actual_date);
            $fabricCodes = ['bulk_fabric_consignment_1', 'bulk_fabric_consignment_2', 'bulk_fabric_consignment_3', 'bulk_fabric_consignment_4'];
            $trimsCodes = ['thread', 'zipper', 'main_label', 'size_label', 'care_label', 'elastics', 'buttons_sewing', 'velcro'];

            $items = [
                'Tech Pack' => $po->style?->tech_pack_file ? true : false,
                'PP Sample' => $passed('pp1_approval'),
                'Size Set' => $passed('pullout'),
                'Fabric' => collect($fabricCodes)->every($passed),
                'Trims' => collect($trimsCodes)->every($passed),
                'Pattern' => $passed('pattern_approval'),
                'Marker' => $passed('marker_approval'),
                'Wash Approval' => $passed('wash_standard_approval'),
                'Testing' => $passed('lab_test_approval'),
                'PP Meeting' => $passed('pp_meeting'),
            ];

            $mandatoryTotal = count($items);
            $mandatoryPassed = count(array_filter($items));
            $readinessPct = $mandatoryTotal > 0 ? round($mandatoryPassed / $mandatoryTotal * 100, 2) : 0.0;
            $overallStatus = $readinessPct >= 100 ? 'Ready' : ($readinessPct >= 70 ? 'At Risk' : 'Not Ready');
            $missing = collect($items)->filter(fn ($v) => ! $v)->keys()->implode(', ') ?: '-';

            $rows[] = [
                'Date' => now()->toDateString(),
                'Buyer' => $po->salesContract?->buyer?->name ?? '-',
                'Style No.' => $po->style?->style_no ?? '-',
                'PO No.' => $po->po_no,
                'Product' => $po->productType?->name ?? '-',
                'PP Meeting Plan' => $tasks->get('pp_meeting')?->plan_date?->toDateString() ?? '—',
                'Tech Pack' => $items['Tech Pack'] ? 'Yes' : 'No',
                'PP Sample' => $items['PP Sample'] ? 'Yes' : 'No',
                'Size Set' => $items['Size Set'] ? 'Yes' : 'No',
                'Fabric' => $items['Fabric'] ? 'Yes' : 'No',
                'Trims' => $items['Trims'] ? 'Yes' : 'No',
                'Pattern' => $items['Pattern'] ? 'Yes' : 'No',
                'Marker' => $items['Marker'] ? 'Yes' : 'No',
                'Wash Approval' => $items['Wash Approval'] ? 'Yes' : 'No',
                'Testing' => $items['Testing'] ? 'Yes' : 'No',
                'PP Meeting' => $items['PP Meeting'] ? 'Yes' : 'No',
                'Other Approval' => '-',
                'Readiness %' => $readinessPct,
                'Overall Status' => $overallStatus,
                'Owner' => $po->salesContract?->merchandiser?->name ?? '-',
                'Missing Item / Action' => $missing,
                '__buyer_id' => $po->salesContract?->buyer_id,
            ];
        }

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }

    // ---------------------------------------------------------------
    // 7) Daily Material Shortage Report
    // ---------------------------------------------------------------

    private function materialShortage(array $filters): array
    {
        $headers = ['Date', 'Buyer', 'Style No.', 'PO No.', 'Material Type', 'Material Description', 'UOM', 'Required Qty', 'Received Qty', 'Approved Qty', 'Issued Qty', 'Shortage Qty', 'Shortage %', 'Required By Date', 'Days to Need', 'Risk Status', 'Supplier', 'Owner', 'Expected Arrival', 'Remarks'];

        $pos = SalesContractPo::query()
            ->with(['salesContract.buyer', 'salesContract.merchandiser', 'style'])
            ->when($filters['buyer_id'] ?? null, fn ($q, $v) => $q->whereHas('salesContract', fn ($q2) => $q2->where('buyer_id', $v)))
            ->when($filters['po_no'] ?? null, fn ($q, $v) => $q->where('po_no', 'like', "%{$v}%"))
            ->get();

        $today = now()->startOfDay();
        $rows = [];

        foreach ($pos as $po) {
            $bom = Bom::query()->with('items.item.uom')->where('style_id', $po->style_id)
                ->where('status', 'approved')->latest('version')->first();
            if (! $bom) {
                continue;
            }

            $planLine = $po->production_plan_line_id ? TrcPlanLine::find($po->production_plan_line_id) : null;
            $requiredByDate = $planLine?->plan_cut_date ?? $po->effectivePcd();

            foreach ($bom->items as $line) {
                $item = $line->item;
                $requiredQty = round($line->netConsumption() * $po->effectiveQty(), 2);

                // Bookings aren't always recorded against a specific PO (some
                // are style-wide), so — same as ReportService::bomShortage() —
                // match by style, not PO. whereHas (not just with()) so a
                // style's OTHER-item bookings never leak into this item's
                // Supplier/Expected Arrival.
                $bookings = MaterialBooking::query()->where('style_id', $po->style_id)
                    ->whereHas('items', fn ($q) => $q->where('item_id', $line->item_id))
                    ->with(['items' => fn ($q) => $q->where('item_id', $line->item_id)])
                    ->get();

                // "Approved" ≡ past draft/cancelled — trc's booking workflow
                // has no literal "approved" status (MaterialBooking::STATUSES).
                $approvedQty = (float) $bookings->whereNotIn('status', ['draft', 'cancelled'])->flatMap->items->sum('booked_qty');
                $receivedQty = (float) MaterialReceipt::query()
                    ->whereIn('booking_id', $bookings->pluck('id'))
                    ->where('item_id', $line->item_id)->sum('qty');

                $issuedQty = ($item?->type === 'fabric' && $planLine)
                    ? (float) TrcFabricIssueItem::whereHas('issue', fn ($q) => $q->where('plan_line_id', $planLine->id))->sum('issued_qty')
                    : null;

                $shortageQty = max(0.0, $requiredQty - $receivedQty);
                $shortagePct = $requiredQty > 0 ? round($shortageQty / $requiredQty * 100, 2) : 0.0;

                $daysToNeed = $requiredByDate ? (int) $today->diffInDays($requiredByDate, false) : null;
                $riskStatus = 'OK';
                if ($shortageQty > 0 && $daysToNeed !== null) {
                    $riskStatus = $daysToNeed <= 0 ? 'Critical' : ($daysToNeed <= 7 ? 'At Risk' : 'OK');
                }

                $latestBooking = $bookings->sortByDesc('expected_inhouse_date')->first();

                $rows[] = [
                    'Date' => now()->toDateString(),
                    'Buyer' => $po->salesContract?->buyer?->name ?? '-',
                    'Style No.' => $po->style?->style_no ?? '-',
                    'PO No.' => $po->po_no,
                    'Material Type' => $item?->type ? ucfirst($item->type) : '-',
                    'Material Description' => $item?->name ?? $line->part_name ?? '-',
                    'UOM' => $item?->uom?->code ?? '-',
                    'Required Qty' => $requiredQty,
                    'Received Qty' => $receivedQty,
                    'Approved Qty' => $approvedQty,
                    'Issued Qty' => $issuedQty ?? '—',
                    'Shortage Qty' => $shortageQty,
                    'Shortage %' => $shortagePct,
                    'Required By Date' => $requiredByDate?->toDateString() ?? '—',
                    'Days to Need' => $daysToNeed ?? '—',
                    'Risk Status' => $riskStatus,
                    'Supplier' => $latestBooking?->supplier?->name ?? '-',
                    'Owner' => $po->salesContract?->merchandiser?->name ?? '-',
                    'Expected Arrival' => $latestBooking?->expected_inhouse_date?->toDateString() ?? '—',
                    'Remarks' => '-',
                    '__buyer_id' => $po->salesContract?->buyer_id,
                ];
            }
        }

        return ['headers' => $headers, 'rows' => $this->applyPoFilters($rows, $filters)];
    }
}
