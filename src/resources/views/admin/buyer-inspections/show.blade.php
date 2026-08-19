@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle($inspection->inspection_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $inspection->inspection_no }} — {{ strtoupper($inspection->inspection_type) }}</h5>
            <a href="{{ route('tracing.buyer-inspections.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-info mb-3">
                <strong>Released for packing:</strong> {{ $releasedQty }} pcs (this plan line, all approvals combined)
            </div>

            <div class="row">
                <div class="col-md-3 mb-2"><strong>Style/PO:</strong> {{ $inspection->planLine->planStyle->style_name ?? '' }} / {{ $inspection->planLine->po_number ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Buyer:</strong> {{ $inspection->buyer->name ?? '-' }}</div>
                <div class="col-md-3 mb-2"><strong>Date:</strong> {{ $inspection->inspection_date?->format('d M Y') }}</div>
                <div class="col-md-3 mb-2"><strong>Result:</strong> <span class="badge bg-{{ ['approved' => 'success', 'hold' => 'warning', 'rejected' => 'danger'][$inspection->result] ?? 'secondary' }}">{{ ucfirst($inspection->result) }}</span></div>
                <div class="col-md-3 mb-2"><strong>Offered/Inspected:</strong> {{ $inspection->offered_qty }} / {{ $inspection->inspected_qty }}</div>
                <div class="col-md-3 mb-2"><strong>AQL / Sample:</strong> {{ $inspection->aql_level ?? '-' }} / {{ $inspection->sample_size ?? '-' }}</div>
                <div class="col-md-3 mb-2"><strong>Critical/Major/Minor:</strong> {{ $inspection->critical_found }}/{{ $inspection->major_found }}/{{ $inspection->minor_found }}</div>
                <div class="col-md-3 mb-2"><strong>Inspector:</strong> {{ $inspection->inspector_name ?? '-' }}</div>
                @if($inspection->parent)
                    <div class="col-md-6 mb-2"><strong>Re-inspection of:</strong> <a href="{{ route('tracing.buyer-inspections.show', $inspection->parent) }}">{{ $inspection->parent->inspection_no }}</a></div>
                @endif
                @if($inspection->report_ref)
                    <div class="col-md-6 mb-2"><strong>Report Ref:</strong> {{ $inspection->report_ref }}</div>
                @endif
            </div>

            @if($inspection->defects->isNotEmpty())
                <hr>
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr><th>Defect Type</th><th>Severity</th><th>Qty</th></tr></thead>
                    <tbody>
                        @foreach($inspection->defects as $defect)
                            <tr><td>{{ $defect->defectType->name ?? '-' }}</td><td>{{ ucfirst($defect->severity) }}</td><td>{{ $defect->qty }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(in_array($inspection->result, ['hold', 'rejected']))
                @can('trc_buyer_inspection.add')
                    <form method="POST" action="{{ route('tracing.buyer-inspections.re-inspect', $inspection) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm">Create Re-inspection</button>
                    </form>
                @endcan
            @endif

            @if($inspection->reInspections->isNotEmpty())
                <div class="mt-3">
                    <strong>Re-inspections:</strong>
                    @foreach($inspection->reInspections as $child)
                        <a href="{{ route('tracing.buyer-inspections.show', $child) }}" class="badge bg-secondary text-decoration-none">{{ $child->inspection_no }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Approval / Release (Module 12)</h6></div>
        <div class="card-body">
            @can('trc_buyer_approval.add')
                <form method="POST" action="{{ route('tracing.buyer-inspections.approve', $inspection) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Approved Qty <span class="text-danger">*</span></label>
                            <input type="number" name="approved_qty" min="0" class="form-control" value="{{ old('approved_qty', $inspection->approval->approved_qty ?? 0) }}" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Hold Qty</label>
                            <input type="number" name="hold_qty" min="0" class="form-control" value="{{ old('hold_qty', $inspection->approval->hold_qty ?? 0) }}">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Rejected Qty</label>
                            <input type="number" name="rejected_qty" min="0" class="form-control" value="{{ old('rejected_qty', $inspection->approval->rejected_qty ?? 0) }}">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Released Qty <span class="text-danger">*</span></label>
                            <input type="number" name="released_qty" min="0" class="form-control" value="{{ old('released_qty', $inspection->approval->released_qty ?? 0) }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Corrective Action</label>
                        <textarea name="corrective_action" class="form-control" rows="2">{{ old('corrective_action', $inspection->approval->corrective_action ?? '') }}</textarea>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="re_inspection_required" value="1" class="form-check-input" id="reInspReq" @checked(old('re_inspection_required', $inspection->approval->re_inspection_required ?? false))>
                        <label class="form-check-label" for="reInspReq">Re-inspection required</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Approval</button>
                </form>
            @endcan

            @if($inspection->approval)
                <hr>
                <div class="row">
                    <div class="col-md-3 mb-2"><strong>Status:</strong> <span class="badge bg-{{ $inspection->approval->status === 'released' ? 'success' : 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $inspection->approval->status)) }}</span></div>
                    <div class="col-md-3 mb-2"><strong>Released By:</strong> {{ $inspection->approval->releasedBy->name ?? '-' }}</div>
                    <div class="col-md-3 mb-2"><strong>Released At:</strong> {{ $inspection->approval->released_at?->format('d M Y H:i') ?? '-' }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
