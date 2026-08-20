@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Production Trace — Management Dashboard') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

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
    .trc-recent-table td { font-size: 13px; vertical-align: middle; padding: 8px 10px; }
    .trc-badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
    </style>

    {{-- ── Section Header ── --}}
    <div class="d-flex align-items-center justify-content-between mb-3 mt-1">
        <h4 class="mb-0" style="font-size:17px;font-weight:700;">
            <i class="fa-solid fa-barcode me-2" style="color:#2a4b7c;"></i> Production Trace — Management Dashboard
        </h4>
    </div>

    {{-- ── Stat Cards ── --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-lg">
            <div class="trc-stat-card">
                <div class="trc-stat-icon" style="background:#eef2f9;"><i class="fa-solid fa-industry" style="color:#2a4b7c;"></i></div>
                <div>
                    <div class="trc-stat-val" style="color:#2a4b7c;">{{ number_format($todayAchievement) }}</div>
                    <div class="trc-stat-lbl">Today's Production</div>
                    <div class="text-muted" style="font-size:11px;">of {{ number_format($todayTarget) }} target ({{ $todayAchievementPct }}%)</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="trc-stat-card">
                <div class="trc-stat-icon" style="background:{{ $overallDhu > 5 ? '#fff1f2' : '#ecfdf5' }};"><i class="fa-solid fa-magnifying-glass" style="color:{{ $overallDhu > 5 ? '#f43f5e' : '#10b981' }};"></i></div>
                <div>
                    <div class="trc-stat-val" style="color:{{ $overallDhu > 5 ? '#f43f5e' : '#10b981' }};">{{ $overallDhu }}%</div>
                    <div class="trc-stat-lbl">DHU (Today)</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="trc-stat-card">
                <div class="trc-stat-icon" style="background:#f5f0fb;"><i class="fa-solid fa-boxes-stacked" style="color:#7c3aed;"></i></div>
                <div>
                    <div class="trc-stat-val" style="color:#7c3aed;">{{ number_format($wipTotal) }}</div>
                    <div class="trc-stat-lbl">Total WIP</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="trc-stat-card">
                <div class="trc-stat-icon" style="background:{{ $delayedOrders > 0 ? '#fff1f2' : '#ecfdf5' }};"><i class="fa-solid fa-triangle-exclamation" style="color:{{ $delayedOrders > 0 ? '#f43f5e' : '#10b981' }};"></i></div>
                <div>
                    <div class="trc-stat-val" style="color:{{ $delayedOrders > 0 ? '#f43f5e' : '#10b981' }};">{{ number_format($delayedOrders) }}</div>
                    <div class="trc-stat-lbl">Delayed POs</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="trc-stat-card">
                <div class="trc-stat-icon" style="background:#ecfdf5;"><i class="fa-solid fa-user-tie" style="color:#10b981;"></i></div>
                <div>
                    <div class="trc-stat-val" style="color:#10b981;">{{ $buyerApprovalRate }}%</div>
                    <div class="trc-stat-lbl">Buyer Approval (30d)</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Trend + Pending Approvals ── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="trc-chart-card">
                <div class="trc-section-title">Production vs Target — Last 30 Days</div>
                <div id="trendChart" style="height:250px;"></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Pending Approvals</div>
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="trc-stat-val" style="color:#8b5cf6;font-size:20px;">{{ $pendingBuyerInspections }}</div>
                        <div class="trc-stat-lbl">Buyer QC</div>
                    </div>
                    <div class="col-6">
                        <div class="trc-stat-val" style="color:#0ea5e9;font-size:20px;">{{ $pendingPacking }}</div>
                        <div class="trc-stat-lbl">Awaiting Packing</div>
                    </div>
                    <div class="col-6 mt-3">
                        <div class="trc-stat-val" style="font-size:20px;">{{ number_format($totalShipments) }}</div>
                        <div class="trc-stat-lbl">Total Shipments</div>
                    </div>
                    <div class="col-6 mt-3">
                        <div class="trc-stat-val" style="color:#f43f5e;font-size:20px;">{{ $shipmentDueOrders }}</div>
                        <div class="trc-stat-lbl">Shipment Due (7d)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── WIP + Status Donut + Shipment Trend ── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">WIP by Stage</div>
                <div id="wipChart" style="height:230px;"></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Plans by Status</div>
                <div id="statusChart" style="height:230px;"></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Monthly Shipment Trend</div>
                <div id="shipmentTrendChart" style="height:230px;"></div>
            </div>
        </div>
    </div>

    {{-- ── Top Defects / Top Buyers / Quick Links ── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Top 5 Defects</div>
                @if($topDefects->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach($topDefects as $d)
                            <div class="d-flex align-items-center justify-content-between" style="font-size:13px;">
                                <span>{{ $d->defectType->name ?? 'Unspecified' }}</span>
                                <span class="trc-badge" style="background:#fff1f2;color:#f43f5e;">{{ $d->total_qty }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted text-center py-4" style="font-size:13px;">No defects recorded</div>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Top Buyers (by Qty)</div>
                @if($topBuyers->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach($topBuyers as $b)
                            <div class="d-flex align-items-center justify-content-between" style="font-size:13px;">
                                <span>{{ $b->name }} <span class="text-muted">({{ $b->plan_count }} plans)</span></span>
                                <span class="trc-badge" style="background:#eef2f9;color:#2a4b7c;">{{ number_format($b->total_qty) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted text-center py-4" style="font-size:13px;">No data yet</div>
                @endif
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

    {{-- ── Top Styles + Orders At Risk ── --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Top Styles (by Order Qty)</div>
                @if($topStyles->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach($topStyles as $st)
                            <div class="d-flex align-items-center justify-content-between" style="font-size:13px;">
                                <span>{{ $st->style_name }} <span class="text-muted">({{ $st->style_no }})</span></span>
                                <span class="trc-badge" style="background:#f5f0fb;color:#7c3aed;">{{ number_format($st->total_qty) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted text-center py-4" style="font-size:13px;">No data yet</div>
                @endif
            </div>
        </div>
        <div class="col-lg-8">
            <div class="trc-chart-card h-100">
                <div class="trc-section-title">Orders At Risk (past shipment date)</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background:#f8f9ff;">
                            <tr>
                                <th style="font-size:12px;color:#888;font-weight:600;border:none;padding:8px 10px;">Style / PO</th>
                                <th style="font-size:12px;color:#888;font-weight:600;border:none;padding:8px 10px;">Shipment Date</th>
                                <th style="font-size:12px;color:#888;font-weight:600;border:none;padding:8px 10px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ordersAtRisk as $ol)
                                <tr>
                                    <td class="trc-recent-table">{{ $ol->planStyle->style_name ?? '' }} / {{ $ol->po_number }}</td>
                                    <td class="trc-recent-table text-danger">{{ $ol->shipment_date?->format('d M Y') }}</td>
                                    <td class="trc-recent-table">{{ ucfirst($ol->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4" style="font-size:13px;">No orders at risk</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('js')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
(function () {
    var trendData = @json($productionTrend);
    var trendEl = document.getElementById('trendChart');
    if (trendEl) {
        new ApexCharts(trendEl, {
            series: [
                { name: 'Production', data: trendData.map(function (r) { return r.production; }) },
                { name: 'Target', data: trendData.map(function (r) { return r.target; }) },
            ],
            chart: { type: 'area', height: 250, toolbar: { show: false } },
            colors: ['#2a4b7c', '#c97a2b'],
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .35, opacityTo: .05 } },
            xaxis: { categories: trendData.map(function (r) { return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } }, tickAmount: 10 },
            yaxis: { labels: { style: { fontSize: '11px' } } },
            stroke: { curve: 'smooth', width: 2 },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f0f0f0', strokeDashArray: 4 },
            legend: { fontSize: '12px' },
        }).render();
    }

    var wipData = @json($wip);
    var wipEl = document.getElementById('wipChart');
    if (wipEl) {
        new ApexCharts(wipEl, {
            series: [{ name: 'Pieces', data: Object.values(wipData) }],
            chart: { type: 'bar', height: 230, toolbar: { show: false } },
            colors: ['#2a4b7c'],
            plotOptions: { bar: { horizontal: true, borderRadius: 3 } },
            xaxis: { categories: Object.keys(wipData), labels: { style: { fontSize: '11px' } } },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f0f0f0', strokeDashArray: 4 },
        }).render();
    }

    var statusData = @json($statusBreakdown);
    var statusEl = document.getElementById('statusChart');
    if (statusEl) {
        new ApexCharts(statusEl, {
            series: Object.values(statusData),
            chart: { type: 'donut', height: 230 },
            labels: Object.keys(statusData),
            colors: ['#94a3b8', '#2a4b7c', '#c97a2b', '#22c55e', '#f43f5e', '#6366f1'],
            legend: { position: 'bottom', fontSize: '11px' },
            dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
            plotOptions: { pie: { donut: { size: '65%' } } },
            stroke: { width: 0 },
        }).render();
    }

    var shipmentTrendData = @json($shipmentTrend);
    var shipmentTrendEl = document.getElementById('shipmentTrendChart');
    if (shipmentTrendEl) {
        new ApexCharts(shipmentTrendEl, {
            series: [{ name: 'Shipped Qty', data: shipmentTrendData.map(function (r) { return r.qty; }) }],
            chart: { type: 'line', height: 230, toolbar: { show: false } },
            colors: ['#0ea5e9'],
            xaxis: { categories: shipmentTrendData.map(function (r) { return r.ym; }), labels: { style: { fontSize: '11px' } } },
            dataLabels: { enabled: false },
            grid: { borderColor: '#f0f0f0', strokeDashArray: 4 },
        }).render();
    }
})();
</script>
@endpush
@endsection
