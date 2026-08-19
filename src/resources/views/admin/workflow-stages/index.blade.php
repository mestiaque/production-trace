@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Workflow Stages') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Workflow Stages</h5>
            @can('trc_workflow_stage.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createWorkflowStageModal">
                    <i class="fa-solid fa-plus"></i> Add Stage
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
                    <a href="{{ route('tracing.workflow-stages.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Seq</th><th>Code</th><th>Name</th><th>Applies To</th><th>Optional</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($workflowStages as $stage)
                            <tr>
                                <td>{{ $loop->iteration + $workflowStages->firstItem() - 1 }}</td>
                                <td>{{ $stage->sequence }}</td>
                                <td>{{ $stage->code }}</td>
                                <td>{{ $stage->name }}</td>
                                <td>{{ ucfirst($stage->applies_to) }}</td>
                                <td>{{ $stage->is_optional ? 'Yes' : 'No' }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $stage->is_active ? 'success' : 'secondary' }}">
                                        {{ $stage->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_workflow_stage.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editWorkflowStageModal{{ $stage->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_workflow_stage.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteWorkflowStageModal" data-action="{{ route('tracing.workflow-stages.destroy', $stage) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_workflow_stage.edit')
                                <div class="modal fade" id="editWorkflowStageModal{{ $stage->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.workflow-stages.update', $stage) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Workflow Stage</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.workflow-stages.partials.fields', ['stage' => $stage])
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
                            <tr><td colspan="8" class="text-center text-muted">No workflow stages found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $workflowStages->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_workflow_stage.add')
    <div class="modal fade" id="createWorkflowStageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.workflow-stages.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Workflow Stage</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($stage = null)
                        @include('production-trace::admin.workflow-stages.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteWorkflowStageModal', 'label' => 'workflow stage'])
@include('production-trace::admin.partials.select2-init')
@endsection
