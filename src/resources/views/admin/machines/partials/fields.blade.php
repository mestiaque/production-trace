{{-- props: machine (optional, for edit), linesOptions --}}
<div class="mb-3">
    <label class="form-label">Code <span class="text-danger">*</span></label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $machine->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $machine->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">Type</label>
    <input type="text" name="type" class="form-control" value="{{ old('type', $machine->type ?? '') }}">
</div>
<div class="mb-3">
    <label class="form-label">Line</label>
    <select name="line_id" class="form-control trc-select2">
        <option value="">— Select —</option>
        @foreach($linesOptions as $ln)
            <option value="{{ $ln->id }}" @selected(old('line_id', $machine->line_id ?? '') == $ln->id)>{{ $ln->name }}</option>
        @endforeach
    </select>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="machineActive{{ $machine->id ?? 'new' }}"
        @checked(old('is_active', $machine->is_active ?? true))>
    <label class="form-check-label" for="machineActive{{ $machine->id ?? 'new' }}">Active</label>
</div>
