{{-- props: part (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $part->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $part->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Sort Order</label>
    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $part->sort_order ?? 0) }}">
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="partActive{{ $part->id ?? 'new' }}"
        @checked(old('is_active', $part->is_active ?? true))>
    <label class="form-check-label" for="partActive{{ $part->id ?? 'new' }}">Active</label>
</div>
