{{-- props: sizeGroup (optional, for edit), sizesOptions --}}
@php $idPrefix = $sizeGroup->id ?? 'new'; @endphp
<div class="mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $sizeGroup->name ?? '') }}" required>
</div>
<div class="form-check form-switch mb-3">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="sizeGroupActive{{ $idPrefix }}"
        @checked(old('is_active', $sizeGroup->is_active ?? true))>
    <label class="form-check-label" for="sizeGroupActive{{ $idPrefix }}">Active</label>
</div>

<hr>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Sizes</h6>
    <button type="button" class="btn btn-sm btn-outline-primary" data-line-items-add="sgi{{ $idPrefix }}"><i class="fa-solid fa-plus"></i> Add Size</button>
</div>
<div class="table-responsive">
    <table class="table table-bordered table-sm align-middle">
        <thead><tr><th style="min-width:180px">Size</th><th style="width:120px">Sort Order</th><th style="width:40px"></th></tr></thead>
        <tbody id="sgi{{ $idPrefix }}RowsBody">
            @php $lines = old('items', isset($sizeGroup) ? $sizeGroup->items->map(fn ($i) => $i->toArray())->all() : [[]]); @endphp
            @foreach($lines as $index => $line)
                <tr>
                    <td>
                        <select name="items[{{ $index }}][size_id]" class="form-control trc-select2">
                            <option value="">— Select —</option>
                            @foreach($sizesOptions as $size)
                                <option value="{{ $size->id }}" @selected(($line['size_id'] ?? null) == $size->id)>{{ $size->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" min="0" name="items[{{ $index }}][sort_order]" class="form-control" value="{{ $line['sort_order'] ?? $index }}"></td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger" data-line-items-remove><i class="fa-solid fa-xmark"></i></button></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<template id="sgi{{ $idPrefix }}RowTemplate">
    <tr>
        <td>
            <select name="items[__INDEX__][size_id]" class="form-control trc-select2">
                <option value="">— Select —</option>
                @foreach($sizesOptions as $size)
                    <option value="{{ $size->id }}">{{ $size->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="number" min="0" name="items[__INDEX__][sort_order]" class="form-control" value="0"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" data-line-items-remove><i class="fa-solid fa-xmark"></i></button></td>
    </tr>
</template>
