@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Buyer Inspection') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                New Buyer Inspection
                @if($parent) <span class="badge bg-info">Re-inspection of {{ $parent->inspection_no }}</span> @endif
            </h5>
            <a href="{{ route('tracing.buyer-inspections.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.buyer-inspections.store') }}" enctype="multipart/form-data">
                @csrf
                @if($parent)
                    <input type="hidden" name="parent_inspection_id" value="{{ $parent->id }}">
                @endif
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                        <select name="plan_line_id" class="form-control trc-select2" required {{ $parent ? 'disabled' : '' }}>
                            <option value="">— Select —</option>
                            @foreach($planLinesOptions as $line)
                                <option value="{{ $line->id }}" @selected(old('plan_line_id', $parent->plan_line_id ?? null) == $line->id)>
                                    {{ $line->planStyle->style_name ?? '' }} / {{ $line->po_number }} / {{ $line->color->name ?? '' }}
                                </option>
                            @endforeach
                        </select>
                        @if($parent)
                            <input type="hidden" name="plan_line_id" value="{{ $parent->plan_line_id }}">
                        @endif
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Buyer</label>
                        <select name="buyer_id" class="form-control trc-select2">
                            <option value="">— Select —</option>
                            @foreach($buyersOptions as $buyer)
                                <option value="{{ $buyer->id }}" @selected(old('buyer_id', $parent->buyer_id ?? null) == $buyer->id)>{{ $buyer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Inspector Name</label>
                        <input type="text" name="inspector_name" class="form-control" value="{{ old('inspector_name') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="inspection_type" class="form-control" required>
                            <option value="inline">Inline</option>
                            <option value="midline">Midline</option>
                            <option value="final">Final</option>
                            <option value="fri">FRI</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="inspection_date" class="form-control" value="{{ old('inspection_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Offered Qty <span class="text-danger">*</span></label>
                        <input type="number" name="offered_qty" min="1" class="form-control" value="{{ old('offered_qty') }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Inspected Qty <span class="text-danger">*</span></label>
                        <input type="number" name="inspected_qty" min="1" class="form-control" value="{{ old('inspected_qty') }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">AQL Level</label>
                        <input type="number" step="0.1" name="aql_level" class="form-control" value="{{ old('aql_level', 2.5) }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Sample Size</label>
                        <input type="number" name="sample_size" class="form-control" value="{{ old('sample_size') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Result <span class="text-danger">*</span></label>
                        <select name="result" class="form-control" required>
                            <option value="approved">Approved</option>
                            <option value="hold">Hold</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Critical Found</label>
                        <input type="number" name="critical_found" min="0" class="form-control" value="{{ old('critical_found', 0) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Major Found</label>
                        <input type="number" name="major_found" min="0" class="form-control" value="{{ old('major_found', 0) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Minor Found</label>
                        <input type="number" name="minor_found" min="0" class="form-control" value="{{ old('minor_found', 0) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Report Reference</label>
                        <input type="text" name="report_ref" class="form-control" value="{{ old('report_ref') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Report File</label>
                    <input type="file" name="report_file" class="form-control">
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Defects Found</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-line-items-add="def"><i class="fa-solid fa-plus"></i> Add Defect</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead><tr><th style="min-width:200px">Defect Type</th><th style="width:130px">Severity</th><th style="width:100px">Qty</th><th style="width:40px"></th></tr></thead>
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
                        <td>
                            <select name="defects[__INDEX__][severity]" class="form-control">
                                <option value="critical">Critical</option>
                                <option value="major" selected>Major</option>
                                <option value="minor">Minor</option>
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
