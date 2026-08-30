{{-- props: styleWorkflow (optional, for edit), stylesOptions, workflowStageOptions --}}
<div class="mb-3">
    <label class="form-label">Style</label>
    <select name="style_id" class="form-control trc-select2">
        <option value="">— Default route (applies to any style with no override) —</option>
        @foreach($stylesOptions as $s)
            <option value="{{ $s->id }}" @selected(old('style_id', $styleWorkflow->style_id ?? '') == $s->id)>{{ $s->style_no }} — {{ $s->name }}</option>
        @endforeach
    </select>
    <div class="form-text">Leave blank to edit the system default route instead of one style's override.</div>
</div>
<div class="mb-3">
    <label class="form-label">Workflow Stage <span class="text-danger">*</span></label>
    <select name="workflow_stage_id" class="form-control trc-select2" required>
        <option value="">— Select —</option>
        @foreach($workflowStageOptions as $ws)
            <option value="{{ $ws->id }}" @selected(old('workflow_stage_id', $styleWorkflow->workflow_stage_id ?? '') == $ws->id)>{{ $ws->name }} ({{ $ws->code }}) — {{ $ws->applies_to }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Sequence <span class="text-danger">*</span></label>
    <input type="number" min="0" name="sequence" class="form-control" value="{{ old('sequence', $styleWorkflow->sequence ?? 0) }}" required>
    <div class="form-text">Lower runs first. This is what determines the next-stage order for this route.</div>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_required" value="0">
    <input type="checkbox" name="is_required" value="1" class="form-check-input" id="swRequired{{ $styleWorkflow->id ?? 'new' }}"
        @checked(old('is_required', $styleWorkflow->is_required ?? true))>
    <label class="form-check-label" for="swRequired{{ $styleWorkflow->id ?? 'new' }}">Required (unticking allows this stage to be skipped)</label>
</div>
