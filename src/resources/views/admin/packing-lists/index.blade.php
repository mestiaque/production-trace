@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Packing Lists') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Packing Lists</h5>
            @can('trc_packing_list.add')
                <a href="{{ route('tracing.packing-lists.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Packing List</a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr><th>#</th><th>PL No</th><th>Style/PO</th><th>Pack Type</th><th>Date</th><th>Cartons</th><th>Total Qty</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($packingLists as $pl)
                        <tr>
                            <td>{{ $loop->iteration + $packingLists->firstItem() - 1 }}</td>
                            <td>{{ $pl->pl_no }}</td>
                            <td>{{ $pl->planLine->planStyle->style_name ?? '' }} / {{ $pl->planLine->po_number ?? '' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $pl->pack_type)) }}</td>
                            <td>{{ $pl->pack_date?->format('d M Y') }}</td>
                            <td>{{ $pl->cartons_count }}</td>
                            <td>{{ $pl->total_qty }}</td>
                            <td><span class="badge p-1 text-white bg-{{ ['draft' => 'secondary', 'packing' => 'warning', 'completed' => 'success', 'shipped' => 'dark'][$pl->status] ?? 'secondary' }}">{{ ucfirst($pl->status) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('tracing.packing-lists.show', $pl) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No packing lists found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $packingLists->links() }}</div>
    </div>
</div>
@endsection
