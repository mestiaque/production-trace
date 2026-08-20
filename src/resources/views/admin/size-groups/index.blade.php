@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Size Groups') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Size Groups</h5>
            @can('trc_size_group.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createSizeGroupModal">
                    <i class="fa-solid fa-plus"></i> Add Size Group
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
                    <a href="{{ route('tracing.size_groups.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Name</th><th>Sizes</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($sizeGroups as $sizeGroup)
                            <tr>
                                <td>{{ $loop->iteration + $sizeGroups->firstItem() - 1 }}</td>
                                <td>{{ $sizeGroup->name }}</td>
                                <td>{{ $sizeGroup->items->pluck('size.name')->filter()->join(', ') ?: '-' }}</td>
                                <td>
                                    <span class="badge p-1 text-white bg-{{ $sizeGroup->is_active ? 'success' : 'secondary' }}">
                                        {{ $sizeGroup->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @can('trc_size_group.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editSizeGroupModal{{ $sizeGroup->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_size_group.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteSizeGroupModal" data-action="{{ route('tracing.size_groups.destroy', $sizeGroup) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_size_group.edit')
                                <div class="modal fade" id="editSizeGroupModal{{ $sizeGroup->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.size_groups.update', $sizeGroup) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Size Group</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.size-groups.partials.fields', ['sizeGroup' => $sizeGroup])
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
                            <tr><td colspan="5" class="text-center text-muted">No size groups found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $sizeGroups->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_size_group.add')
    <div class="modal fade" id="createSizeGroupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.size_groups.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Size Group</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($sizeGroup = null)
                        @include('production-trace::admin.size-groups.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteSizeGroupModal', 'label' => 'size group'])
@include('production-trace::admin.partials.select2-init')
@include('production-trace::admin.partials.line-items-script')
@endsection
