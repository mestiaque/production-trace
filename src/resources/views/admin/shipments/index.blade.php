@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Shipments') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Shipments</h5>
            @can('trc_shipment.add')
                <a href="{{ route('tracing.shipments.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Shipment</a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead><tr><th>#</th><th>Shipment No</th><th>Style/PO</th><th>Buyer</th><th>Cartons</th><th>Qty</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($shipments as $sh)
                        <tr>
                            <td>{{ $loop->iteration + $shipments->firstItem() - 1 }}</td>
                            <td>{{ $sh->shipment_no }}</td>
                            <td>{{ $sh->planLine->planStyle->style_name ?? '' }} / {{ $sh->planLine->po_number ?? '' }}</td>
                            <td>{{ $sh->buyer->name ?? '-' }}</td>
                            <td>{{ $sh->total_cartons }}</td>
                            <td>{{ $sh->total_qty }}</td>
                            <td><span class="badge bg-{{ ['draft' => 'secondary', 'dispatched' => 'success', 'delivered' => 'dark'][$sh->status] ?? 'secondary' }}">{{ ucfirst($sh->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('tracing.shipments.show', $sh) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No shipments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $shipments->links() }}</div>
    </div>
</div>
@endsection
