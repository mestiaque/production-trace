{{-- props: operator (optional, for edit), linesOptions --}}
<div class="mb-3">
    <label class="form-label">Card No <span class="text-danger">*</span></label>
    <input type="text" name="card_no" class="form-control" value="{{ old('card_no', $operator->card_no ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $operator->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Line</label>
    <select name="line_id" class="form-control trc-select2">
        <option value="">— Select —</option>
        @foreach($linesOptions as $ln)
            <option value="{{ $ln->id }}" @selected(old('line_id', $operator->line_id ?? '') == $ln->id)>{{ $ln->name }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Designation</label>
    <input type="text" name="designation" class="form-control" value="{{ old('designation', $operator->designation ?? '') }}">
</div>
<div class="mb-3">
    <label class="form-label">Grade</label>
    <input type="text" name="grade" class="form-control" value="{{ old('grade', $operator->grade ?? '') }}">
</div>
<div class="mb-3">
    <label class="form-label">Joining Date</label>
    <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', optional($operator->joining_date ?? null)->format('Y-m-d')) }}">
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="operatorActive{{ $operator->id ?? 'new' }}"
        @checked(old('is_active', $operator->is_active ?? true))>
    <label class="form-check-label" for="operatorActive{{ $operator->id ?? 'new' }}">Active</label>
</div>
