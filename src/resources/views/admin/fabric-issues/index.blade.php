@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric Issues') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Fabric Issues (to Cutting)</h5>
            @can('trc_fabric_issue.add')
                <a href="{{ route('tracing.fabric-issues.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Issue</a>
            @endcan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Issue No</th><th>Style/PO/Color</th><th>Date</th><th>Rolls</th><th>Issued By</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($issues as $issue)
                            <tr>
                                <td>{{ $loop->iteration + $issues->firstItem() - 1 }}</td>
                                <td>{{ $issue->issue_no }}</td>
                                <td>{{ $issue->planLine->planStyle->style_name ?? '' }} / {{ $issue->planLine->po_number ?? '' }}</td>
                                <td>{{ optional($issue->issue_date)->format('d M Y') }}</td>
                                <td>{{ $issue->items_count }}</td>
                                <td>{{ $issue->issuedBy->name ?? '-' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.fabric-issues.show', $issue) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No fabric issues found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $issues->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
