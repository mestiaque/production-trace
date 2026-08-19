{{-- props: location (optional, for edit), warehousesOptions --}}
<div class="mb-3">
    <label class="form-label">Warehouse <span class="text-danger">*</span></label>
    <select name="warehouse_id" class="form-control trc-select2" required>
        <option value="">— Select —</option>
        @foreach($warehousesOptions as $wh)
            <option value="{{ $wh->id }}" @selected(old('warehouse_id', $location->warehouse_id ?? '') == $wh->id)>{{ $wh->name }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $location->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $location->name ?? '') }}" required>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="locationActive{{ $location->id ?? 'new' }}"
        @checked(old('is_active', $location->is_active ?? true))>
    <label class="form-check-label" for="locationActive{{ $location->id ?? 'new' }}">Active</label>
</div>
