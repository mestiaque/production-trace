{{-- props: capacityPlan (optional, for edit), linesOptions, planLinesOptions --}}
<div class="row g-2">
    <div class="col-md-6 mb-3">
        <label class="form-label">Line <span class="text-danger">*</span></label>
        <select name="line_id" class="form-control trc-select2" required>
            <option value="">— Select —</option>
            @foreach($linesOptions as $l)
                <option value="{{ $l->id }}" @selected(old('line_id', $capacityPlan->line_id ?? '') == $l->id)>{{ $l->code }} — {{ $l->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Plan Date <span class="text-danger">*</span></label>
        <input type="date" name="plan_date" class="form-control" value="{{ old('plan_date', isset($capacityPlan->plan_date) ? $capacityPlan->plan_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">Plan Line (PO/Style being run, optional)</label>
    <select name="plan_line_id" class="form-control trc-select2 trc-capacity-plan-line">
        <option value="">— Not linked to a specific PO —</option>
        @foreach($planLinesOptions as $pl)
            <option value="{{ $pl->id }}" data-smv="{{ $pl->planStyle?->style?->smv ?? '' }}" @selected(old('plan_line_id', $capacityPlan->plan_line_id ?? '') == $pl->id)>{{ $pl->po_number }}</option>
        @endforeach
    </select>
    <div class="form-text">Picking a PO whose style has an SMV set on it will fill in the SMV field below automatically.</div>
</div>
<div class="row g-2">
    <div class="col-md-4 mb-3">
        <label class="form-label">SMV <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0.01" name="smv" class="form-control trc-capacity-plan-smv" value="{{ old('smv', $capacityPlan->smv ?? '') }}" required>
        <div class="form-text">From the style's SMV (Merchandising → Styles) when a PO is picked above — enter manually if the style has none set yet.</div>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Efficiency % <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0.01" max="200" name="efficiency_percent" class="form-control" value="{{ old('efficiency_percent', $capacityPlan->efficiency_percent ?? 60) }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Working Minutes / Operator <span class="text-danger">*</span></label>
        <input type="number" min="1" name="working_minutes_per_operator" class="form-control" value="{{ old('working_minutes_per_operator', $capacityPlan->working_minutes_per_operator ?? 480) }}" required>
    </div>
</div>
<div class="row g-2">
    <div class="col-md-6 mb-3">
        <label class="form-label">Operators Available <span class="text-danger">*</span></label>
        <input type="number" min="0" name="operators_available" class="form-control" value="{{ old('operators_available', $capacityPlan->operators_available ?? 0) }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Target Pieces (optional)</label>
        <input type="number" min="0" name="target_pieces" class="form-control" value="{{ old('target_pieces', $capacityPlan->target_pieces ?? '') }}">
        <div class="form-text">Leave blank to just see what the current headcount can produce. Set this to compute a manpower shortage.</div>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">Remarks</label>
    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks', $capacityPlan->remarks ?? '') }}</textarea>
</div>
