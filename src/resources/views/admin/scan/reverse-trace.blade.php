@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Reverse Trace — ' . $barcode->code) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Reverse Trace — {{ $barcode->code }} ({{ ucfirst(str_replace('_', ' ', $barcode->type)) }})</h5>
            <a href="{{ route('tracing.scan.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-warning mb-0">
                <i class="fa-solid fa-circle-info"></i>
                Approximate: exact piece-level {{ $barcode->type === 'bundle' ? 'bundle' : 'fabric roll' }} linkage isn't tracked in this build — showing every downstream unit/carton for the same plan line{{ $barcode->type === 'bundle' ? ' and size' : '' }}.
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">Downstream Garment Units ({{ $units->count() }}{{ $units->count() >= 500 ? '+' : '' }})</h6></div>
        <div class="table-responsive" style="max-height:400px; overflow-y:auto">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Code</th><th>Current Stage</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($units as $unit)
                        <tr>
                            <td>{{ $unit->code }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $unit->current_stage)) }}</td>
                            <td>{{ ucfirst($unit->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No downstream units found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Downstream Cartons ({{ $cartons->count() }})</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Carton Code</th><th>Qty</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($cartons as $carton)
                        <tr>
                            <td>{{ $carton->code }}</td>
                            <td>{{ $carton->total_qty }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $carton->status)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No downstream cartons found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
