@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Receipts') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Fabric Receipts</h5>
            @can('trc_fabric_receipt.add')
                <a href="{{ route('tracing.fabric-receipts.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Receipt</a>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search receipt/challan no" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.fabric-receipts.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Receipt No</th><th>Challan No</th><th>Supplier</th><th>Date</th><th>Items</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($receipts as $receipt)
                            <tr>
                                <td>{{ $loop->iteration + $receipts->firstItem() - 1 }}</td>
                                <td>{{ $receipt->receipt_no }}</td>
                                <td>{{ $receipt->challan_no }}</td>
                                <td>{{ $receipt->supplier }}</td>
                                <td>{{ optional($receipt->receipt_date)->format('d M Y') }}</td>
                                <td>{{ $receipt->items_count }}</td>
                                <td class="text-end">
                                    @can('trc_fabric_receipt.view')
                                        <a href="{{ route('tracing.fabric-receipts.show', $receipt) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No fabric receipts found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $receipts->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
