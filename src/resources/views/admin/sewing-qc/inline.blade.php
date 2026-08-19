@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Sewing QC — Inline Batch') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Sewing QC — Inline Batch (Traffic-Light) Entry</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.sewing-qc.inline.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Line <span class="text-danger">*</span></label>
                        <select name="line_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($linesOptions as $line)
                                <option value="{{ $line->id }}" @selected(old('line_id') == $line->id)>{{ $line->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                        <select name="plan_line_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($planLinesOptions as $pl)
                                <option value="{{ $pl->id }}" @selected(old('plan_line_id') == $pl->id)>
                                    {{ $pl->planStyle->style_name ?? '' }} / {{ $pl->po_number }} / {{ $pl->color->name ?? '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="inspection_date" class="form-control" value="{{ old('inspection_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Hour Slot (1-12) <span class="text-danger">*</span></label>
                        <input type="number" name="hour_slot" min="1" max="12" class="form-control" value="{{ old('hour_slot', (now()->hour % 12) + 1) }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Inspected Qty <span class="text-danger">*</span></label>
                        <input type="number" name="inspected_qty" min="1" class="form-control" value="{{ old('inspected_qty') }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Pass Qty <span class="text-danger">*</span></label>
                        <input type="number" name="pass_qty" min="0" class="form-control" value="{{ old('pass_qty', 0) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Rework Qty</label>
                        <input type="number" name="rework_qty" min="0" class="form-control" value="{{ old('rework_qty', 0) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Reject Qty</label>
                        <input type="number" name="reject_qty" min="0" class="form-control" value="{{ old('reject_qty', 0) }}">
                    </div>
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Defects Found</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-line-items-add="def"><i class="fa-solid fa-plus"></i> Add Defect</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead><tr><th style="min-width:220px">Defect Type</th><th style="width:120px">Qty</th><th style="width:40px"></th></tr></thead>
                        <tbody id="defRowsBody"></tbody>
                    </table>
                </div>
                <template id="defRowTemplate">
                    <tr>
                        <td>
                            <select name="defects[__INDEX__][defect_type_id]" class="form-control trc-select2">
                                <option value="">— Select —</option>
                                @foreach($defectTypesOptions as $dt)
                                    <option value="{{ $dt->id }}">{{ $dt->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" min="1" name="defects[__INDEX__][qty]" class="form-control" value="1"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" data-line-items-remove><i class="fa-solid fa-xmark"></i></button></td>
                    </tr>
                </template>

                <div class="mb-3 mt-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Inspection</button>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@include('production-trace::admin.partials.line-items-script')
@endsection
