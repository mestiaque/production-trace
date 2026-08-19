@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Inspection') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Fabric Inspection — {{ $inspection->roll->roll_no ?? '-' }}</h5>
            <a href="{{ route('tracing.fabric-inspections.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3"><strong>Roll:</strong> {{ $inspection->roll->roll_no ?? '-' }} ({{ $inspection->roll->code ?? '' }})</div>
                <div class="col-md-3"><strong>Fabric:</strong> {{ $inspection->roll->receiptItem->fabric->fabric_code ?? '-' }}</div>
                <div class="col-md-3"><strong>Date:</strong> {{ optional($inspection->inspection_date)->format('d M Y') }}</div>
                <div class="col-md-3"><strong>Inspected Qty:</strong> {{ $inspection->inspected_qty }}</div>
                <div class="col-md-3"><strong>Defect Points:</strong> {{ $inspection->defect_points }}</div>
                <div class="col-md-3"><strong>Points/100sqyd:</strong> {{ $inspection->points_per_100sqyd }}</div>
                <div class="col-md-3">
                    <strong>Result:</strong>
                    <span class="badge p-1 text-white bg-{{ ['pass' => 'success', 'hold' => 'warning', 'reject' => 'danger'][$inspection->result] ?? 'secondary' }}">
                        {{ ucfirst($inspection->result) }}
                    </span>
                </div>
                <div class="col-md-3"><strong>Inspector:</strong> {{ $inspection->inspector->name ?? '-' }}</div>
                <div class="col-md-3"><strong>Shade:</strong> {{ ucfirst($inspection->shade_result ?? '-') }}</div>
                <div class="col-md-3"><strong>Width:</strong> {{ ucfirst($inspection->width_result ?? '-') }}</div>
                <div class="col-md-3"><strong>GSM:</strong> {{ ucfirst($inspection->gsm_result ?? '-') }}</div>
                <div class="col-md-3"><strong>Shrinkage:</strong> {{ ucfirst($inspection->shrinkage_result ?? '-') }}</div>
                @if($inspection->remarks)
                    <div class="col-12 mt-2"><strong>Remarks:</strong> {{ $inspection->remarks }}</div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Defect Type</th><th>Point Value</th><th>Qty</th><th>Total Points</th><th>Position</th></tr></thead>
                    <tbody>
                        @forelse($inspection->defects as $defect)
                            <tr>
                                <td>{{ $defect->defectType->name ?? '-' }}</td>
                                <td>{{ $defect->point_value }}</td>
                                <td>{{ $defect->qty }}</td>
                                <td>{{ $defect->totalPoints() }}</td>
                                <td>{{ $defect->position }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No defects recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
