{{-- props: vendor (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $vendor->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $vendor->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Type <span class="text-danger">*</span></label>
    <select name="type" class="form-control" required>
        @foreach(['embroidery' => 'Embroidery', 'print' => 'Print', 'wash' => 'Wash', 'other' => 'Other'] as $value => $label)
            <option value="{{ $value }}" @selected(old('type', $vendor->type ?? 'other') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Contact</label>
    <input type="text" name="contact" class="form-control" value="{{ old('contact', $vendor->contact ?? '') }}">
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="vendorActive{{ $vendor->id ?? 'new' }}"
        @checked(old('is_active', $vendor->is_active ?? true))>
    <label class="form-check-label" for="vendorActive{{ $vendor->id ?? 'new' }}">Active</label>
</div>
