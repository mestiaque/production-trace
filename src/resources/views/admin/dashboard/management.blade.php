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
                    <div class="text-muted small">Buyer Approval Rate (30 days)</div>
                    <div class="fs-4 fw-bold">{{ $buyerApprovalRate }}%</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Orders At Risk</div>
                    <div class="fs-4 fw-bold {{ $ordersAtRisk->count() > 0 ? 'text-danger' : '' }}">{{ $ordersAtRisk->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">WIP Funnel by Stage</h6></div>
                <div class="card-body"><div id="wipChart"></div></div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header"><h6 class="mb-0">Monthly Shipment Trend</h6></div>
                <div class="card-body"><div id="shipmentTrendChart"></div></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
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
        <div class="col-md-6 mb-3">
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
    var wipData = @json($wip);
    var wipEl = document.getElementById('wipChart');
    if (wipEl) {
        new ApexCharts(wipEl, {
            series: [{ name: 'Pieces', data: Object.values(wipData) }],
            chart: { type: 'bar', height: 280, toolbar: { show: false } },
            xaxis: { categories: Object.keys(wipData) },
            plotOptions: { bar: { horizontal: true } },
        }).render();
    }

    var trendData = @json($shipmentTrend);
    var trendEl = document.getElementById('shipmentTrendChart');
    if (trendEl) {
        new ApexCharts(trendEl, {
            series: [{ name: 'Shipped Qty', data: trendData.map(function (r) { return r.qty; }) }],
            chart: { type: 'line', height: 280, toolbar: { show: false } },
            xaxis: { categories: trendData.map(function (r) { return r.ym; }) },
        }).render();
    }
})();
</script>
@endpush
@endsection
