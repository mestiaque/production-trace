{{-- props: stage (optional, for edit) --}}
<div class="row">
<div class="col-md-6 mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $stage->code ?? '') }}" required>
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $stage->name ?? '') }}" required>
</div>
<div class="col-md-4 mb-3">
    <label class="form-label">Sequence <span class="text-danger">*</span></label>
    <input type="number" name="sequence" class="form-control" value="{{ old('sequence', $stage->sequence ?? 0) }}" required>
</div>
<div class="col-md-4 mb-3">
    <label class="form-label">Applies To <span class="text-danger">*</span></label>
    <select name="applies_to" class="form-control" required>
        @foreach(['bundle' => 'Bundle', 'garment' => 'Garment'] as $value => $label)
            <option value="{{ $value }}" @selected(old('applies_to', $stage->applies_to ?? 'garment') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-4 mb-3 d-flex align-items-end">
    <div class="form-check form-switch">
        <input type="hidden" name="is_optional" value="0">
        <input type="checkbox" name="is_optional" value="1" class="form-check-input" id="stageOptional{{ $stage->id ?? 'new' }}"
            @checked(old('is_optional', $stage->is_optional ?? false))>
        <label class="form-check-label" for="stageOptional{{ $stage->id ?? 'new' }}">Optional</label>
    </div>
</div>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="stageActive{{ $stage->id ?? 'new' }}"
        @checked(old('is_active', $stage->is_active ?? true))>
    <label class="form-check-label" for="stageActive{{ $stage->id ?? 'new' }}">Active</label>
</div>
