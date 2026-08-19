@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('FG Receipts') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">FG Receipts</h5>
            @can('trc_fg_receipt.add')
                <form method="POST" action="{{ route('tracing.fg-receipts.create') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Receipt Session</button>
                </form>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead><tr><th>#</th><th>Receipt No</th><th>Date</th><th>Cartons</th><th>Received By</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($receipts as $r)
                        <tr>
                            <td>{{ $loop->iteration + $receipts->firstItem() - 1 }}</td>
                            <td>{{ $r->receipt_no }}</td>
                            <td>{{ $r->receive_date?->format('d M Y') }}</td>
                            <td>{{ $r->items_count }}</td>
                            <td>{{ $r->receivedBy->name ?? '-' }}</td>
                            <td class="text-end"><a href="{{ route('tracing.fg-receipts.show', $r) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No receipts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $receipts->links() }}</div>
    </div>
</div>
@endsection
