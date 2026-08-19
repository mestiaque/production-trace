@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Operators') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Operators</h5>
            @can('trc_operator.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createOperatorModal">
                    <i class="fa-solid fa-plus"></i> Add Operator
                </button>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search name / card no" value="{{ request('search') }}">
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
                    <a href="{{ route('tracing.operators.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Card No</th><th>Name</th><th>Line</th><th>Designation</th><th>Grade</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($operators as $operator)
                            <tr>
                                <td>{{ $loop->iteration + $operators->firstItem() - 1 }}</td>
                                <td>{{ $operator->card_no }}</td>
                                <td>{{ $operator->name }}</td>
                                <td>{{ $operator->line->name ?? '-' }}</td>
                                <td>{{ $operator->designation }}</td>
                                <td>{{ $operator->grade }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $operator->is_active ? 'success' : 'secondary' }}">
                                        {{ $operator->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_operator.view')
                                        <a href="{{ route('tracing.operators.card', $operator) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print Card">
                                            <i class="fa-solid fa-id-card"></i>
                                        </a>
                                    @endcan
                                    @can('trc_operator.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editOperatorModal{{ $operator->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_operator.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteOperatorModal" data-action="{{ route('tracing.operators.destroy', $operator) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_operator.edit')
                                <div class="modal fade" id="editOperatorModal{{ $operator->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.operators.update', $operator) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Operator</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.operators.partials.fields', ['operator' => $operator])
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
                            <tr><td colspan="8" class="text-center text-muted">No operators found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $operators->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_operator.add')
    <div class="modal fade" id="createOperatorModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.operators.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Operator</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($operator = null)
                        @include('production-trace::admin.operators.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteOperatorModal', 'label' => 'operator'])
@include('production-trace::admin.partials.select2-init')
@endsection
