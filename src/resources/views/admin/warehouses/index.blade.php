@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Warehouses') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Warehouses</h5>
            @can('trc_warehouse.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createWarehouseModal">
                    <i class="fa-solid fa-plus"></i> Add Warehouse
                </button>
            @endcan
        </div>
        <div class="card-body">
            @php($types = ['fabric' => 'Fabric', 'wip' => 'WIP', 'fg' => 'Finished Goods'])
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search" value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="type" class="form-control trc-select2">
                        <option value="">All Types</option>
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.warehouses.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Code</th><th>Name</th><th>Type</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($warehouses as $warehouse)
                            <tr>
                                <td>{{ $loop->iteration + $warehouses->firstItem() - 1 }}</td>
                                <td>{{ $warehouse->code }}</td>
                                <td>{{ $warehouse->name }}</td>
                                <td>{{ $types[$warehouse->type] ?? $warehouse->type }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $warehouse->is_active ? 'success' : 'secondary' }}">
                                        {{ $warehouse->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_warehouse.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editWarehouseModal{{ $warehouse->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_warehouse.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteWarehouseModal" data-action="{{ route('tracing.warehouses.destroy', $warehouse) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_warehouse.edit')
                                <div class="modal fade" id="editWarehouseModal{{ $warehouse->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.warehouses.update', $warehouse) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Warehouse</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.warehouses.partials.fields', ['warehouse' => $warehouse])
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
                            <tr><td colspan="6" class="text-center text-muted">No warehouses found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $warehouses->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_warehouse.add')
    <div class="modal fade" id="createWarehouseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.warehouses.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Warehouse</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($warehouse = null)
                        @include('production-trace::admin.warehouses.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteWarehouseModal', 'label' => 'warehouse'])
@include('production-trace::admin.partials.select2-init')
@endsection
