{{--
    props: plan (optional, for edit), buyersOptions, productsOptions, seasonsOptions,
    sizeGroupsOptions (each with ->items->size eager loaded), stylesOptions,
    colorsOptions, fabricsOptions

    Three-tier repeater: Style blocks (cards, template-cloned, __SIDX__ subst.)
    -> PO/Color rows (table, one shared page-level <template>, __SIDX__+__LIDX__
    subst.) -> size qty columns, which are never baked into either template —
    a placeholder <td>/<th> is cloned instead and JS fills in the actual size
    inputs from the currently-selected Size Group. This lets the same row/
    style templates work regardless of which group is active, and lets
    changing the group re-sync every already-added row in one pass.
--}}
@php
    $isEdit = isset($plan);
    $currentSizeItems = $isEdit
        ? $plan->sizeGroup->items->map(fn ($i) => ['id' => $i->size_id, 'name' => $i->size->name ?? '?'])->values()
        : collect();
@endphp

<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label">Buyer <span class="text-danger">*</span></label>
        <select name="buyer_id" class="form-control trc-select2" required>
            <option value="">— Select —</option>
            @foreach($buyersOptions as $b)
                <option value="{{ $b->id }}" @selected(old('buyer_id', $plan->buyer_id ?? '') == $b->id)>{{ $b->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Product <span class="text-danger">*</span></label>
        <select name="product_id" class="form-control trc-select2" required>
            <option value="">— Select —</option>
            @foreach($productsOptions as $p)
                <option value="{{ $p->id }}" @selected(old('product_id', $plan->product_id ?? '') == $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Season</label>
        <select name="season_id" class="form-control trc-select2">
            <option value="">— Select —</option>
            @foreach($seasonsOptions as $s)
                <option value="{{ $s->id }}" @selected(old('season_id', $plan->season_id ?? '') == $s->id)>{{ $s->name }} @if($s->year)({{ $s->year }})@endif</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Up Date <span class="text-danger">*</span></label>
        <input type="date" name="up_date" class="form-control" value="{{ old('up_date', optional($plan->up_date ?? null)->format('Y-m-d')) }}" required>
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Order Ref</label>
        <input type="text" name="order_ref" class="form-control" value="{{ old('order_ref', $plan->order_ref ?? '') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Size Group <span class="text-danger">*</span></label>
        <select name="size_group_id" id="sizeGroupSelect" class="form-control trc-select2" required @disabled($isEdit)>
            <option value="">— Select —</option>
            @foreach($sizeGroupsOptions as $sg)
                <option value="{{ $sg->id }}" @selected(old('size_group_id', $plan->size_group_id ?? '') == $sg->id)>{{ $sg->name }} ({{ $sg->items->pluck('size.name')->filter()->join(', ') }})</option>
            @endforeach
        </select>
        @if($isEdit)
            <input type="hidden" name="size_group_id" value="{{ $plan->size_group_id }}">
            <div class="form-text">Locked after the plan is created — existing size columns can't be changed.</div>
        @endif
    </div>
    <div class="col-md-8 mb-3">
        <label class="form-label">Remarks</label>
        <input type="text" name="remarks" class="form-control" value="{{ old('remarks', $plan->remarks ?? '') }}">
    </div>
</div>

<hr>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Styles</h6>
    <button type="button" id="addStyleBtn" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-plus"></i> Add Style</button>
</div>
<div id="stylesContainer">
    @php $styles = old('styles', $isEdit ? $plan->styles->map(fn ($st) => $st->toArray() + ['lines' => $st->lines->map(fn ($l) => $l->toArray() + ['sizes' => $l->sizes->pluck('order_qty', 'size_id')->all()])->all()])->all() : []); @endphp
    @foreach($styles as $sIdx => $styleData)
        @include('production-trace::admin.production-plans.partials.style-block', ['sIdx' => $sIdx, 'styleData' => $styleData, 'stylesOptions' => $stylesOptions, 'colorsOptions' => $colorsOptions, 'fabricsOptions' => $fabricsOptions])
    @endforeach
</div>

<template id="styleBlockTemplate">
    @include('production-trace::admin.production-plans.partials.style-block', ['sIdx' => '__SIDX__', 'styleData' => [], 'stylesOptions' => $stylesOptions, 'colorsOptions' => $colorsOptions, 'fabricsOptions' => $fabricsOptions])
</template>
<template id="poRowTemplate">
    @include('production-trace::admin.production-plans.partials.po-row', ['sIdx' => '__SIDX__', 'lIdx' => '__LIDX__', 'lineData' => [], 'colorsOptions' => $colorsOptions, 'fabricsOptions' => $fabricsOptions])
</template>

@push('js')
<script>
(function () {
    let styleIndexCounter = {{ count($styles) }};
    const rowIndexCounters = {}; // styleIdx -> next row index
    const sizeGroupItemsByGroup = @json($sizeGroupsOptions->mapWithKeys(fn ($sg) => [$sg->id => $sg->items->map(fn ($i) => ['id' => $i->size_id, 'name' => $i->size->name ?? '?'])->values()]));
    let currentSizeItems = @json($currentSizeItems);
    const isEdit = {{ $isEdit ? 'true' : 'false' }};

    function recomputeRowTotal(row) {
        let total = 0;
        row.querySelectorAll('[data-size-qty]').forEach(function (input) {
            total += parseInt(input.value || '0', 10) || 0;
        });
        const cell = row.querySelector('.total-qty-cell');
        if (cell) cell.textContent = total;
    }

    // Replaces a row's placeholder <td> (or a thead's placeholder <th>) with
    // one real cell per size in `items`. Existing quantities come from the
    // placeholder's data-existing-sizes JSON (rows only).
    function renderSizeCellsForRow(row, items) {
        const placeholder = row.querySelector('.size-cells-placeholder');
        if (!placeholder) return;
        const existing = JSON.parse(placeholder.getAttribute('data-existing-sizes') || '{}');
        const sIdx = placeholder.getAttribute('data-sidx');
        const lIdx = placeholder.getAttribute('data-lidx');

        const frag = document.createDocumentFragment();
        items.forEach(function (item) {
            const td = document.createElement('td');
            td.style.minWidth = '70px';
            const input = document.createElement('input');
            input.type = 'number';
            input.min = '0';
            input.className = 'form-control form-control-sm';
            input.setAttribute('data-size-qty', '1');
            input.name = 'styles[' + sIdx + '][lines][' + lIdx + '][sizes][' + item.id + ']';
            input.value = existing[item.id] ?? '';
            input.title = item.name;
            input.placeholder = item.name;
            input.addEventListener('input', function () { recomputeRowTotal(row); });
            td.appendChild(input);
            frag.appendChild(td);
        });
        placeholder.replaceWith(frag);
        recomputeRowTotal(row);
    }

    function renderSizeHeaderCells(table, items) {
        const placeholder = table.querySelector('.size-header-placeholder');
        if (!placeholder) return;
        const frag = document.createDocumentFragment();
        items.forEach(function (item) {
            const th = document.createElement('th');
            th.style.minWidth = '70px';
            th.textContent = item.name;
            frag.appendChild(th);
        });
        placeholder.replaceWith(frag);
    }

    function syncStyleBlockSizes(card, items) {
        renderSizeHeaderCells(card, items);
        card.querySelectorAll('tbody tr').forEach(function (row) {
            renderSizeCellsForRow(row, items);
        });
    }

    function bindRemove(el, container) {
        el.querySelector('[data-remove]')?.addEventListener('click', function () {
            if (container.querySelectorAll(':scope > tr').length > 1) {
                el.remove();
            }
        });
    }

    function addPoRow(sIdx) {
        rowIndexCounters[sIdx] = rowIndexCounters[sIdx] ?? 1000000;
        const lIdx = rowIndexCounters[sIdx]++;
        const tpl = document.getElementById('poRowTemplate');
        const html = tpl.innerHTML.replaceAll('__SIDX__', sIdx).replaceAll('__LIDX__', lIdx);
        const temp = document.createElement('table');
        temp.innerHTML = '<tbody>' + html + '</tbody>';
        const row = temp.querySelector('tr');
        const body = document.getElementById('poRowsBody' + sIdx);
        body.appendChild(row);
        renderSizeCellsForRow(row, currentSizeItems);
        bindRemove(row, body);
        trcSelect2Init(row);
    }

    function bindStyleBlock(card, sIdx) {
        card.querySelector('[data-add-po-row]')?.addEventListener('click', function () {
            addPoRow(sIdx);
        });
        card.querySelector('[data-remove-style]')?.addEventListener('click', function () {
            if (document.querySelectorAll('#stylesContainer > .style-block').length > 1) {
                card.remove();
            } else {
                alert('At least one style block is required.');
            }
        });
        card.querySelectorAll('tbody tr').forEach(function (row) {
            bindRemove(row, row.closest('tbody'));
        });
        syncStyleBlockSizes(card, currentSizeItems);
        trcSelect2Init(card);
    }

    const existingBlocks = document.querySelectorAll('#stylesContainer > .style-block');
    existingBlocks.forEach(function (card) {
        bindStyleBlock(card, card.getAttribute('data-sidx'));
    });

    const sizeGroupSelect = document.getElementById('sizeGroupSelect');

    // A disabled <select> is excluded from form submission, so locking it
    // means swapping in a hidden input carrying the same value — otherwise
    // size_group_id would silently vanish from the POST once locked.
    function lockSizeGroup() {
        if (!sizeGroupSelect || sizeGroupSelect.disabled) return;
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'size_group_id';
        hidden.value = sizeGroupSelect.value;
        sizeGroupSelect.removeAttribute('name');
        sizeGroupSelect.disabled = true;
        sizeGroupSelect.insertAdjacentElement('afterend', hidden);
    }

    // Once any style block exists (server-rendered on edit, or carried over
    // from a validation-failed create resubmit), its size columns are
    // already baked into real <input> names — the group can no longer be
    // changed without orphaning them, so lock it rather than silently no-op.
    if (existingBlocks.length > 0) {
        lockSizeGroup();
    }

    document.getElementById('addStyleBtn')?.addEventListener('click', function () {
        if (!currentSizeItems || currentSizeItems.length === 0) {
            alert('Please select a Size Group first.');
            return;
        }
        const template = document.getElementById('styleBlockTemplate');
        const sIdx = styleIndexCounter++;
        const html = template.innerHTML.replaceAll('__SIDX__', sIdx);
        const temp = document.createElement('div');
        temp.innerHTML = html;
        const card = temp.firstElementChild;
        document.getElementById('stylesContainer').appendChild(card);
        bindStyleBlock(card, sIdx);
        addPoRow(sIdx); // every new style starts with one blank PO row
        lockSizeGroup();
    });
})();
</script>
@endpush
