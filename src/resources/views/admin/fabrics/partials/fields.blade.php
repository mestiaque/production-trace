{{-- props: fabric (optional, for edit) --}}
<div class="row">
<div class="col-md-6 mb-3">
    <label class="form-label">Fabric Code <span class="text-danger">*</span></label>
    <input type="text" name="fabric_code" class="form-control" value="{{ old('fabric_code', $fabric->fabric_code ?? '') }}" required>
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Description</label>
    <input type="text" name="description" class="form-control" value="{{ old('description', $fabric->description ?? '') }}">
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Composition</label>
    <input type="text" name="composition" class="form-control" value="{{ old('composition', $fabric->composition ?? '') }}">
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Construction</label>
    <input type="text" name="construction" class="form-control" value="{{ old('construction', $fabric->construction ?? '') }}">
</div>
<div class="col-md-4 mb-3">
    <label class="form-label">GSM</label>
    <input type="number" step="0.01" name="gsm" class="form-control" value="{{ old('gsm', $fabric->gsm ?? '') }}">
</div>
<div class="col-md-4 mb-3">
    <label class="form-label">Width</label>
    <input type="number" step="0.01" name="width" class="form-control" value="{{ old('width', $fabric->width ?? '') }}">
</div>
<div class="col-md-4 mb-3">
    <label class="form-label">UOM</label>
    <input type="text" name="uom" class="form-control" value="{{ old('uom', $fabric->uom ?? '') }}">
</div>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="fabricActive{{ $fabric->id ?? 'new' }}"
        @checked(old('is_active', $fabric->is_active ?? true))>
    <label class="form-check-label" for="fabricActive{{ $fabric->id ?? 'new' }}">Active</label>
</div>
