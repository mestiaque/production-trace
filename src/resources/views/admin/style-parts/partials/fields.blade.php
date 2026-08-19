{{-- props: stylePart (optional, for edit), stylesOptions, partsOptions --}}
<div class="mb-3">
    <label class="form-label">Style <span class="text-danger">*</span></label>
    <select name="style_id" class="form-control trc-select2" required>
        <option value="">— Select —</option>
        @foreach($stylesOptions as $s)
            <option value="{{ $s->id }}" @selected(old('style_id', $stylePart->style_id ?? '') == $s->id)>{{ $s->style_no }} — {{ $s->name }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Part <span class="text-danger">*</span></label>
    <select name="part_id" class="form-control trc-select2" required>
        <option value="">— Select —</option>
        @foreach($partsOptions as $p)
            <option value="{{ $p->id }}" @selected(old('part_id', $stylePart->part_id ?? '') == $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">Qty / Garment <span class="text-danger">*</span></label>
    <input type="number" min="1" name="qty_per_garment" class="form-control" value="{{ old('qty_per_garment', $stylePart->qty_per_garment ?? 1) }}" required>
</div>
<div class="form-check form-switch mb-2">
    <input type="hidden" name="requires_embroidery" value="0">
    <input type="checkbox" name="requires_embroidery" value="1" class="form-check-input" id="spEmb{{ $stylePart->id ?? 'new' }}"
        @checked(old('requires_embroidery', $stylePart->requires_embroidery ?? false))>
    <label class="form-check-label" for="spEmb{{ $stylePart->id ?? 'new' }}">Requires Embroidery</label>
</div>
<div class="form-check form-switch mb-2">
    <input type="hidden" name="requires_print" value="0">
    <input type="checkbox" name="requires_print" value="1" class="form-check-input" id="spPrint{{ $stylePart->id ?? 'new' }}"
        @checked(old('requires_print', $stylePart->requires_print ?? false))>
    <label class="form-check-label" for="spPrint{{ $stylePart->id ?? 'new' }}">Requires Print</label>
</div>
<div class="form-check form-switch">
    <input type="hidden" name="is_critical" value="0">
    <input type="checkbox" name="is_critical" value="1" class="form-check-input" id="spCritical{{ $stylePart->id ?? 'new' }}"
        @checked(old('is_critical', $stylePart->is_critical ?? false))>
    <label class="form-check-label" for="spCritical{{ $stylePart->id ?? 'new' }}">Critical Part</label>
</div>
