@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Style Workflow Routes') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Style Workflow Routes</h5>
            @can('trc_style_workflow.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createStyleWorkflowModal">
                    <i class="fa-solid fa-plus"></i> Add Route Step
                </button>
            @endcan
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                Defines, per style, which stages a bundle or garment must pass through and in what order.
                Rows marked <span class="badge p-1 px-2 text-white bg-secondary">Default</span> apply to any style
                that doesn't have a route of its own.
            </p>
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="style_id" class="form-control trc-select2">
                        <option value="">All Styles (incl. default)</option>
                        @foreach($stylesOptions as $s)
                            <option value="{{ $s->id }}" @selected(request('style_id') == $s->id)>{{ $s->style_no }} — {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.style_workflows.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Style</th><th>Sequence</th><th>Stage</th><th>Applies To</th><th>Required</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($styleWorkflows as $sw)
                            <tr>
                                <td>{{ $loop->iteration + $styleWorkflows->firstItem() - 1 }}</td>
                                <td>
                                    @if($sw->style_id)
                                        {{ $sw->style->style_no ?? '-' }} — {{ $sw->style->name ?? '-' }}
                                    @else
                                        <span class="badge p-1 px-2 text-white bg-secondary">Default</span>
                                    @endif
                                </td>
                                <td>{{ $sw->sequence }}</td>
                                <td>{{ $sw->workflowStage->name ?? '-' }} <span class="text-muted">({{ $sw->workflowStage->code ?? '-' }})</span></td>
                                <td><span class="badge p-1 px-2 text-white bg-{{ $sw->workflowStage->applies_to === 'garment' ? 'info' : 'dark' }}">{{ ucfirst($sw->workflowStage->applies_to ?? '-') }}</span></td>
                                <td>
                                    @if($sw->is_required)
                                        <span class="badge p-1 px-2 text-white bg-success">Required</span>
                                    @else
                                        <span class="badge p-1 px-2 text-dark bg-light border">Optional</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @can('trc_style_workflow.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editStyleWorkflowModal{{ $sw->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_style_workflow.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteStyleWorkflowModal" data-action="{{ route('tracing.style_workflows.destroy', $sw) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_style_workflow.edit')
                                <div class="modal fade" id="editStyleWorkflowModal{{ $sw->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.style_workflows.update', $sw) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Route Step</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.style-workflows.partials.fields', ['styleWorkflow' => $sw])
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
                            <tr><td colspan="7" class="text-center text-muted">No route steps configured — every style uses the built-in default order from Workflow Stages.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $styleWorkflows->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_style_workflow.add')
    <div class="modal fade" id="createStyleWorkflowModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.style_workflows.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Route Step</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($styleWorkflow = null)
                        @include('production-trace::admin.style-workflows.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteStyleWorkflowModal', 'label' => 'route step'])
@include('production-trace::admin.partials.select2-init')
@endsection
