{{-- props: line (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $line->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $line->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Floor</label>
    <input type="text" name="floor" class="form-control" value="{{ old('floor', $line->floor ?? '') }}">
</div>
<div class="mb-3">
    <label class="form-label">Capacity / Hour</label>
    <input type="number" name="capacity_per_hour" class="form-control" value="{{ old('capacity_per_hour', $line->capacity_per_hour ?? '') }}">
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="lineActive{{ $line->id ?? 'new' }}"
        @checked(old('is_active', $line->is_active ?? true))>
    <label class="form-check-label" for="lineActive{{ $line->id ?? 'new' }}">Active</label>
</div>
