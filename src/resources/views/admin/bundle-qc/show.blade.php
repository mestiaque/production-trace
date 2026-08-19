@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Bundle QC Result — ' . $inspection->bundle->bundle_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    @php $bundle = $inspection->bundle; @endphp

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Inspection Result — {{ $bundle->bundle_no }}</h5>
            <a href="{{ route('tracing.bundle-qc.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Scan Another</a>
        </div>
        <div class="card-body">
            @if($bundle->isComplete())
                <div class="alert alert-success mb-3"><i class="fa-solid fa-circle-check"></i> Bundle is COMPLETE.</div>
            @else
                <div class="alert alert-danger fw-bold mb-3">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    INCOMPLETE — shortage {{ $bundle->shortageQty() }} pcs.
                </div>
            @endif

            <div class="row">
                <div class="col-md-3 mb-2"><strong>Inspection Date:</strong> {{ $inspection->inspection_date?->format('Y-m-d') }}</div>
                <div class="col-md-3 mb-2"><strong>Pass Qty:</strong> {{ $inspection->pass_qty }}</div>
                <div class="col-md-3 mb-2"><strong>Reject Qty:</strong> {{ $inspection->reject_qty }}</div>
                <div class="col-md-3 mb-2"><strong>Rework Qty:</strong> {{ $inspection->rework_qty }}</div>
                <div class="col-md-3 mb-2"><strong>Result:</strong> {{ ucfirst($inspection->result) }}</div>
                <div class="col-md-3 mb-2"><strong>Replacement Pass?:</strong> {{ $inspection->is_replacement_pass ? 'Yes' : 'No' }}</div>
                <div class="col-md-3 mb-2"><strong>Inspector:</strong> {{ $inspection->inspector?->name }}</div>
            </div>

            @if($inspection->defects->isNotEmpty())
                <hr>
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr><th>Defect Type</th><th>Qty</th><th>Remarks</th></tr></thead>
                    <tbody>
                        @foreach($inspection->defects as $defect)
                            <tr>
                                <td>{{ $defect->defectType?->name }}</td>
                                <td>{{ $defect->qty }}</td>
                                <td>{{ $defect->remarks }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(! $bundle->isComplete() && $bundle->replacementCuttings->isNotEmpty())
                <hr>
                <h6>Replacement Cutting</h6>
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr><th>Ref No</th><th>Requested</th><th>Cut</th><th>Received</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($bundle->replacementCuttings as $rc)
                            <tr>
                                <td>{{ $rc->ref_no }}</td>
                                <td>{{ $rc->requested_qty }}</td>
                                <td>{{ $rc->cut_qty }}</td>
                                <td>{{ $rc->received_qty }}</td>
                                <td>{{ ucfirst($rc->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <a href="{{ route('tracing.bundle-qc.create', ['bundle_id' => $bundle->id]) }}" class="btn btn-primary mt-3">Inspect Again</a>
        </div>
    </div>
</div>
@endsection
