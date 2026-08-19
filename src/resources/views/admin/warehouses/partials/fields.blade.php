{{-- props: warehouse (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $warehouse->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $warehouse->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Type <span class="text-danger">*</span></label>
    <select name="type" class="form-control" required>
        @foreach(['fabric' => 'Fabric', 'wip' => 'WIP', 'fg' => 'Finished Goods'] as $value => $label)
            <option value="{{ $value }}" @selected(old('type', $warehouse->type ?? 'fg') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="warehouseActive{{ $warehouse->id ?? 'new' }}"
        @checked(old('is_active', $warehouse->is_active ?? true))>
    <label class="form-check-label" for="warehouseActive{{ $warehouse->id ?? 'new' }}">Active</label>
</div>
