{{-- props: sIdx (int or '__SIDX__'), styleData (array, may be empty), stylesOptions, colorsOptions, fabricsOptions --}}
<div class="card style-block mb-3" data-sidx="{{ $sIdx }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Style Block</strong>
        <button type="button" class="btn btn-sm btn-outline-danger" data-remove-style><i class="fa-solid fa-xmark"></i> Remove Style</button>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-3">
                <label class="form-label">Existing Style (optional)</label>
                <select name="styles[{{ $sIdx }}][style_id]" class="form-control trc-select2">
                    <option value="">— New / None —</option>
                    @foreach($stylesOptions as $st)
                        <option value="{{ $st->id }}" @selected(($styleData['style_id'] ?? null) == $st->id)>{{ $st->style_no }} — {{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label">Style Name <span class="text-danger">*</span></label>
                <input type="text" name="styles[{{ $sIdx }}][style_name]" class="form-control" value="{{ $styleData['style_name'] ?? '' }}" required>
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label">Style No</label>
                <input type="text" name="styles[{{ $sIdx }}][style_no]" class="form-control" value="{{ $styleData['style_no'] ?? '' }}">
            </div>
            <div class="col-md-2 mb-3">
                <label class="form-label">Styling Confirmed</label>
                <select name="styles[{{ $sIdx }}][styling_confirmed]" class="form-control">
                    @foreach(['no' => 'No', 'yes' => 'Yes', 'partial' => 'Partial'] as $value => $label)
                        <option value="{{ $value }}" @selected(($styleData['styling_confirmed'] ?? 'no') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-3 d-flex align-items-end">
                <a href="{{ route('tracing.style-parts.index') }}?style_id={{ $styleData['style_id'] ?? '' }}" target="_blank" class="btn btn-outline-secondary btn-sm w-100"><i class="fa-solid fa-link"></i> Part Mapping</a>
            </div>
            <div class="col-12 mb-2">
                <label class="form-label">Styling Note</label>
                <input type="text" name="styles[{{ $sIdx }}][styling_note]" class="form-control" value="{{ $styleData['styling_note'] ?? '' }}" placeholder="e.g. Similar styling, collar cut & measurement same pattern use">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">PO / Color Rows</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-po-row><i class="fa-solid fa-plus"></i> Add PO Row</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th style="min-width:140px">PO Number</th>
                        <th style="min-width:150px">Color</th>
                        <th style="min-width:150px">Fabric</th>
                        <th style="min-width:110px">Fabric Code</th>
                        <th style="min-width:90px">Sample RCV</th>
                        <th style="min-width:90px">Trim Card RCV</th>
                        <th class="size-header-placeholder"></th>
                        <th style="min-width:80px">Total Qty</th>
                        <th style="min-width:130px">Sample Send</th>
                        <th style="min-width:130px">PP Meeting</th>
                        <th style="min-width:130px">Plan Cut (PCD)</th>
                        <th style="min-width:130px">Plan Cut Close</th>
                        <th style="min-width:130px">Sewing Start</th>
                        <th style="min-width:130px">Sewing Close</th>
                        <th style="min-width:130px">Finishing Start</th>
                        <th style="min-width:130px">Finishing Close</th>
                        <th style="min-width:130px">FRI</th>
                        <th style="min-width:130px">Shipment</th>
                        <th style="min-width:150px">Remarks</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="poRowsBody{{ $sIdx }}">
                    @foreach(($styleData['lines'] ?? []) as $lIdx => $lineData)
                        @include('production-trace::admin.production-plans.partials.po-row', ['sIdx' => $sIdx, 'lIdx' => $lIdx, 'lineData' => $lineData, 'colorsOptions' => $colorsOptions, 'fabricsOptions' => $fabricsOptions])
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
