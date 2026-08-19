@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Fabric QC — ' . $roll->roll_no) }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 trc-module">
    @include('production-trace::admin.partials.alerts')
    @include('production-trace::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">4-Point Fabric Inspection — {{ $roll->roll_no }} ({{ $roll->code }})</h5>
            <a href="{{ route('tracing.fabric-receipts.show', $roll->receiptItem->fabric_receipt_id) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3"><strong>Fabric:</strong> {{ $roll->receiptItem->fabric->fabric_code ?? '-' }}</div>
                <div class="col-md-3"><strong>Color:</strong> {{ $roll->planLine->color->name ?? '-' }}</div>
                <div class="col-md-3"><strong>Roll Qty:</strong> {{ $roll->qty }} {{ $roll->uom }}</div>
                <div class="col-md-3"><strong>Width:</strong> {{ $roll->width ?? '-' }} in</div>
            </div>

            <form method="POST" action="{{ route('tracing.fabric-inspections.store') }}">
                @csrf
                <input type="hidden" name="fabric_roll_id" value="{{ $roll->id }}">

                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Inspection Date <span class="text-danger">*</span></label>
                        <input type="date" name="inspection_date" class="form-control" value="{{ old('inspection_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Inspected Qty (yds) <span class="text-danger">*</span></label>
                        <input type="number" step="0.0001" min="0.0001" id="inspectedQty" name="inspected_qty" class="form-control" value="{{ old('inspected_qty', $roll->qty) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Points / 100 sq yd</label>
                        <input type="text" id="pointsDisplay" class="form-control" value="0.00" readonly>
                        <div class="form-text">Pass threshold: ≤ {{ $threshold }}</div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Result <span class="text-danger">*</span></label>
                        <select name="result" id="resultSelect" class="form-control" required>
                            <option value="pass">Pass</option>
                            <option value="hold">Hold</option>
                            <option value="reject">Reject</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    @foreach(['shade_result' => 'Shade', 'width_result' => 'Width', 'gsm_result' => 'GSM', 'shrinkage_result' => 'Shrinkage'] as $field => $label)
                        <div class="col-md-3 mb-3">
                            <label class="form-label">{{ $label }} Result</label>
                            <select name="{{ $field }}" class="form-control">
                                <option value="">— N/A —</option>
                                <option value="pass" @selected(old($field) === 'pass')>Pass</option>
                                <option value="fail" @selected(old($field) === 'fail')>Fail</option>
                            </select>
                        </div>
                    @endforeach
                </div>

                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks') }}</textarea>
                </div>

                <hr>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">Defects (4-Point System: ≤3"=1pt, ≤6"=2pt, ≤9"=3pt, &gt;9"=4pt)</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-line-items-add="def"><i class="fa-solid fa-plus"></i> Add Defect</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead><tr><th style="min-width:180px">Defect Type</th><th style="width:130px">Size Band</th><th style="width:100px">Qty</th><th style="min-width:120px">Position</th><th style="width:40px"></th></tr></thead>
                        <tbody id="defRowsBody">
                            @php $lines = old('defects', [[]]); @endphp
                            @foreach($lines as $index => $line)
                                <tr>
                                    <td>
                                        <select name="defects[{{ $index }}][defect_type_id]" class="form-control trc-select2">
                                            <option value="">— Select —</option>
                                            @foreach($defectTypesOptions as $dt)
                                                <option value="{{ $dt->id }}" @selected(($line['defect_type_id'] ?? null) == $dt->id)>{{ $dt->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="defects[{{ $index }}][point_value]" class="form-control" data-role="point-value">
                                            <option value="1" @selected(($line['point_value'] ?? '') == 1)>≤3" (1 pt)</option>
                                            <option value="2" @selected(($line['point_value'] ?? '') == 2)>≤6" (2 pt)</option>
                                            <option value="3" @selected(($line['point_value'] ?? '') == 3)>≤9" (3 pt)</option>
                                            <option value="4" @selected(($line['point_value'] ?? '') == 4)>&gt;9" (4 pt)</option>
                                        </select>
                                    </td>
                                    <td><input type="number" min="1" name="defects[{{ $index }}][qty]" class="form-control" value="{{ $line['qty'] ?? 1 }}" data-role="qty"></td>
                                    <td><input type="text" name="defects[{{ $index }}][position]" class="form-control" value="{{ $line['position'] ?? '' }}"></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger" data-line-items-remove><i class="fa-solid fa-xmark"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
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
                            <select name="defects[__INDEX__][point_value]" class="form-control" data-role="point-value">
                                <option value="1">≤3" (1 pt)</option>
                                <option value="2">≤6" (2 pt)</option>
                                <option value="3">≤9" (3 pt)</option>
                                <option value="4">&gt;9" (4 pt)</option>
                            </select>
                        </td>
                        <td><input type="number" min="1" name="defects[__INDEX__][qty]" class="form-control" value="1" data-role="qty"></td>
                        <td><input type="text" name="defects[__INDEX__][position]" class="form-control"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" data-line-items-remove><i class="fa-solid fa-xmark"></i></button></td>
                    </tr>
                </template>

                <button type="submit" class="btn btn-primary mt-3">Save Inspection</button>
                <a href="{{ route('tracing.fabric-receipts.show', $roll->receiptItem->fabric_receipt_id) }}" class="btn btn-light mt-3">Cancel</a>
            </form>
        </div>
    </div>
</div>

@include('production-trace::admin.partials.select2-init')
@include('production-trace::admin.partials.line-items-script')

@push('js')
<script>
(function () {
    const width = {{ (float) ($roll->width ?? 0) }};
    const threshold = {{ (float) $threshold }};

    function recompute() {
        const inspectedQty = parseFloat(document.getElementById('inspectedQty').value || 0);
        let totalPoints = 0;
        document.querySelectorAll('#defRowsBody tr').forEach(function (row) {
            const pv = parseInt(row.querySelector('[data-role="point-value"]')?.value || 0, 10);
            const qty = parseInt(row.querySelector('[data-role="qty"]')?.value || 0, 10);
            totalPoints += pv * qty;
        });
        const points = (inspectedQty > 0 && width > 0) ? ((totalPoints * 3600) / (inspectedQty * width)) : 0;
        document.getElementById('pointsDisplay').value = points.toFixed(2);

        const resultSelect = document.getElementById('resultSelect');
        if (!resultSelect.dataset.manuallySet) {
            resultSelect.value = points <= threshold ? 'pass' : 'hold';
        }
    }

    document.getElementById('resultSelect')?.addEventListener('change', function () {
        this.dataset.manuallySet = '1';
    });
    document.getElementById('inspectedQty')?.addEventListener('input', recompute);
    document.body.addEventListener('input', function (e) {
        if (e.target.matches('[data-role="qty"]') || e.target.matches('[data-role="point-value"]')) {
            recompute();
        }
    });
    document.body.addEventListener('click', function (e) {
        if (e.target.closest('[data-line-items-add], [data-line-items-remove]')) {
            setTimeout(recompute, 0);
        }
    });
    recompute();
})();
</script>
@endpush
@endsection
