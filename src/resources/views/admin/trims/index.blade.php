@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Trims') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Trims</h5>
            @can('trc_trim.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createTrimModal">
                    <i class="fa-solid fa-plus"></i> Add Trim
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
                    <a href="{{ route('tracing.trims.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Code</th><th>Name</th><th>Type</th><th>UOM</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($trims as $trim)
                            <tr>
                                <td>{{ $loop->iteration + $trims->firstItem() - 1 }}</td>
                                <td>{{ $trim->code }}</td>
                                <td>{{ $trim->name }}</td>
                                <td>{{ $trim->type }}</td>
                                <td>{{ $trim->uom }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $trim->is_active ? 'success' : 'secondary' }}">
                                        {{ $trim->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_trim.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editTrimModal{{ $trim->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_trim.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteTrimModal" data-action="{{ route('tracing.trims.destroy', $trim) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_trim.edit')
                                <div class="modal fade" id="editTrimModal{{ $trim->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.trims.update', $trim) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Trim</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.trims.partials.fields', ['trim' => $trim])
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
                            <tr><td colspan="7" class="text-center text-muted">No trims found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $trims->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_trim.add')
    <div class="modal fade" id="createTrimModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.trims.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Trim</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($trim = null)
                        @include('production-trace::admin.trims.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteTrimModal', 'label' => 'trim'])
@include('production-trace::admin.partials.select2-init')
@endsection
