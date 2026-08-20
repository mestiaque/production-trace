<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBuyerInspection;
use ME\ProductionTrace\Models\TrcBundleQcInspection;
use ME\ProductionTrace\Models\TrcCartonGarmentUnit;
use ME\ProductionTrace\Models\TrcDailyTarget;
use ME\ProductionTrace\Models\TrcFinishingRecord;
use ME\ProductionTrace\Models\TrcGarmentProcessQc;
use ME\ProductionTrace\Models\TrcPartProcessQc;
use ME\ProductionTrace\Models\TrcSewingHourlyTarget;
use ME\ProductionTrace\Models\TrcSewingOutput;
use ME\ProductionTrace\Models\TrcSewingQcInspection;

/**
 * work/prompt2.md §6 Module 16 — exactly the report table from the
 * workflow PDF: Date | Line/Dept | Process | Target | Achievement |
 * Achievement % | Defect | DHU % | Rework | Reject | QC Status | Remarks,
 * one row per process per date (Cutting, Embroidery, Sewing, Washing,
 * Printing, Finishing, Buyer Final QC, Packing, OVERALL). Every row's
 * Achievement %/DHU % is computed via KpiService, never inline math.
 *
 * "Line/Dept" is only meaningful for the two modules built on top of a
 * physical line (Cutting has no line concept in this schema; Sewing
 * does) — every other process row shows "-" there, an honest reflection
 * of what this schema actually tracks per process.
 */
class DailyKpiReportService
{
    private const DHU_ALERT_THRESHOLD = 5.0;

    public function __construct(private readonly KpiService $kpi)
    {
    }

    /**
     * @param array $filters ['date_from','date_to','plan_line_id','line_id','process']
     */
    public function build(array $filters): array
    {
        $from = Carbon::parse($filters['date_from']);
        $to = Carbon::parse($filters['date_to']);
        $planLineId = $filters['plan_line_id'] ?? null;
        $lineId = $filters['line_id'] ?? null;
        $onlyProcess = $filters['process'] ?? null;

        $rows = [];
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $dateStr = $date->toDateString();
            $dayRows = [];

            foreach ($this->processBuilders() as $process => $builder) {
                if ($onlyProcess && $onlyProcess !== $process) {
                    continue;
                }
                $row = $builder($dateStr, $planLineId, $lineId);
                $row['date'] = $dateStr;
                $row['process'] = $process;
                $dayRows[] = $this->finalize($row);
            }

            if (! $onlyProcess || $onlyProcess === 'overall') {
                $dayRows[] = $this->finalize($this->overallRow($dateStr, $dayRows));
            }

            $rows = array_merge($rows, $dayRows);
        }

        return $rows;
    }

    private function processBuilders(): array
    {
        return [
            'cutting' => fn ($date, $planLineId, $lineId) => $this->cuttingRow($date, $planLineId),
            'embroidery' => fn ($date, $planLineId, $lineId) => $this->partProcessRow($date, $planLineId, 'embroidery'),
            'sewing' => fn ($date, $planLineId, $lineId) => $this->sewingRow($date, $planLineId, $lineId),
            'washing' => fn ($date, $planLineId, $lineId) => $this->garmentProcessRow($date, $planLineId, 'wash'),
            'printing' => fn ($date, $planLineId, $lineId) => $this->garmentProcessRow($date, $planLineId, 'print'),
            'finishing' => fn ($date, $planLineId, $lineId) => $this->finishingRow($date, $planLineId),
            'buyer_qc' => fn ($date, $planLineId, $lineId) => $this->buyerQcRow($date, $planLineId),
            'packing' => fn ($date, $planLineId, $lineId) => $this->packingRow($date, $planLineId),
        ];
    }

    private function cuttingRow(string $date, ?int $planLineId): array
    {
        $achievement = (int) DB::table('trc_cutting_items')
            ->join('trc_cuttings', 'trc_cuttings.id', '=', 'trc_cutting_items.cutting_id')
            ->whereDate('trc_cuttings.cut_date', $date)
            ->when($planLineId, fn ($q) => $q->where('trc_cuttings.plan_line_id', $planLineId))
            ->sum('trc_cutting_items.cut_qty');

        $bundleQc = TrcBundleQcInspection::whereDate('inspection_date', $date)
            ->when($planLineId, fn ($q) => $q->whereHas('bundle', fn ($b) => $b->where('plan_line_id', $planLineId)))
            ->selectRaw('SUM(inspected_qty) as inspected, SUM(reject_qty) as reject')
            ->first();

        return [
            'line_dept' => '-',
            'target' => $this->targetFor($date, 'cutting', $planLineId, null),
            'achievement' => $achievement,
            'inspected' => (int) ($bundleQc->inspected ?? 0),
            'defect' => (int) ($bundleQc->reject ?? 0),
            'rework' => 0,
            'reject' => (int) ($bundleQc->reject ?? 0),
            'remarks' => '',
        ];
    }

    private function partProcessRow(string $date, ?int $planLineId, string $processType): array
    {
        $agg = TrcPartProcessQc::whereDate('created_at', $date)
            ->whereHas('jobItem.job', fn ($q) => $q->where('process_type', $processType)->when($planLineId, fn ($jq) => $jq->where('plan_line_id', $planLineId)))
            ->selectRaw('SUM(inspected_qty) as inspected, SUM(pass_qty) as pass, SUM(reject_qty) as reject')
            ->first();

        return [
            'line_dept' => '-',
            'target' => $this->targetFor($date, $processType, $planLineId, null),
            'achievement' => (int) ($agg->pass ?? 0),
            'inspected' => (int) ($agg->inspected ?? 0),
            'defect' => (int) ($agg->reject ?? 0),
            'rework' => 0,
            'reject' => (int) ($agg->reject ?? 0),
            'remarks' => '',
        ];
    }

    private function sewingRow(string $date, ?int $planLineId, ?int $lineId): array
    {
        $achievement = (int) TrcSewingOutput::whereDate('output_date', $date)
            ->when($planLineId, fn ($q) => $q->where('plan_line_id', $planLineId))
            ->when($lineId, fn ($q) => $q->where('line_id', $lineId))
            ->sum('output_qty');

        $target = (int) TrcSewingHourlyTarget::whereDate('date', $date)
            ->when($lineId, fn ($q) => $q->where('line_id', $lineId))
            ->sum('target_qty');

        $qc = TrcSewingQcInspection::whereDate('inspection_date', $date)
            ->when($planLineId, fn ($q) => $q->where('plan_line_id', $planLineId))
            ->when($lineId, fn ($q) => $q->where('line_id', $lineId))
            ->selectRaw('SUM(inspected_qty) as inspected, SUM(defect_qty) as defect, SUM(rework_qty) as rework, SUM(reject_qty) as reject')
            ->first();

        return [
            'line_dept' => $lineId ? "Line #{$lineId}" : 'All Lines',
            'target' => $target,
            'achievement' => $achievement,
            'inspected' => (int) ($qc->inspected ?? 0),
            'defect' => (int) ($qc->defect ?? 0),
            'rework' => (int) ($qc->rework ?? 0),
            'reject' => (int) ($qc->reject ?? 0),
            'remarks' => '',
        ];
    }

    private function garmentProcessRow(string $date, ?int $planLineId, string $processType): array
    {
        $rows = TrcGarmentProcessQc::whereDate('created_at', $date)
            ->whereHas('jobItem.job', fn ($q) => $q->where('process_type', $processType)->when($planLineId, fn ($jq) => $jq->where('plan_line_id', $planLineId)))
            ->selectRaw("result, COUNT(*) as cnt")
            ->groupBy('result')
            ->pluck('cnt', 'result');

        $pass = (int) ($rows['pass'] ?? 0);
        $rework = (int) ($rows['rewash'] ?? 0);
        $reject = (int) ($rows['reject'] ?? 0);
        $hold = (int) ($rows['hold'] ?? 0);
        $inspected = $pass + $rework + $reject + $hold;

        return [
            'line_dept' => '-',
            'target' => $this->targetFor($date, $processType, $planLineId, null),
            'achievement' => $pass,
            'inspected' => $inspected,
            'defect' => $rework + $reject,
            'rework' => $rework,
            'reject' => $reject,
            'remarks' => '',
        ];
    }

    private function finishingRow(string $date, ?int $planLineId): array
    {
        $rows = TrcFinishingRecord::whereDate('output_at', $date)
            ->when($planLineId, fn ($q) => $q->where('plan_line_id', $planLineId))
            ->selectRaw('result, COUNT(*) as cnt')
            ->groupBy('result')
            ->pluck('cnt', 'result');

        $pass = (int) ($rows['pass'] ?? 0);
        $rework = (int) ($rows['rework'] ?? 0);
        $reject = (int) ($rows['reject'] ?? 0);
        $inspected = $pass + $rework + $reject;

        return [
            'line_dept' => '-',
            'target' => $this->targetFor($date, 'finishing', $planLineId, null),
            'achievement' => $pass,
            'inspected' => $inspected,
            'defect' => $rework + $reject,
            'rework' => $rework,
            'reject' => $reject,
            'remarks' => '',
        ];
    }

    private function buyerQcRow(string $date, ?int $planLineId): array
    {
        $inspections = TrcBuyerInspection::with('approval')
            ->whereDate('inspection_date', $date)
            ->when($planLineId, fn ($q) => $q->where('plan_line_id', $planLineId))
            ->get();

        $inspected = (int) $inspections->sum('inspected_qty');
        $defect = (int) $inspections->sum(fn ($i) => $i->critical_found + $i->major_found + $i->minor_found);
        $approved = (int) $inspections->sum(fn ($i) => $i->approval->approved_qty ?? 0);
        $rework = (int) $inspections->sum(fn ($i) => $i->approval->hold_qty ?? 0);
        $reject = (int) $inspections->sum(fn ($i) => $i->approval->rejected_qty ?? 0);

        return [
            'line_dept' => '-',
            'target' => $this->targetFor($date, 'buyer_qc', $planLineId, null),
            'achievement' => $approved,
            'inspected' => $inspected,
            'defect' => $defect,
            'rework' => $rework,
            'reject' => $reject,
            'remarks' => '',
        ];
    }

    private function packingRow(string $date, ?int $planLineId): array
    {
        $achievement = (int) TrcCartonGarmentUnit::whereDate('created_at', $date)
            ->when($planLineId, fn ($q) => $q->whereHas('carton.packingList', fn ($pl) => $pl->where('plan_line_id', $planLineId)))
            ->count();

        return [
            'line_dept' => '-',
            'target' => $this->targetFor($date, 'packing', $planLineId, null),
            'achievement' => $achievement,
            'inspected' => $achievement,
            'defect' => 0,
            'rework' => 0,
            'reject' => 0,
            'remarks' => '',
        ];
    }

    private function overallRow(string $date, array $dayRows): array
    {
        return [
            'line_dept' => '-',
            'target' => array_sum(array_column($dayRows, 'target')),
            'achievement' => array_sum(array_column($dayRows, 'achievement')),
            'inspected' => array_sum(array_column($dayRows, 'inspected')),
            'defect' => array_sum(array_column($dayRows, 'defect')),
            'rework' => array_sum(array_column($dayRows, 'rework')),
            'reject' => array_sum(array_column($dayRows, 'reject')),
            'remarks' => '',
            'date' => $date,
            'process' => 'overall',
        ];
    }

    private function targetFor(string $date, string $stage, ?int $planLineId, ?int $lineId): int
    {
        return (int) TrcDailyTarget::whereDate('date', $date)
            ->where('stage', $stage)
            ->when($planLineId, fn ($q) => $q->where('plan_line_id', $planLineId))
            ->when($lineId, fn ($q) => $q->where('line_id', $lineId))
            ->sum('target_qty');
    }

    private function finalize(array $row): array
    {
        $row['achievement_pct'] = $this->kpi->achievementPercent($row['achievement'], $row['target']);
        $row['dhu_pct'] = $this->kpi->dhuPercent($row['defect'], $row['inspected']);
        $row['qc_status'] = $row['dhu_pct'] <= self::DHU_ALERT_THRESHOLD ? 'OK' : 'ALERT';

        return $row;
    }
}
