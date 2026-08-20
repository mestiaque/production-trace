@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Cutting') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Cutting</h5>
            <a href="{{ route('tracing.cuttings.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('tracing.cuttings.create') }}" class="row g-2 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                    <select name="plan_line_id" class="form-control trc-select2" onchange="this.form.submit()">
                        <option value="">— Select to load parts/sizes —</option>
                        @foreach($planLinesOptions as $pl)
                            <option value="{{ $pl->id }}" @selected($selectedPlanLineId == $pl->id)>{{ $pl->planStyle->style_name ?? '' }} / {{ $pl->po_number }} / {{ $pl->color->name ?? '' }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            @if($selectedPlanLineId && $planLine)
                @if($parts->isEmpty())
                    <div class="alert alert-warning">
                        This style has no parts mapped yet. Go to <a href="{{ route('tracing.style_parts.index', ['style_id' => $planLine->planStyle->style_id]) }}">Style ↔ Part Mapping</a> first.
                    </div>
                @else
                    <form method="POST" action="{{ route('tracing.cuttings.store') }}">
                        @csrf
                        <input type="hidden" name="plan_line_id" value="{{ $selectedPlanLineId }}">

                        <div class="row">
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Cut Date <span class="text-danger">*</span></label>
                                <input type="date" name="cut_date" class="form-control" value="{{ old('cut_date', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Table No</label>
                                <input type="text" name="table_no" class="form-control" value="{{ old('table_no') }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Lay No</label>
                                <input type="text" name="lay_no" class="form-control" value="{{ old('lay_no') }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Marker Length</label>
                                <input type="number" step="0.01" name="marker_length" class="form-control" value="{{ old('marker_length') }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Layers</label>
                                <input type="number" name="layer_qty" class="form-control" value="{{ old('layer_qty') }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Fabric Issue Ref</label>
                                <select name="fabric_issue_id" class="form-control trc-select2">
                                    <option value="">— None —</option>
                                    @foreach($fabricIssuesOptions as $fi)
                                        <option value="{{ $fi->id }}" @selected(old('fabric_issue_id') == $fi->id)>{{ $fi->issue_no }}</option>
                                    @endforeach
                                </select>
                                @if($fabricIssuesOptions->isEmpty())
                                    <div class="form-text text-danger">No fabric issue found for this plan line.</div>
                                @endif
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <input type="text" name="remarks" class="form-control" value="{{ old('remarks') }}">
                        </div>

                        <h6>Cut Quantity Grid <small class="text-muted">(required qty shown under each cell)</small></h6>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Part</th>
                                        @foreach($planLine->sizes as $planLineSize)
                                            <th class="text-center">{{ $planLineSize->size->name ?? '?' }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($parts as $stylePart)
                                        <tr>
                                            <td>{{ $stylePart->part->name ?? '-' }}</td>
                                            @foreach($planLine->sizes as $planLineSize)
                                                @php $key = $stylePart->part_id . '_' . $planLineSize->size_id; $required = $requiredQtyMatrix[$stylePart->part_id][$planLineSize->size_id] ?? 0; @endphp
                                                <td style="min-width:90px">
                                                    <input type="hidden" name="items[{{ $key }}][part_id]" value="{{ $stylePart->part_id }}">
                                                    <input type="hidden" name="items[{{ $key }}][size_id]" value="{{ $planLineSize->size_id }}">
                                                    <input type="number" min="0" name="items[{{ $key }}][cut_qty]" class="form-control form-control-sm text-center" value="{{ old('items.' . $key . '.cut_qty', $required) }}">
                                                    <div class="text-center text-muted" style="font-size:10px">req: {{ $required }}</div>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <button type="submit" class="btn btn-primary mt-3">Save Cutting</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@endsection
