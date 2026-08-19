{{-- props: planLinesOptions, fabricsOptions, locationsOptions
    Two-tier repeater: Fabric Item blocks -> Roll rows, same clone-a-<template>
    mechanics as Production Plan's Style->PO-row form, minus the dynamic
    size-column complexity (rolls have a fixed field set). --}}
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label">Challan No</label>
        <input type="text" name="challan_no" class="form-control" value="{{ old('challan_no') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Supplier</label>
        <input type="text" name="supplier" class="form-control" value="{{ old('supplier') }}">
    </div>
    <div class="col-md-2 mb-3">
        <label class="form-label">Receipt Date <span class="text-danger">*</span></label>
        <input type="date" name="receipt_date" class="form-control" value="{{ old('receipt_date', now()->toDateString()) }}" required>
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">Remarks</label>
        <input type="text" name="remarks" class="form-control" value="{{ old('remarks') }}">
    </div>
</div>

<hr>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Fabric Items</h6>
    <button type="button" id="addItemBtn" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-plus"></i> Add Item</button>
</div>
<div id="itemsContainer">
    @php $items = old('items', []); @endphp
    @foreach($items as $iIdx => $itemData)
        @include('production-trace::admin.fabric-receipts.partials.item-block', ['iIdx' => $iIdx, 'itemData' => $itemData, 'planLinesOptions' => $planLinesOptions, 'fabricsOptions' => $fabricsOptions, 'locationsOptions' => $locationsOptions])
    @endforeach
</div>

<template id="itemBlockTemplate">
    @include('production-trace::admin.fabric-receipts.partials.item-block', ['iIdx' => '__IIDX__', 'itemData' => [], 'planLinesOptions' => $planLinesOptions, 'fabricsOptions' => $fabricsOptions, 'locationsOptions' => $locationsOptions])
</template>
<template id="rollRowTemplate">
    @include('production-trace::admin.fabric-receipts.partials.roll-row', ['iIdx' => '__IIDX__', 'rIdx' => '__RIDX__', 'rollData' => [], 'locationsOptions' => $locationsOptions])
</template>

@push('js')
<script>
(function () {
    let itemIndexCounter = {{ count($items) }};
    const rollIndexCounters = {};

    function bindRemove(el, container, minCount) {
        el.querySelector('[data-remove]')?.addEventListener('click', function () {
            if (container.querySelectorAll(':scope > tr').length > minCount) {
                el.remove();
            }
        });
    }

    function addRoll(iIdx) {
        rollIndexCounters[iIdx] = rollIndexCounters[iIdx] ?? 1000000;
        const rIdx = rollIndexCounters[iIdx]++;
        const tpl = document.getElementById('rollRowTemplate');
        const html = tpl.innerHTML.replaceAll('__IIDX__', iIdx).replaceAll('__RIDX__', rIdx);
        const temp = document.createElement('table');
        temp.innerHTML = '<tbody>' + html + '</tbody>';
        const row = temp.querySelector('tr');
        const body = document.getElementById('rollsBody' + iIdx);
        body.appendChild(row);
        bindRemove(row, body, 1);
        trcSelect2Init(row);
    }

    function bindItemBlock(card, iIdx) {
        card.querySelector('[data-add-roll]')?.addEventListener('click', function () {
            addRoll(iIdx);
        });
        card.querySelector('[data-remove-item]')?.addEventListener('click', function () {
            if (document.querySelectorAll('#itemsContainer > .item-block').length > 1) {
                card.remove();
            } else {
                alert('At least one fabric item is required.');
            }
        });
        card.querySelectorAll('tbody tr').forEach(function (row) {
            bindRemove(row, row.closest('tbody'), 1);
        });
        trcSelect2Init(card);
    }

    document.querySelectorAll('#itemsContainer > .item-block').forEach(function (card) {
        bindItemBlock(card, card.getAttribute('data-iidx'));
    });

    document.getElementById('addItemBtn')?.addEventListener('click', function () {
        const template = document.getElementById('itemBlockTemplate');
        const iIdx = itemIndexCounter++;
        const html = template.innerHTML.replaceAll('__IIDX__', iIdx);
        const temp = document.createElement('div');
        temp.innerHTML = html;
        const card = temp.firstElementChild;
        document.getElementById('itemsContainer').appendChild(card);
        bindItemBlock(card, iIdx);
        addRoll(iIdx); // every new item starts with one blank roll row
    });

    // Nothing pre-rendered yet on create — seed one item block to start.
    if (document.querySelectorAll('#itemsContainer > .item-block').length === 0) {
        document.getElementById('addItemBtn')?.click();
    }
})();
</script>
@endpush
