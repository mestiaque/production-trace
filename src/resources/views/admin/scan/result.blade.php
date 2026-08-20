@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Scan Result') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Scan Result</h5>
            <a href="{{ route('tracing.scan.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Scan Another</a>
        </div>
        <div class="card-body">
            @if($barcode)
                <div class="alert alert-success">
                    <strong>{{ $barcode->code }}</strong> — {{ ucfirst(str_replace('_', ' ', $barcode->type)) }}
                    <span class="badge bg-secondary ms-2">Printed {{ $barcode->printed_count }}×</span>
                </div>

                @if($barcode->type === 'bundle' && $barcode->barcodeable && ! $barcode->barcodeable->isComplete())
                    <div class="alert alert-danger fw-bold">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        INCOMPLETE — shortage {{ $barcode->barcodeable->shortageQty() }} pcs. This bundle cannot move to the next stage until replacement cutting covers the shortage.
                    </div>
                @endif

                <div class="row mb-3">
                    @forelse($details as $label => $value)
                        <div class="col-md-4 mb-2"><strong>{{ $label }}:</strong> {{ $value ?? '-' }}</div>
                    @empty
                        <div class="col-12 text-muted">No further detail available for this code type yet.</div>
                    @endforelse
                </div>

                @if($barcode->type === 'garment')
                    <a href="{{ route('tracing.scan.timeline', $barcode) }}" class="btn btn-outline-primary btn-sm">
                        <i class="fa-solid fa-timeline"></i> Full Traceability Timeline
                    </a>
                @elseif(in_array($barcode->type, ['bundle', 'fabric_roll']))
                    <a href="{{ route('tracing.scan.reverse-trace', $barcode) }}" class="btn btn-outline-primary btn-sm">
                        <i class="fa-solid fa-diagram-project"></i> Reverse Trace (Downstream)
                    </a>
                @endif

                @can('trc_barcode.reprint')
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#reprintModal">
                        <i class="fa-solid fa-print"></i> Log Reprint
                    </button>

                    <div class="modal fade" id="reprintModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('tracing.scan.reprint', $barcode) }}">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title">Log Reprint — {{ $barcode->code }}</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Copies <span class="text-danger">*</span></label>
                                            <input type="number" name="copies" class="form-control" value="1" min="1" max="100" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Reason <span class="text-danger">*</span></label>
                                            <input type="text" name="reason" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Log</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endcan
            @else
                <div class="alert alert-danger mb-0">
                    <strong>{{ $searchedCode }}</strong> is not a registered barcode.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
