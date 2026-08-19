@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('DHU / Pareto Report') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-0">DHU / Pareto Report</h5></div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Line</label>
                    <select name="line_id" class="form-control">
                        <option value="">— All Lines —</option>
                        @foreach($linesOptions as $line)
                            <option value="{{ $line->id }}" @selected($lineId == $line->id)>{{ $line->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
            </form>

            <div class="alert alert-info mb-0">
                Overall DHU ({{ $from }} — {{ $to }}): <strong>{{ $manualDhu }}%</strong>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">By Line</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Line</th><th>Inspected</th><th>Defects</th><th>Pass</th><th>Rework</th><th>Reject</th><th>DHU %</th></tr></thead>
                <tbody>
                    @forelse($byLine as $row)
                        <tr>
                            <td>{{ $row->line->name ?? '-' }}</td>
                            <td>{{ $row->inspected }}</td>
                            <td>{{ $row->defects }}</td>
                            <td>{{ $row->pass_qty }}</td>
                            <td>{{ $row->rework_qty }}</td>
                            <td>{{ $row->reject_qty }}</td>
                            <td><strong>{{ $row->dhu }}%</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No inspections in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Top Defects (Pareto)</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>#</th><th>Defect Type</th><th>Total Qty</th></tr></thead>
                <tbody>
                    @forelse($pareto as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $row->defectType->name ?? 'Unspecified' }}</td>
                            <td>{{ $row->total_qty }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No defects in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
