@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('New Internal Final QC Inspection') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Internal Final QC Inspection (AQL)</h5>
            <a href="{{ route('tracing.internal-final-qc.index') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tracing.internal-final-qc.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                        <select name="plan_line_id" class="form-control trc-select2" required>
                            <option value="">— Select —</option>
                            @foreach($planLinesOptions as $line)
                                <option value="{{ $line->id }}" @selected(old('plan_line_id') == $line->id)>
                                    {{ $line->planStyle->style_name ?? '' }} / {{ $line->po_number }} / {{ $line->color->name ?? '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="inspection_date" class="form-control" value="{{ old('inspection_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Offered Qty <span class="text-danger">*</span></label>
                        <input type="number" id="offeredQty" name="offered_qty" min="2" class="form-control" value="{{ old('offered_qty') }}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">AQL Level <span class="text-danger">*</span></label>
                        <select id="aqlLevel" name="aql_level" class="form-control" required>
                            <option value="2.5" @selected(old('aql_level', '2.5') == '2.5')>2.5</option>
                            <option value="4.0" @selected(old('aql_level') == '4.0')>4.0</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Sample Size / Ac / Re</label>
                        <input type="text" id="aqlPreview" class="form-control" readonly value="—">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Critical Found</label>
                        <input type="number" name="critical_found" min="0" class="form-control" value="{{ old('critical_found', 0) }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Major Found</label>
                        <input type="number" name="major_found" min="0" class="form-control" value="{{ old('major_found', 0) }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Minor Found</label>
                        <input type="number" name="minor_found" min="0" class="form-control" value="{{ old('minor_found', 0) }}">
                    </div>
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
@push('js')
<script>
(function () {
    const qtyInput = document.getElementById('offeredQty');
    const levelInput = document.getElementById('aqlLevel');
    const preview = document.getElementById('aqlPreview');

    function refresh() {
        const qty = parseInt(qtyInput.value || 0, 10);
        const level = levelInput.value;
        if (!qty || qty < 2) { preview.value = '—'; return; }
        fetch(`{{ route('tracing.internal-final-qc.aql-lookup') }}?offered_qty=${qty}&aql_level=${level}`)
            .then(r => r.json())
            .then(data => {
                preview.value = data.error ? data.error : `${data.sample_size} / Ac ${data.accept_qty} / Re ${data.reject_qty}`;
            })
            .catch(() => { preview.value = '—'; });
    }

    qtyInput.addEventListener('input', refresh);
    levelInput.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
@endsection
