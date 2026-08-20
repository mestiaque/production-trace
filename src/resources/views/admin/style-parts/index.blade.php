@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Style Part Mapping') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Style ↔ Part Mapping</h5>
            @can('trc_style_part.add')
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createStylePartModal">
                    <i class="fa-solid fa-plus"></i> Add Mapping
                </button>
            @endcan
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4">
                    <select name="style_id" class="form-control trc-select2">
                        <option value="">All Styles</option>
                        @foreach($stylesOptions as $s)
                            <option value="{{ $s->id }}" @selected(request('style_id') == $s->id)>{{ $s->style_no }} — {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('tracing.style_parts.index') }}" class="btn btn-light w-100">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                        <tr><th>#</th><th>Style</th><th>Part</th><th>Qty/Garment</th><th>Embroidery</th><th>Print</th><th>Critical</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($styleParts as $styleyPart)
                            <tr>
                                <td>{{ $loop->iteration + $styleParts->firstItem() - 1 }}</td>
                                <td>{{ $styleyPart->style->style_no ?? '-' }} — {{ $styleyPart->style->name ?? '-' }}</td>
                                <td>{{ $styleyPart->part->name ?? '-' }}</td>
                                <td>{{ $styleyPart->qty_per_garment }}</td>
                                <td>{!! $styleyPart->requires_embroidery ? '<i class="fa-solid fa-check text-success"></i>' : '-' !!}</td>
                                <td>{!! $styleyPart->requires_print ? '<i class="fa-solid fa-check text-success"></i>' : '-' !!}</td>
                                <td>{!! $styleyPart->is_critical ? '<i class="fa-solid fa-check text-danger"></i>' : '-' !!}</td>
                                <td class="text-end">
                                    @can('trc_style_part.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editStylePartModal{{ $styleyPart->id }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('trc_style_part.delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteStylePartModal" data-action="{{ route('tracing.style_parts.destroy', $styleyPart) }}">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>

                            @can('trc_style_part.edit')
                                <div class="modal fade" id="editStylePartModal{{ $styleyPart->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('tracing.style_parts.update', $styleyPart) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Mapping</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('production-trace::admin.style-parts.partials.fields', ['stylePart' => $styleyPart])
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
                            <tr><td colspan="8" class="text-center text-muted">No mappings found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $styleParts->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('trc_style_part.add')
    <div class="modal fade" id="createStylePartModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('tracing.style_parts.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Mapping</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @php($stylePart = null)
                        @include('production-trace::admin.style-parts.partials.fields')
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

@include('production-trace::admin.partials.delete-confirm-modal', ['modalId' => 'deleteStylePartModal', 'label' => 'mapping'])
@include('production-trace::admin.partials.select2-init')
@endsection
