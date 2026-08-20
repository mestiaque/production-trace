@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Production Trace — Management Dashboard') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="row mb-3">
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Today's Target vs Achievement</div>
                    <div class="fs-4 fw-bold">{{ $todayAchievement }} / {{ $todayTarget }}</div>
                    <div class="text-muted">{{ $todayAchievementPct }}%</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Overall DHU (Today)</div>
                    <div class="fs-4 fw-bold {{ $overallDhu > 5 ? 'text-danger' : 'text-success' }}">{{ $overallDhu }}%</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Reject Rate (30 days)</div>
                    <div class="fs-4 fw-bold {{ $rejectRate > 5 ? 'text-danger' : 'text-success' }}">{{ $rejectRate }}%</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Total WIP</div>
                    <div class="fs-4 fw-bold">{{ number_format($wipTotal) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Running Plans</div>
                    <div class="fs-4 fw-bold">{{ number_format($runningPlans) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Delayed POs</div>
                    <div class="fs-4 fw-bold {{ $delayedOrders > 0 ? 'text-danger' : '' }}">{{ number_format($delayedOrders) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Shipment Due (7 days)</div>
                    <div class="fs-4 fw-bold {{ $shipmentDueOrders > 0 ? 'text-warning' : '' }}">{{ number_format($shipmentDueOrders) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Buyer Approval Rate (30 days)</div>
                    <div class="fs-4 fw-bold">{{ $buyerApprovalRate }}%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-8 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Production vs Target — Last 30 Days</h6></div>
                <div class="card-body"><div id="trendChart"></div></div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Pending Approvals</h6></div>
                <div class="card-body">
                    <div class="row text-center g-3">
                        <div class="col-6">
                            <div class="fs-4 fw-bold text-purple">{{ $pendingBuyerInspections }}</div>
                            <div class="text-muted small">Buyer QC</div>
                        </div>
                        <div class="col-6">
                            <div class="fs-4 fw-bold text-info">{{ $pendingPacking }}</div>
                            <div class="text-muted small">Awaiting Packing</div>
                        </div>
                        <div class="col-6">
                            <div class="fs-4 fw-bold">{{ number_format($totalShipments) }}</div>
                            <div class="text-muted small">Total Shipments</div>
                        </div>
                        <div class="col-6">
                            <div class="fs-4 fw-bold {{ $overallDhu > 5 ? 'text-danger' : 'text-success' }}">{{ $overallDhu }}%</div>
                            <div class="text-muted small">DHU (Today)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">WIP Funnel by Stage</h6></div>
                <div class="card-body"><div id="wipChart"></div></div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Plans by Status</h6></div>
                <div class="card-body"><div id="statusChart"></div></div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Monthly Shipment Trend</h6></div>
                <div class="card-body"><div id="shipmentTrendChart"></div></div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Top 5 Defects</h6></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>Defect Type</th><th>Qty</th></tr></thead>
                        <tbody>
                            @forelse($topDefects as $d)
                                <tr><td>{{ $d->defectType->name ?? 'Unspecified' }}</td><td>{{ $d->total_qty }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">No defects recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Top Buyers (by Qty)</h6></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>Buyer</th><th>Plans</th><th>Qty</th></tr></thead>
                        <tbody>
                            @forelse($topBuyers as $b)
                                <tr><td>{{ $b->name }}</td><td>{{ $b->plan_count }}</td><td>{{ number_format($b->total_qty) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No data yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Top Styles (by Order Qty)</h6></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>Style</th><th>Qty</th></tr></thead>
                        <tbody>
                            @forelse($topStyles as $st)
                                <tr><td>{{ $st->style_name }} <span class="text-muted">({{ $st->style_no }})</span></td><td>{{ number_format($st->total_qty) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">No data yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Orders At Risk (past shipment date)</h6></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead><tr><th>Style/PO</th><th>Shipment Date</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($ordersAtRisk as $ol)
                                <tr>
                                    <td>{{ $ol->planStyle->style_name ?? '' }} / {{ $ol->po_number }}</td>
                                    <td>{{ $ol->shipment_date?->format('d M Y') }}</td>
                                    <td>{{ ucfirst($ol->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No orders at risk.</td></tr>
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
            chart: { type: 'area', height: 280, toolbar: { show: false } },
            colors: ['#2a4b7c', '#c97a2b'],
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .35, opacityTo: .05 } },
            xaxis: { categories: trendData.map(function (r) { return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } }, tickAmount: 10 },
            stroke: { curve: 'smooth', width: 2 },
            dataLabels: { enabled: false },
        }).render();
    }

    var wipData = @json($wip);
    var wipEl = document.getElementById('wipChart');
    if (wipEl) {
        new ApexCharts(wipEl, {
            series: [{ name: 'Pieces', data: Object.values(wipData) }],
            chart: { type: 'bar', height: 280, toolbar: { show: false } },
            colors: ['#2a4b7c'],
            xaxis: { categories: Object.keys(wipData) },
            plotOptions: { bar: { horizontal: true } },
        }).render();
    }

    var statusData = @json($statusBreakdown);
    var statusEl = document.getElementById('statusChart');
    if (statusEl) {
        new ApexCharts(statusEl, {
            series: Object.values(statusData),
            chart: { type: 'donut', height: 280 },
            labels: Object.keys(statusData),
            colors: ['#94a3b8', '#2a4b7c', '#c97a2b', '#22c55e', '#f43f5e'],
            legend: { position: 'bottom', fontSize: '11px' },
            plotOptions: { pie: { donut: { size: '65%' } } },
        }).render();
    }

    var trendData2 = @json($shipmentTrend);
    var trendEl2 = document.getElementById('shipmentTrendChart');
    if (trendEl2) {
        new ApexCharts(trendEl2, {
            series: [{ name: 'Shipped Qty', data: trendData2.map(function (r) { return r.qty; }) }],
            chart: { type: 'line', height: 280, toolbar: { show: false } },
            colors: ['#0ea5e9'],
            xaxis: { categories: trendData2.map(function (r) { return r.ym; }) },
        }).render();
    }
})();
</script>
@endpush
@endsection
