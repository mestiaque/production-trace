{{-- props: iIdx (int or '__IIDX__'), itemData (array, may be empty), planLinesOptions, fabricsOptions, locationsOptions --}}
<div class="card item-block mb-3" data-iidx="{{ $iIdx }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Fabric Item</strong>
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item><i class="fa-solid fa-xmark"></i> Remove Item</button>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Plan Line (Style/PO/Color) <span class="text-danger">*</span></label>
                <select name="items[{{ $iIdx }}][plan_line_id]" class="form-control trc-select2" required>
                    <option value="">— Select —</option>
                    @foreach($planLinesOptions as $pl)
                        <option value="{{ $pl->id }}" @selected(($itemData['plan_line_id'] ?? null) == $pl->id)>{{ $pl->planStyle->style_name ?? '' }} / {{ $pl->po_number }} / {{ $pl->color->name ?? '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Fabric <span class="text-danger">*</span></label>
                <select name="items[{{ $iIdx }}][fabric_id]" class="form-control trc-select2" required>
                    <option value="">— Select —</option>
                    @foreach($fabricsOptions as $f)
                        <option value="{{ $f->id }}" @selected(($itemData['fabric_id'] ?? null) == $f->id)>{{ $f->fabric_code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label">Lot</label>
                <input type="text" name="items[{{ $iIdx }}][lot]" class="form-control" value="{{ $itemData['lot'] ?? '' }}">
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label">Received Qty <span class="text-danger">*</span></label>
                <input type="number" step="0.0001" min="0" name="items[{{ $iIdx }}][received_qty]" class="form-control" value="{{ $itemData['received_qty'] ?? '' }}" required>
            </div>
            <div class="col-md-1 mb-3">
                <label class="form-label">UOM</label>
                <input type="text" name="items[{{ $iIdx }}][uom]" class="form-control" value="{{ $itemData['uom'] ?? 'yds' }}">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">Rolls</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-roll><i class="fa-solid fa-plus"></i> Add Roll</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th style="min-width:120px">Roll No</th>
                        <th style="min-width:110px">Shade</th>
                        <th style="min-width:110px">Batch/Lot</th>
                        <th style="min-width:100px">Qty</th>
                        <th style="min-width:90px">UOM</th>
                        <th style="min-width:100px">Width (in)</th>
                        <th style="min-width:90px">GSM</th>
                        <th style="min-width:150px">Location</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="rollsBody{{ $iIdx }}">
                    @foreach(($itemData['rolls'] ?? []) as $rIdx => $rollData)
                        @include('production-trace::admin.fabric-receipts.partials.roll-row', ['iIdx' => $iIdx, 'rIdx' => $rIdx, 'rollData' => $rollData, 'locationsOptions' => $locationsOptions])
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
