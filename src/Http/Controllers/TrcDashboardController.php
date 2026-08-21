<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ME\MerchandisingTrace\Models\Buyer;
use ME\ProductionTrace\Models\TrcBuyerInspection;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcProductionPlan;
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

        return view('production-trace::admin.dashboard.management', self::stats());
    }

    /**
     * Static + try/catch-wrapped so it can be safely embedded on the host
     * app's own aggregate dashboard, mirroring the established pattern
     * used by every other module here (e.g. production-sfl's
     * DashboardController::stats()). A failure here must never break a
     * shared dashboard page.
     */
    public static function stats(): array
    {
        try {
            $kpiReport = app(DailyKpiReportService::class);
            $kpi = app(KpiService::class);

            $today = now()->toDateString();
            $rangeFrom = now()->subDays(29)->toDateString();

            // One range query instead of 30 single-day ones — the report
            // service already loops date-by-date internally.
            $rangeRows = collect($kpiReport->build(['date_from' => $rangeFrom, 'date_to' => $today]));
            $overallByDate = $rangeRows->where('process', 'overall')->keyBy('date');
            $todayOverall = $overallByDate->get($today) ?? ['target' => 0, 'achievement' => 0, 'defect' => 0, 'inspected' => 0];

            $todaysProduction = (int) $todayOverall['achievement'];
            $todaysTarget = (int) $todayOverall['target'];
            $achievementPercent = $kpi->achievementPercent($todaysProduction, $todaysTarget);
            $overallDhu = $kpi->dhuPercent((float) $todayOverall['defect'], (float) $todayOverall['inspected']);

            $rangeDefect = (float) $overallByDate->sum('defect');
            $rangeInspected = (float) $overallByDate->sum('inspected');
            $rejectRate = $kpi->dhuPercent($rangeDefect, $rangeInspected);

            $wipByStage = TrcGarmentUnit::query()
                ->selectRaw('current_stage, COUNT(*) as qty')
                ->where('status', 'active')
                ->groupBy('current_stage')
                ->pluck('qty', 'current_stage');
            $wip = (int) $wipByStage->sum();

            $runningPlans = TrcProductionPlan::whereIn('status', ['confirmed', 'in_production'])->count();

            $delayedOrders = TrcPlanLine::query()
                ->whereNotNull('shipment_date')
                ->where('shipment_date', '<', $today)
                ->whereNotIn('status', ['shipped', 'closed'])
                ->count();

            $shipmentDueOrders = TrcPlanLine::query()
                ->whereNotNull('shipment_date')
                ->whereBetween('shipment_date', [$today, now()->addDays(7)->toDateString()])
                ->whereNotIn('status', ['shipped', 'closed'])
                ->count();

            $pendingPacking = (int) ($wipByStage['finishing_qc'] ?? 0);

            $pendingBuyerInspections = TrcBuyerInspection::query()
                ->whereDoesntHave('approval', fn ($q) => $q->where('status', 'released'))
                ->count();

            $buyerAgg = TrcBuyerInspection::with('approval')->whereBetween('inspection_date', [now()->subDays(30), now()])->get();
            $buyerInspected = (int) $buyerAgg->sum('inspected_qty');
            $buyerApproved = (int) $buyerAgg->sum(fn ($i) => $i->approval->approved_qty ?? 0);
            $buyerApprovalRate = $kpi->buyerApprovalPercent($buyerApproved, $buyerInspected);

            $topDefects = TrcSewingQcDefect::query()
                ->selectRaw('defect_type_id, SUM(qty) as total_qty')
                ->whereHas('defectType')
                ->groupBy('defect_type_id')
                ->orderByDesc('total_qty')
                ->with('defectType')
                ->limit(5)
                ->get();

            $ordersAtRisk = TrcPlanLine::query()
                ->with('planStyle')
                ->whereNotNull('shipment_date')
                ->where('shipment_date', '<', now())
                ->whereNotIn('status', ['shipped', 'closed'])
                ->orderBy('shipment_date')
                ->limit(10)
                ->get();

            $topBuyerRows = DB::table('trc_plan_lines')
                ->join('trc_plan_styles', 'trc_plan_styles.id', '=', 'trc_plan_lines.plan_style_id')
                ->join('trc_production_plans', 'trc_production_plans.id', '=', 'trc_plan_styles.production_plan_id')
                ->whereNull('trc_plan_lines.deleted_at')
                ->selectRaw('trc_production_plans.buyer_id, SUM(trc_plan_lines.total_order_qty) as total_qty, COUNT(DISTINCT trc_production_plans.id) as plan_count')
                ->groupBy('trc_production_plans.buyer_id')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();
            $buyerNames = Buyer::whereIn('id', $topBuyerRows->pluck('buyer_id'))->pluck('name', 'id');
            $topBuyers = $topBuyerRows->map(fn ($r) => (object) [
                'name' => $buyerNames[$r->buyer_id] ?? 'Unknown',
                'total_qty' => (int) $r->total_qty,
                'plan_count' => (int) $r->plan_count,
            ]);

            $topStyles = DB::table('trc_plan_lines')
                ->join('trc_plan_styles', 'trc_plan_styles.id', '=', 'trc_plan_lines.plan_style_id')
                ->whereNull('trc_plan_lines.deleted_at')
                ->selectRaw('trc_plan_styles.style_name, trc_plan_styles.style_no, SUM(trc_plan_lines.total_order_qty) as total_qty')
                ->groupBy('trc_plan_styles.style_name', 'trc_plan_styles.style_no')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();

            $statusBreakdown = TrcProductionPlan::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $productionTrend = $rangeRows->where('process', 'overall')->sortBy('date')->values()->map(fn ($r) => [
                'label' => \Illuminate\Support\Carbon::parse($r['date'])->format('d M'),
                'production' => (int) $r['achievement'],
                'target' => (int) $r['target'],
            ]);

            $totalShipments = TrcShipment::where('status', '!=', 'draft')->count();

            $shipmentTrend = TrcShipment::query()
                ->where('status', '!=', 'draft')
                ->where('created_at', '>=', now()->subMonths(6))
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(total_qty) as qty")
                ->groupBy('ym')
                ->orderBy('ym')
                ->get();

            return [
                'todayTarget' => $todaysTarget,
                'todayAchievement' => $todaysProduction,
                'todayAchievementPct' => $achievementPercent,
                'overallDhu' => $overallDhu,
                'rejectRate' => $rejectRate,
                'wip' => $wipByStage,
                'wipTotal' => $wip,
                'runningPlans' => $runningPlans,
                'delayedOrders' => $delayedOrders,
                'shipmentDueOrders' => $shipmentDueOrders,
                'pendingPacking' => $pendingPacking,
                'pendingBuyerInspections' => $pendingBuyerInspections,
                'buyerApprovalRate' => $buyerApprovalRate,
                'ordersAtRisk' => $ordersAtRisk,
                'topDefects' => $topDefects,
                'topBuyers' => $topBuyers,
                'topStyles' => $topStyles,
                'statusBreakdown' => $statusBreakdown,
                'productionTrend' => $productionTrend,
                'totalShipments' => $totalShipments,
                'shipmentTrend' => $shipmentTrend,
            ];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
