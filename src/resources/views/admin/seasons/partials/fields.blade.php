{{-- props: season (optional, for edit) --}}
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $season->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $season->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Year</label>
    <input type="number" name="year" class="form-control" value="{{ old('year', $season->year ?? date('Y')) }}">
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="seasonActive{{ $season->id ?? 'new' }}"
        @checked(old('is_active', $season->is_active ?? true))>
    <label class="form-check-label" for="seasonActive{{ $season->id ?? 'new' }}">Active</label>
</div>
