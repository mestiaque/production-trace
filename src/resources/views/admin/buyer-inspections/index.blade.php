@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Buyer Inspections') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Buyer Final QC / Inspections</h5>
            @can('trc_buyer_inspection.add')
                <a href="{{ route('tracing.buyer-inspections.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Inspection</a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr><th>#</th><th>Inspection No</th><th>Style/PO</th><th>Type</th><th>Date</th><th>Offered/Inspected</th><th>Result</th><th>Released Qty</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($inspections as $insp)
                        <tr>
                            <td>{{ $loop->iteration + $inspections->firstItem() - 1 }}</td>
                            <td>{{ $insp->inspection_no }}</td>
                            <td>{{ $insp->planLine->planStyle->style_name ?? '' }} / {{ $insp->planLine->po_number ?? '' }}</td>
                            <td>{{ strtoupper($insp->inspection_type) }}</td>
                            <td>{{ $insp->inspection_date?->format('d M Y') }}</td>
                            <td>{{ $insp->offered_qty }} / {{ $insp->inspected_qty }}</td>
                            <td><span class="badge bg-{{ ['approved' => 'success', 'hold' => 'warning', 'rejected' => 'danger'][$insp->result] ?? 'secondary' }}">{{ ucfirst($insp->result) }}</span></td>
                            <td>{{ $insp->approval->released_qty ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('tracing.buyer-inspections.show', $insp) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted">No inspections found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $inspections->links() }}</div>
    </div>
</div>
@endsection
