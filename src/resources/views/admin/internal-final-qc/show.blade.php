@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Inspection — ' . $inspection->inspection_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $inspection->inspection_no }}</h5>
            <a href="{{ route('tracing.internal-final-qc.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-{{ $inspection->result === 'pass' ? 'success' : 'danger' }} mb-3">
                Result: <strong>{{ strtoupper($inspection->result) }}</strong> — Released Qty: <strong>{{ $inspection->released_qty }}</strong> / Offered {{ $inspection->offered_qty }}
            </div>
            <div class="row">
                <div class="col-md-3 mb-2"><strong>Style/PO:</strong> {{ $inspection->planLine->planStyle->style_name ?? '' }} / {{ $inspection->planLine->po_number ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Date:</strong> {{ $inspection->inspection_date?->format('d M Y') }}</div>
                <div class="col-md-3 mb-2"><strong>AQL Level:</strong> {{ $inspection->aql_level }}</div>
                <div class="col-md-3 mb-2"><strong>Sample Size:</strong> {{ $inspection->sample_size }}</div>
                <div class="col-md-3 mb-2"><strong>Accept / Reject Limit:</strong> {{ $inspection->accept_limit }} / {{ $inspection->reject_limit }}</div>
                <div class="col-md-3 mb-2"><strong>Critical/Major/Minor Found:</strong> {{ $inspection->critical_found }}/{{ $inspection->major_found }}/{{ $inspection->minor_found }}</div>
                <div class="col-md-3 mb-2"><strong>Inspector:</strong> {{ $inspection->inspector->name ?? '-' }}</div>
            </div>

            @if($inspection->defects->isNotEmpty())
                <hr>
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr><th>Defect Type</th><th>Severity</th><th>Qty</th><th>Remarks</th></tr></thead>
                    <tbody>
                        @foreach($inspection->defects as $defect)
                            <tr>
                                <td>{{ $defect->defectType->name ?? '-' }}</td>
                                <td>{{ ucfirst($defect->severity) }}</td>
                                <td>{{ $defect->qty }}</td>
                                <td>{{ $defect->remarks }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
