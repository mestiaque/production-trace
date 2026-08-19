{{-- props: trim (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $trim->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $trim->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Type</label>
    <input type="text" name="type" class="form-control" value="{{ old('type', $trim->type ?? '') }}">
</div>
<div class="mb-3">
    <label class="form-label">UOM</label>
    <input type="text" name="uom" class="form-control" value="{{ old('uom', $trim->uom ?? '') }}">
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="trimActive{{ $trim->id ?? 'new' }}"
        @checked(old('is_active', $trim->is_active ?? true))>
    <label class="form-check-label" for="trimActive{{ $trim->id ?? 'new' }}">Active</label>
</div>
