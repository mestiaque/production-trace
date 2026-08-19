@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Machines') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Machines</h5>
            @can('trc_machine.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createMachineModal">
                    <i class="fa-solid fa-plus"></i> Add Machine
                </button>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search" value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.machines.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Code</th><th>Name</th><th>Type</th><th>Line</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($machines as $machine)
                            <tr>
                                <td>{{ $loop->iteration + $machines->firstItem() - 1 }}</td>
                                <td>{{ $machine->code }}</td>
                                <td>{{ $machine->name }}</td>
                                <td>{{ $machine->type }}</td>
                                <td>{{ $machine->line->name ?? '-' }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $machine->is_active ? 'success' : 'secondary' }}">
                                        {{ $machine->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_machine.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editMachineModal{{ $machine->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_machine.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteMachineModal" data-action="{{ route('tracing.machines.destroy', $machine) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_machine.edit')
                                <div class="modal fade" id="editMachineModal{{ $machine->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.machines.update', $machine) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Machine</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.machines.partials.fields', ['machine' => $machine])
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
                            <tr><td colspan="7" class="text-center text-muted">No machines found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $machines->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_machine.add')
    <div class="modal fade" id="createMachineModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.machines.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Machine</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($machine = null)
                        @include('production-trace::admin.machines.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteMachineModal', 'label' => 'machine'])
@include('production-trace::admin.partials.select2-init')
@endsection
