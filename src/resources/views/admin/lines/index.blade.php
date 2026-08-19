@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Lines') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Lines</h5>
            @can('trc_line.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createLineModal">
                    <i class="fa-solid fa-plus"></i> Add Line
                </button>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-control trc-select2">
                        <option value="">All Status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.lines.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Code</th><th>Name</th><th>Floor</th><th>Capacity/Hr</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($lines as $line)
                            <tr>
                                <td>{{ $loop->iteration + $lines->firstItem() - 1 }}</td>
                                <td>{{ $line->code }}</td>
                                <td>{{ $line->name }}</td>
                                <td>{{ $line->floor }}</td>
                                <td>{{ $line->capacity_per_hour }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $line->is_active ? 'success' : 'secondary' }}">
                                        {{ $line->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_line.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editLineModal{{ $line->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_line.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteLineModal" data-action="{{ route('tracing.lines.destroy', $line) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_line.edit')
                                <div class="modal fade" id="editLineModal{{ $line->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.lines.update', $line) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Line</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.lines.partials.fields', ['line' => $line])
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Update</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endcan
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No lines found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $lines->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_line.add')
    <div class="modal fade" id="createLineModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.lines.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Line</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($line = null)
                        @include('production-trace::admin.lines.partials.fields')
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteLineModal', 'label' => 'line'])
@include('production-trace::admin.partials.select2-init')
@endsection
