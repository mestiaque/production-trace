{{-- props: defectType (optional, for edit) --}}
<div class="row">
<div class="col-md-6 mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $defectType->code ?? '') }}" required>
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $defectType->name ?? '') }}" required>
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Stage <span class="text-danger">*</span></label>
    <select name="stage" class="form-control" required>
        <option value="">— Select —</option>
        @foreach(['fabric' => 'Fabric', 'cutting' => 'Cutting', 'embroidery' => 'Embroidery', 'print' => 'Print', 'sewing' => 'Sewing', 'wash' => 'Wash', 'finishing' => 'Finishing', 'final' => 'Final'] as $value => $label)
            <option value="{{ $value }}" @selected(old('stage', $defectType->stage ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-6 mb-3">
    <label class="form-label">Severity <span class="text-danger">*</span></label>
    <select name="severity" class="form-control" required>
        @foreach(['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'] as $value => $label)
            <option value="{{ $value }}" @selected(old('severity', $defectType->severity ?? 'minor') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-12 mb-3">
    <label class="form-label">Category</label>
    <input type="text" name="category" class="form-control" value="{{ old('category', $defectType->category ?? '') }}">
</div>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="defectTypeActive{{ $defectType->id ?? 'new' }}"
        @checked(old('is_active', $defectType->is_active ?? true))>
    <label class="form-check-label" for="defectTypeActive{{ $defectType->id ?? 'new' }}">Active</label>
</div>
