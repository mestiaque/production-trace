@php
    try {
        $trcStats = \ME\ProductionTrace\Http\Controllers\TrcDashboardController::stats();
    } catch (\Throwable $e) {
        $trcStats = null;
    }
@endphp
@if($trcStats)
@php
    $s               = $trcStats;
    $trendLabels     = collect($s['productionTrend'])->pluck('label')->toJson();
    $trendProduction = collect($s['productionTrend'])->pluck('production')->toJson();
    $trendTarget     = collect($s['productionTrend'])->pluck('target')->toJson();
    $wipLabels       = collect($s['wip'])->keys()->map(fn ($k) => ucfirst(str_replace('_', ' ', $k)))->toJson();
    $wipValues       = collect($s['wip'])->values()->toJson();
    $statusLabels    = collect($s['statusBreakdown'])->keys()->map(fn ($k) => ucfirst(str_replace('_', ' ', $k)))->toJson();
    $statusValues    = collect($s['statusBreakdown'])->values()->toJson();
    $widgetId        = 'trc_widget_' . uniqid();
@endphp

<style>
.trc-stat-card-link { display: block; text-decoration: none; color: inherit; height: 100%; }
.trc-stat-card { background: #fff; border-radius: 12px; padding: 20px 18px; display: flex; align-items: center; gap: 16px; box-shadow: 0 2px 12px rgba(0,0,0,.07); border: none; transition: transform .2s, box-shadow .2s; height: 100%; }
.trc-stat-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.11); }
.trc-stat-icon { width: 54px; height: 54px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
.trc-stat-val { font-size: 24px; font-weight: 700; line-height: 1; margin-bottom: 3px; }
.trc-stat-lbl { font-size: 12px; color: #888; font-weight: 500; text-transform: uppercase; letter-spacing: .5px; }
.trc-section-title { font-size: 13px; font-weight: 700; color: #444; text-transform: uppercase; letter-spacing: 1px; border-left: 3px solid #2a4b7c; padding-left: 10px; margin-bottom: 16px; }
.trc-chart-card { background: #fff; border-radius: 12px; padding: 18px 20px; box-shadow: 0 2px 12px rgba(0,0,0,.07); height: 100%; }
.trc-quick-btn { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 10px; background: #eef2f9; border: 1px solid #dbe4f0; color: #444; font-size: 13px; font-weight: 500; text-decoration: none; transition: all .2s; }
.trc-quick-btn:hover { background: #2a4b7c; color: #fff; border-color: #2a4b7c; }
.trc-quick-btn i { width: 20px; text-align: center; }
</style>

{{-- ── Section Header ── --}}
<div class="d-flex align-items-center justify-content-between mb-3 mt-1">
    <h4 class="mb-0" style="font-size:17px;font-weight:700;">
        <i class="fa-solid fa-barcode me-2" style="color:#2a4b7c;"></i> Production Trace Overview
    </h4>
    @if(\Illuminate\Support\Facades\Route::has('tracing.dashboard.management'))
        <a href="{{ route('tracing.dashboard.management') }}" class="btn btn-sm btn-outline-secondary" style="font-size:12px;">
            <i class="fa-solid fa-gauge me-1"></i> Full Dashboard
        </a>
    @endif
</div>

{{-- ── Stat Cards ── --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-lg">
        <div class="trc-stat-card">
            <div class="trc-stat-icon" style="background:#eef2f9;"><i class="fa-solid fa-industry" style="color:#2a4b7c;"></i></div>
            <div>
                <div class="trc-stat-val" style="color:#2a4b7c;">{{ number_format($s['todayAchievement']) }}</div>
                <div class="trc-stat-lbl">Today's Production</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="trc-stat-card">
            <div class="trc-stat-icon" style="background:#ecfdf5;"><i class="fa-solid fa-chart-line" style="color:#10b981;"></i></div>
            <div>
                <div class="trc-stat-val" style="color:#10b981;">{{ $s['todayAchievementPct'] }}%</div>
                <div class="trc-stat-lbl">Achievement</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="trc-stat-card">
            <div class="trc-stat-icon" style="background:{{ $s['overallDhu'] > 5 ? '#fff1f2' : '#ecfdf5' }};"><i class="fa-solid fa-magnifying-glass" style="color:{{ $s['overallDhu'] > 5 ? '#f43f5e' : '#10b981' }};"></i></div>
            <div>
                <div class="trc-stat-val" style="color:{{ $s['overallDhu'] > 5 ? '#f43f5e' : '#10b981' }};">{{ $s['overallDhu'] }}%</div>
                <div class="trc-stat-lbl">DHU (Today)</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="trc-stat-card">
            <div class="trc-stat-icon" style="background:#f5f0fb;"><i class="fa-solid fa-boxes-stacked" style="color:#7c3aed;"></i></div>
            <div>
                <div class="trc-stat-val" style="color:#7c3aed;">{{ number_format($s['wipTotal']) }}</div>
                <div class="trc-stat-lbl">Total WIP</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="trc-stat-card">
            <div class="trc-stat-icon" style="background:#fff1f2;"><i class="fa-solid fa-triangle-exclamation" style="color:#f43f5e;"></i></div>
            <div>
                <div class="trc-stat-val" style="color:#f43f5e;">{{ number_format($s['delayedOrders']) }}</div>
                <div class="trc-stat-lbl">Delayed POs</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg">
        <div class="trc-stat-card">
            <div class="trc-stat-icon" style="background:#f0f9ff;"><i class="fa-solid fa-ship" style="color:#0ea5e9;"></i></div>
            <div>
                <div class="trc-stat-val" style="color:#0ea5e9;">{{ number_format($s['shipmentDueOrders']) }}</div>
                <div class="trc-stat-lbl">Shipment Due (7d)</div>
            </div>
        </div>
    </div>
</div>

{{-- ── Trend + Pending Approvals ── --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="trc-chart-card">
            <div class="trc-section-title">Production vs Target – Last 30 Days</div>
            <div id="{{ $widgetId }}_trend" style="height:220px;"></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="trc-chart-card h-100">
            <div class="trc-section-title">Pending Approvals</div>
            <div class="row g-2 text-center">
                <div class="col-6">
                    <div class="trc-stat-val" style="color:#8b5cf6;font-size:20px;">{{ $s['pendingBuyerInspections'] }}</div>
                    <div class="trc-stat-lbl">Buyer QC</div>
                </div>
                <div class="col-6">
                    <div class="trc-stat-val" style="color:#0ea5e9;font-size:20px;">{{ $s['pendingPacking'] }}</div>
                    <div class="trc-stat-lbl">Awaiting Packing</div>
                </div>
                <div class="col-6 mt-3">
                    <div class="trc-stat-val" style="color:#10b981;font-size:20px;">{{ $s['buyerApprovalRate'] }}%</div>
                    <div class="trc-stat-lbl">Buyer Approval (30d)</div>
                </div>
                <div class="col-6 mt-3">
                    <div class="trc-stat-val" style="color:#f43f5e;font-size:20px;">{{ $s['rejectRate'] }}%</div>
                    <div class="trc-stat-lbl">Reject Rate (30d)</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── WIP + Plan Status Donut + Quick Links ── --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="trc-chart-card h-100">
            <div class="trc-section-title">WIP by Stage</div>
            <div id="{{ $widgetId }}_wip" style="height:230px;"></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="trc-chart-card h-100">
            <div class="trc-section-title">Plans by Status</div>
            <div id="{{ $widgetId }}_status" style="height:230px;"></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="trc-chart-card h-100">
            <div class="trc-section-title">Top Buyers (by Qty)</div>
            @if($s['topBuyers']->isNotEmpty())
                <div class="d-flex flex-column gap-2">
                    @foreach($s['topBuyers'] as $row)
                        <div class="d-flex align-items-center justify-content-between" style="font-size:13px;">
                            <span>{{ $row->name }}</span>
                            <span class="text-muted">{{ number_format($row->total_qty) }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-muted text-center py-4" style="font-size:13px;">No data yet</div>
            @endif
        </div>
    </div>
</div>

{{-- ── Top Styles + Quick Links ── --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="trc-chart-card h-100">
            <div class="trc-section-title">Top Styles (by Order Qty)</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Style</th><th>Style No</th><th class="text-end">Order Qty</th></tr></thead>
                    <tbody>
                        @forelse($s['topStyles'] as $row)
                            <tr>
                                <td>{{ $row->style_name }}</td>
                                <td>{{ $row->style_no }}</td>
                                <td class="text-end">{{ number_format($row->total_qty) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No data yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="trc-chart-card h-100">
            <div class="trc-section-title">Quick Links</div>
            <div class="d-flex flex-column gap-2">
                @can('trc_production_plan.list')<a href="{{ route('tracing.production-plans.index') }}" class="trc-quick-btn"><i class="fa-solid fa-clipboard-list"></i> Production Plans</a>@endcan
                @can('trc_barcode.view')<a href="{{ route('tracing.scan.index') }}" class="trc-quick-btn"><i class="fa-solid fa-barcode"></i> Scan</a>@endcan
                @can('trc_reports.view')<a href="{{ route('tracing.reports.daily-kpi') }}" class="trc-quick-btn"><i class="fa-solid fa-chart-line"></i> Daily KPI Report</a>@endcan
                <a href="{{ route('tracing.guide.index') }}" class="trc-quick-btn"><i class="fa-solid fa-book-open"></i> User Guideline</a>
            </div>
        </div>
    </div>
</div>

{{-- ── ApexCharts ── --}}
@push('js')
<script>
(function() {
    var trendLabels = {!! $trendLabels !!};
    var trendProduction = {!! $trendProduction !!};
    var trendTarget = {!! $trendTarget !!};
    var wipLabels = {!! $wipLabels !!};
    var wipValues = {!! $wipValues !!};
    var statusLabels = {!! $statusLabels !!};
    var statusValues = {!! $statusValues !!};

    function initCharts() {
        new ApexCharts(document.getElementById('{{ $widgetId }}_trend'), {
            series: [
                { name: 'Production', data: trendProduction },
                { name: 'Target', data: trendTarget },
            ],
            chart: { type: 'area', height: 220, toolbar: { show: false } },
            colors: ['#2a4b7c', '#c97a2b'],
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .35, opacityTo: .05 } },
            xaxis: { categories: trendLabels, labels: { rotate: -45, style: { fontSize: '10px' } }, tickAmount: 10 },
            yaxis: { labels: { style: { fontSize: '11px' } } },
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 2 },
            grid: { borderColor: '#f0f0f0', strokeDashArray: 4 },
            legend: { fontSize: '12px' },
        }).render();

        new ApexCharts(document.getElementById('{{ $widgetId }}_wip'), {
            series: [{ name: 'Pieces', data: wipValues }],
            chart: { type: 'bar', height: 230, toolbar: { show: false } },
            colors: ['#2a4b7c'],
            plotOptions: { bar: { horizontal: true, borderRadius: 3 } },
            xaxis: { categories: wipLabels, labels: { style: { fontSize: '11px' } } },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f0f0f0', strokeDashArray: 4 },
        }).render();

        new ApexCharts(document.getElementById('{{ $widgetId }}_status'), {
            series: statusValues,
            chart: { type: 'donut', height: 230 },
            labels: statusLabels,
            colors: ['#94a3b8', '#2a4b7c', '#c97a2b', '#22c55e', '#f43f5e', '#6366f1'],
            legend: { position: 'bottom', fontSize: '11px' },
            dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
            plotOptions: { pie: { donut: { size: '65%' } } },
            stroke: { width: 0 },
        }).render();
    }

    if (typeof ApexCharts !== 'undefined') {
        initCharts();
    } else {
        var scriptTag = document.createElement('script');
        scriptTag.src = '{{ asset("admin/assets/js/apexcharts/apexcharts.min.js") }}';
        scriptTag.onload = initCharts;
        document.head.appendChild(scriptTag);
    }
})();
</script>
@endpush
@endif
