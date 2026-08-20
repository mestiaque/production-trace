@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Daily Target / Achievement / DHU') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daily Target / Achievement / DHU Report</h5>
            <a href="{{ route('tracing.reports.daily-kpi.export', request()->query()) }}" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $date_from }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $date_to }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Plan Line</label>
                    <select name="plan_line_id" class="form-control">
                        <option value="">— All —</option>
                        @foreach($planLinesOptions as $line)
                            <option value="{{ $line->id }}" @selected($plan_line_id == $line->id)>{{ $line->planStyle->style_name ?? '' }} / {{ $line->po_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Line</label>
                    <select name="line_id" class="form-control">
                        <option value="">— All —</option>
                        @foreach($linesOptions as $line)
                            <option value="{{ $line->id }}" @selected($line_id == $line->id)>{{ $line->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Process</label>
                    <select name="process" class="form-control">
                        <option value="">— All —</option>
                        @foreach(['cutting', 'embroidery', 'sewing', 'washing', 'printing', 'finishing', 'buyer_qc', 'packing', 'overall'] as $p)
                            <option value="{{ $p }}" @selected($process === $p)>{{ ucfirst(str_replace('_', ' ', $p)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Go</button>
                </div>
            </form>
        </div>
    </div>

    @can('trc_reports.set_target')
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">Set Daily Target</h6></div>
            <div class="card-body">
                <form method="POST" action="{{ route('tracing.reports.daily-target') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Process</label>
                        <select name="stage" class="form-control" required>
                            @foreach(['cutting', 'embroidery', 'sewing', 'washing', 'printing', 'finishing', 'buyer_qc', 'packing'] as $p)
                                <option value="{{ $p }}">{{ ucfirst(str_replace('_', ' ', $p)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Plan Line (optional)</label>
                        <select name="plan_line_id" class="form-control">
                            <option value="">— Global —</option>
                            @foreach($planLinesOptions as $line)
                                <option value="{{ $line->id }}">{{ $line->planStyle->style_name ?? '' }} / {{ $line->po_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Target Qty</label>
                        <input type="number" name="target_qty" min="0" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Report</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr><th>Date</th><th>Line/Dept</th><th>Process</th><th>Target</th><th>Achievement</th><th>Achv %</th><th>Defect</th><th>DHU %</th><th>Rework</th><th>Reject</th><th>QC Status</th></tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="{{ $row['process'] === 'overall' ? 'table-secondary fw-bold' : '' }}">
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['line_dept'] }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $row['process'])) }}</td>
                            <td>{{ $row['target'] }}</td>
                            <td>{{ $row['achievement'] }}</td>
                            <td>{{ $row['achievement_pct'] }}%</td>
                            <td>{{ $row['defect'] }}</td>
                            <td>{{ $row['dhu_pct'] }}%</td>
                            <td>{{ $row['rework'] }}</td>
                            <td>{{ $row['reject'] }}</td>
                            <td><span class="badge bg-{{ $row['qc_status'] === 'OK' ? 'success' : 'danger' }}">{{ $row['qc_status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-3">No data in this range.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
