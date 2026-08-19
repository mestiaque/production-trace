@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabrics') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Fabrics</h5>
            @can('trc_fabric.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createFabricModal">
                    <i class="fa-solid fa-plus"></i> Add Fabric
                </button>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search fabric code" value="{{ request('search') }}">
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
                    <a href="{{ route('tracing.fabrics.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Fabric Code</th><th>Description</th><th>Composition</th><th>GSM</th><th>Width</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($fabrics as $fabric)
                            <tr>
                                <td>{{ $loop->iteration + $fabrics->firstItem() - 1 }}</td>
                                <td>{{ $fabric->fabric_code }}</td>
                                <td>{{ $fabric->description }}</td>
                                <td>{{ $fabric->composition }}</td>
                                <td>{{ $fabric->gsm }}</td>
                                <td>{{ $fabric->width }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $fabric->is_active ? 'success' : 'secondary' }}">
                                        {{ $fabric->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_fabric.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editFabricModal{{ $fabric->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_fabric.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteFabricModal" data-action="{{ route('tracing.fabrics.destroy', $fabric) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_fabric.edit')
                                <div class="modal fade" id="editFabricModal{{ $fabric->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.fabrics.update', $fabric) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Fabric</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.fabrics.partials.fields', ['fabric' => $fabric])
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
                            <tr><td colspan="8" class="text-center text-muted">No fabrics found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $fabrics->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_fabric.add')
    <div class="modal fade" id="createFabricModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.fabrics.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Fabric</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($fabric = null)
                        @include('production-trace::admin.fabrics.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteFabricModal', 'label' => 'fabric'])
@include('production-trace::admin.partials.select2-init')
@endsection
