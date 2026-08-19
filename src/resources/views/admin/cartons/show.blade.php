@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Carton — ' . $carton->code) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Carton {{ $carton->code }}</h5>
            <a href="{{ route('tracing.packing-lists.show', $carton->packing_list_id) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Packing List</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2"><strong>Style/PO:</strong> {{ $carton->packingList->planLine->planStyle->style_name ?? '' }} / {{ $carton->packingList->planLine->po_number ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Status:</strong> <span class="badge bg-{{ ['open' => 'warning', 'closed' => 'success'][$carton->status] ?? 'secondary' }}">{{ ucfirst($carton->status) }}</span></div>
                <div class="col-md-3 mb-2"><strong>Total Packed:</strong> {{ $carton->total_qty }}</div>
                @if($carton->reopen_count > 0)
                    <div class="col-md-3 mb-2"><strong>Reopened:</strong> {{ $carton->reopen_count }}× (last by {{ $carton->reopenedBy->name ?? '-' }} at {{ $carton->reopened_at?->format('d M Y H:i') }})</div>
                @endif
            </div>

            @if($carton->status === 'open')
                @can('trc_carton.add')
                    <form method="POST" action="{{ route('tracing.cartons.scan', $carton) }}" class="d-flex gap-2 align-items-end" style="max-width:420px">
                        @csrf
                        <div class="flex-grow-1">
                            <label class="form-label">Scan Garment Piece</label>
                            <input type="text" name="code" class="form-control" autofocus autocomplete="off" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Pack</button>
                    </form>
                @endcan

                <hr>
                <h6>Close Carton</h6>
                @can('trc_carton.add')
                    <form method="POST" action="{{ route('tracing.cartons.close', $carton) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-2">
                            <label class="form-label">Gross Wt (kg)</label>
                            <input type="number" step="0.001" name="gross_weight" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Net Wt (kg)</label>
                            <input type="number" step="0.001" name="net_weight" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Length (cm)</label>
                            <input type="number" step="0.01" name="length" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Width (cm)</label>
                            <input type="number" step="0.01" name="width" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Height (cm)</label>
                            <input type="number" step="0.01" name="height" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success w-100">Close Carton</button>
                        </div>
                    </form>
                @endcan
            @else
                <div class="row mt-2">
                    <div class="col-md-2 mb-2"><strong>Gross Wt:</strong> {{ $carton->gross_weight ?? '-' }} kg</div>
                    <div class="col-md-2 mb-2"><strong>Net Wt:</strong> {{ $carton->net_weight ?? '-' }} kg</div>
                    <div class="col-md-2 mb-2"><strong>Dims (LxWxH):</strong> {{ $carton->length ?? '-' }}x{{ $carton->width ?? '-' }}x{{ $carton->height ?? '-' }} cm</div>
                    <div class="col-md-2 mb-2"><strong>CBM:</strong> {{ $carton->cbm ?? '-' }}</div>
                </div>
                <a href="{{ route('tracing.cartons.label', $carton) }}" target="_blank" class="btn btn-outline-primary btn-sm mt-2"><i class="fa-solid fa-print"></i> Print Label</a>
                @can('trc_carton.approve')
                    <form method="POST" action="{{ route('tracing.cartons.reopen', $carton) }}" class="d-inline mt-2">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Reopen this closed carton? This is logged.')">Reopen Carton</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Contents (by size)</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Size</th><th>Qty</th></tr></thead>
                <tbody>
                    @forelse($carton->items as $item)
                        <tr><td>{{ $item->size->name ?? '-' }}</td><td>{{ $item->qty }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted py-3">No pieces packed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('js')
<script>
    document.querySelector('input[name="code"]')?.focus();
</script>
@endpush
@endsection
