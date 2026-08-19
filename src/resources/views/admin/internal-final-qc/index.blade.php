@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Internal Final QC (AQL)') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Internal Final QC (AQL)</h5>
            @can('trc_internal_final_qc.add')
                <a href="{{ route('tracing.internal-final-qc.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Inspection</a>
            @endcan
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr><th>#</th><th>Inspection No</th><th>Style/PO</th><th>Date</th><th>Offered</th><th>AQL</th><th>Sample</th><th>Crit/Maj/Min</th><th>Result</th><th>Released</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($inspections as $insp)
                        <tr>
                            <td>{{ $loop->iteration + $inspections->firstItem() - 1 }}</td>
                            <td>{{ $insp->inspection_no }}</td>
                            <td>{{ $insp->planLine->planStyle->style_name ?? '' }} / {{ $insp->planLine->po_number ?? '' }}</td>
                            <td>{{ $insp->inspection_date?->format('d M Y') }}</td>
                            <td>{{ $insp->offered_qty }}</td>
                            <td>{{ $insp->aql_level }}</td>
                            <td>{{ $insp->sample_size }}</td>
                            <td>{{ $insp->critical_found }}/{{ $insp->major_found }}/{{ $insp->minor_found }}</td>
                            <td><span class="badge bg-{{ $insp->result === 'pass' ? 'success' : 'danger' }}">{{ strtoupper($insp->result) }}</span></td>
                            <td>{{ $insp->released_qty }}</td>
                            <td class="text-end">
                                <a href="{{ route('tracing.internal-final-qc.show', $insp) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted">No inspections found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $inspections->links() }}</div>
    </div>
</div>
@endsection
