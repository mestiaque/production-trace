{{-- props: product (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $product->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $product->name ?? '') }}" required>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="productActive{{ $product->id ?? 'new' }}"
        @checked(old('is_active', $product->is_active ?? true))>
    <label class="form-check-label" for="productActive{{ $product->id ?? 'new' }}">Active</label>
</div>
