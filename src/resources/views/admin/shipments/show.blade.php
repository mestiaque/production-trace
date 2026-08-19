@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle($shipment->shipment_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $shipment->shipment_no }}</h5>
            <a href="{{ route('tracing.shipments.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="alert alert-info mb-3">
                <strong>Order Qty:</strong> {{ $shipment->planLine->total_order_qty }} —
                <strong>Shipped So Far:</strong> {{ $shipment->planLine->shipped_qty }} —
                <strong>Balance:</strong> {{ $balance }} —
                <strong>This Shipment:</strong> {{ $shipment->total_qty }} pcs / {{ $shipment->total_cartons }} cartons
            </div>

            <div class="row">
                <div class="col-md-3 mb-2"><strong>Style/PO:</strong> {{ $shipment->planLine->planStyle->style_name ?? '' }} / {{ $shipment->planLine->po_number ?? '' }}</div>
                <div class="col-md-3 mb-2"><strong>Status:</strong> <span class="badge bg-{{ ['draft' => 'secondary', 'dispatched' => 'success', 'delivered' => 'dark'][$shipment->status] ?? 'secondary' }}">{{ ucfirst($shipment->status) }}</span></div>
                <div class="col-md-3 mb-2"><strong>Plan Line Status:</strong> {{ ucfirst($shipment->planLine->status) }}</div>
                @if($shipment->planLine->closed_at)
                    <div class="col-md-3 mb-2"><strong>Closed:</strong> {{ $shipment->planLine->closed_at->format('d M Y') }} {{ $shipment->planLine->closed_reason ? '('.$shipment->planLine->closed_reason.')' : '' }}</div>
                @endif
            </div>

            @if($shipment->status === 'draft')
                @can('trc_shipment.add')
                    <hr>
                    <form method="POST" action="{{ route('tracing.shipments.add-carton', $shipment) }}" class="d-flex gap-2 align-items-end" style="max-width:420px">
                        @csrf
                        <div class="flex-grow-1">
                            <label class="form-label">Scan Carton to Add</label>
                            <input type="text" name="code" class="form-control" autofocus autocomplete="off" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add</button>
                    </form>

                    @if($shipment->cartons->isNotEmpty())
                        <form method="POST" action="{{ route('tracing.shipments.dispatch', $shipment) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Dispatch this shipment?')">
                                <i class="fa-solid fa-truck"></i> Dispatch Shipment
                            </button>
                        </form>
                    @endif
                @endcan
            @endif

            @can('trc_shipment.approve')
                @if($shipment->planLine->status !== 'closed')
                    <form method="POST" action="{{ route('tracing.plan-lines.short-close', $shipment->planLine) }}" class="mt-3 d-flex gap-2">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Short-close reason" style="max-width:300px" required>
                        <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Short-close this plan line order?')">Short-Close Order</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Cartons in this Shipment</h6></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Carton Code</th><th>Qty</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($shipment->cartons as $sc)
                        <tr>
                            <td>{{ $sc->carton->code }}</td>
                            <td>{{ $sc->carton->total_qty }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $sc->carton->status)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No cartons yet — scan one above.</td></tr>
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
