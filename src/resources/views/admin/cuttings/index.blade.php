@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Cuttings') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Cuttings</h5>
            @can('trc_cutting.add')
                <a href="{{ route('tracing.cuttings.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Cutting</a>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search cut no" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.cuttings.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Cut No</th><th>Style/PO/Color</th><th>Cut Date</th><th>Bundles</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($cuttings as $cutting)
                            <tr>
                                <td>{{ $loop->iteration + $cuttings->firstItem() - 1 }}</td>
                                <td>{{ $cutting->cut_no }}</td>
                                <td>{{ $cutting->planLine->planStyle->style_name ?? '' }} / {{ $cutting->planLine->po_number ?? '' }} / {{ $cutting->planLine->color->name ?? '' }}</td>
                                <td>{{ optional($cutting->cut_date)->format('d M Y') }}</td>
                                <td>{{ $cutting->bundles_count }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['open' => 'secondary', 'completed' => 'success', 'closed' => 'dark'][$cutting->status] ?? 'secondary' }}">
                                        {{ ucfirst($cutting->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.cuttings.show', $cutting) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No cuttings found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $cuttings->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
