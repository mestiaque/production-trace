@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Defect Types') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Defect Types</h5>
            @can('trc_defect_type.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createDefectTypeModal">
                    <i class="fa-solid fa-plus"></i> Add Defect Type
                </button>
            @endcan
        </div>
        <div class="card-body">
            @php($stages = ['fabric' => 'Fabric', 'cutting' => 'Cutting', 'embroidery' => 'Embroidery', 'print' => 'Print', 'sewing' => 'Sewing', 'wash' => 'Wash', 'finishing' => 'Finishing', 'final' => 'Final'])
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search" value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="stage" class="form-control trc-select2">
                        <option value="">All Stages</option>
                        @foreach($stages as $value => $label)
                            <option value="{{ $value }}" @selected(request('stage') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.defect-types.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Code</th><th>Name</th><th>Stage</th><th>Category</th><th>Severity</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($defectTypes as $defectType)
                            <tr>
                                <td>{{ $loop->iteration + $defectTypes->firstItem() - 1 }}</td>
                                <td>{{ $defectType->code }}</td>
                                <td>{{ $defectType->name }}</td>
                                <td>{{ ucfirst($defectType->stage) }}</td>
                                <td>{{ $defectType->category }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ ['critical' => 'danger', 'major' => 'warning', 'minor' => 'secondary'][$defectType->severity] ?? 'secondary' }}">
                                        {{ ucfirst($defectType->severity) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $defectType->is_active ? 'success' : 'secondary' }}">
                                        {{ $defectType->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_defect_type.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editDefectTypeModal{{ $defectType->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_defect_type.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteDefectTypeModal" data-action="{{ route('tracing.defect-types.destroy', $defectType) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_defect_type.edit')
                                <div class="modal fade" id="editDefectTypeModal{{ $defectType->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.defect-types.update', $defectType) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Defect Type</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.defect-types.partials.fields', ['defectType' => $defectType])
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
                            <tr><td colspan="8" class="text-center text-muted">No defect types found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $defectTypes->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_defect_type.add')
    <div class="modal fade" id="createDefectTypeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.defect-types.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Defect Type</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($defectType = null)
                        @include('production-trace::admin.defect-types.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteDefectTypeModal', 'label' => 'defect type'])
@include('production-trace::admin.partials.select2-init')
@endsection
