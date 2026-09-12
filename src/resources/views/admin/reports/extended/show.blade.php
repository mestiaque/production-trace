@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle($title) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $title }}</h5>
            <div>
                <a href="{{ route('tracing.reports.extended.export.excel', array_merge(['key' => $key], $filters)) }}" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-excel"></i> Excel</a>
                <a href="{{ route('tracing.reports.extended.export.pdf', array_merge(['key' => $key], $filters)) }}" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                <a href="{{ route('tracing.reports.extended.index') }}" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-2">
                    <select name="plan_line_id" class="form-control">
                        <option value="">— Plan Line —</option>
                        @foreach($planLinesOptions as $p)
                            <option value="{{ $p->id }}" @selected(($filters['plan_line_id'] ?? null) == $p->id)>{{ $p->planStyle->style_name ?? '' }} / {{ $p->po_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="buyer_id" class="form-control">
                        <option value="">— Buyer —</option>
                        @foreach($buyersOptions as $b)
                            <option value="{{ $b->id }}" @selected(($filters['buyer_id'] ?? null) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><input type="text" name="po_no" class="form-control" placeholder="PO No" value="{{ $filters['po_no'] ?? '' }}"></div>
                <div class="col-md-2"><input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}"></div>
                <div class="col-md-2"><input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}"></div>
                <div class="col-md-2"><button type="submit" class="btn btn-outline-secondary w-100">Filter</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            @foreach($headers as $h)
                                <th>{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                @foreach($row as $val)
                                    <td>{{ $val }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ max(1, count($headers)) }}" class="text-center text-muted">No data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($key === 'quality_dhu_rft')
        @can('trc_reports.manage_quality_action')
            <div class="card">
                <div class="card-header"><h6 class="mb-0">Record Root Cause / Corrective Action</h6></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('tracing.reports.extended.quality-action.save') }}" class="row g-2">
                        @csrf
                        <div class="col-md-2">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Plan Line (PO)</label>
                            <select name="plan_line_id" class="form-control" required>
                                @foreach($planLinesOptions as $p)
                                    <option value="{{ $p->id }}">{{ $p->planStyle->style_name ?? '' }} / {{ $p->po_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Inspection Point</label>
                            <select name="process" class="form-control" required>
                                @foreach(['cutting', 'embroidery', 'sewing', 'washing', 'printing', 'finishing', 'buyer_qc', 'packing'] as $p)
                                    <option value="{{ $p }}">{{ ucfirst(str_replace('_', ' ', $p)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Defect Type</label>
                            <select name="defect_type_id" class="form-control">
                                <option value="">—</option>
                                @foreach($defectTypesOptions as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control" required>
                                <option value="open">Open</option>
                                <option value="in_progress">In Progress</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Root Cause</label>
                            <textarea name="root_cause" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Corrective Action</label>
                            <textarea name="corrective_action" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" name="due_date" class="form-control">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    @endif
</div>
@endsection
