{{-- props: iIdx (int or '__IIDX__'), rIdx (int or '__RIDX__'), rollData (array, may be empty), locationsOptions --}}
<tr>
    <td style="min-width:120px"><input type="text" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][roll_no]" class="form-control" value="{{ $rollData['roll_no'] ?? '' }}" required></td>
    <td style="min-width:110px"><input type="text" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][shade]" class="form-control" value="{{ $rollData['shade'] ?? '' }}"></td>
    <td style="min-width:110px"><input type="text" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][batch_lot]" class="form-control" value="{{ $rollData['batch_lot'] ?? '' }}"></td>
    <td style="min-width:100px"><input type="number" step="0.0001" min="0.0001" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][qty]" class="form-control" value="{{ $rollData['qty'] ?? '' }}" required></td>
    <td style="min-width:90px"><input type="text" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][uom]" class="form-control" value="{{ $rollData['uom'] ?? 'yds' }}"></td>
    <td style="min-width:100px"><input type="number" step="0.01" min="0" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][width]" class="form-control" value="{{ $rollData['width'] ?? '' }}" placeholder="inches"></td>
    <td style="min-width:90px"><input type="number" step="0.01" min="0" name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][gsm]" class="form-control" value="{{ $rollData['gsm'] ?? '' }}"></td>
    <td style="min-width:150px">
        <select name="items[{{ $iIdx }}][rolls][{{ $rIdx }}][location_id]" class="form-control trc-select2">
            <option value="">— Select —</option>
            @foreach($locationsOptions as $loc)
                <option value="{{ $loc->id }}" @selected(($rollData['location_id'] ?? null) == $loc->id)>{{ $loc->warehouse->name ?? '' }} / {{ $loc->name }}</option>
            @endforeach
        </select>
    </td>
    <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove><i class="fa-solid fa-xmark"></i></button></td>
</tr>
