@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Washing & Garment Print Jobs') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Washing & Garment Print Jobs</h5>
            @can('trc_garment_process.add')
                <a href="{{ route('tracing.garment-process-jobs.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New Job</a>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="process_type" class="form-control" onchange="this.form.submit()">
                        <option value="">— All Types —</option>
                        <option value="wash" @selected(request('process_type') === 'wash')>Wash</option>
                        <option value="print" @selected(request('process_type') === 'print')>Garment Print</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control" onchange="this.form.submit()">
                        <option value="">— All Status —</option>
                        @foreach(['issued', 'partial_received', 'received', 'closed'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Job No</th><th>Type</th><th>Vendor</th><th>Style/PO/Color</th><th>Issue Date</th><th>Pieces</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr>
                                <td>{{ $loop->iteration + $jobs->firstItem() - 1 }}</td>
                                <td>{{ $job->job_no }}</td>
                                <td>{{ $job->process_type === 'print' ? 'Garment Print' : 'Wash' }}</td>
                                <td>{{ $job->is_inhouse ? 'In-house' : ($job->vendor->name ?? '-') }}</td>
                                <td>{{ $job->planLine->planStyle->style_name ?? '' }} / {{ $job->planLine->po_number ?? '' }} / {{ $job->planLine->color->name ?? '' }}</td>
                                <td>{{ optional($job->issue_date)->format('d M Y') }}</td>
                                <td>{{ $job->items_count }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['issued' => 'secondary', 'partial_received' => 'warning', 'received' => 'info', 'closed' => 'success'][$job->status] ?? 'secondary' }}">
                                        {{ ucfirst(str_replace('_', ' ', $job->status)) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('tracing.garment-process-jobs.show', $job) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted">No jobs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $jobs->links() }}
        </div>
    </div>
</div>
@endsection
