<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcBuyerInspection;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcShipment;
use ME\ProductionTrace\Models\TrcSewingQcDefect;
use ME\ProductionTrace\Services\DailyKpiReportService;
use ME\ProductionTrace\Services\KpiService;

/**
 * work/prompt2.md §7 — Management dashboard: today's target vs
 * achievement, overall DHU gauge, WIP funnel, orders at risk, top 5
 * defects, buyer approval rate, monthly shipment trend. Charting library
 * is ApexCharts (detected as the one already used elsewhere in this host
 * theme, loaded via CDN — see the dashboard view). The Production Floor
 * TV mode and QC dashboards from the same spec section are a stated
 * scope trim for this pass.
 */
class TrcDashboardController extends Controller
{
    public function management(DailyKpiReportService $kpiReport, KpiService $kpi): View
    {
        $this->authorize('trc_reports.view');

        $today = now()->toDateString();
        $todayRows = $kpiReport->build(['date_from' => $today, 'date_to' => $today]);
        $overall = collect($todayRows)->firstWhere('process', 'overall') ?? ['target' => 0, 'achievement' => 0, 'defect' => 0, 'inspected' => 0];

        $wip = TrcGarmentUnit::query()
            ->selectRaw('current_stage, COUNT(*) as qty')
            ->where('status', 'active')
            ->groupBy('current_stage')
            ->pluck('qty', 'current_stage');

        $ordersAtRisk = TrcPlanLine::query()
            ->with('planStyle')
            ->whereNotNull('shipment_date')
            ->where('shipment_date', '<', now())
            ->whereNotIn('status', ['shipped', 'closed'])
            ->orderBy('shipment_date')
            ->limit(10)
            ->get();

        $topDefects = TrcSewingQcDefect::query()
            ->selectRaw('defect_type_id, SUM(qty) as total_qty')
            ->whereHas('defectType')
            ->groupBy('defect_type_id')
            ->orderByDesc('total_qty')
            ->with('defectType')
            ->limit(5)
            ->get();

        $buyerAgg = TrcBuyerInspection::with('approval')->whereBetween('inspection_date', [now()->subDays(30), now()])->get();
        $buyerInspected = (int) $buyerAgg->sum('inspected_qty');
        $buyerApproved = (int) $buyerAgg->sum(fn ($i) => $i->approval->approved_qty ?? 0);
        $buyerApprovalRate = $kpi->buyerApprovalPercent($buyerApproved, $buyerInspected);

        $shipmentTrend = TrcShipment::query()
            ->where('status', '!=', 'draft')
            ->where('created_at', '>=', now()->subMonths(6))
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(total_qty) as qty")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        return view('production-trace::admin.dashboard.management', [
            'todayTarget' => $overall['target'],
            'todayAchievement' => $overall['achievement'],
            'todayAchievementPct' => $kpi->achievementPercent($overall['achievement'], $overall['target']),
            'overallDhu' => $kpi->dhuPercent($overall['defect'], $overall['inspected']),
            'wip' => $wip,
            'ordersAtRisk' => $ordersAtRisk,
            'topDefects' => $topDefects,
            'buyerApprovalRate' => $buyerApprovalRate,
            'shipmentTrend' => $shipmentTrend,
        ]);
    }
}
