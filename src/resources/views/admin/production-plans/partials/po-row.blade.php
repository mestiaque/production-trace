{{-- props: sIdx (int or '__SIDX__'), lIdx (int or '__LIDX__'), lineData (array, may be empty), colorsOptions, fabricsOptions --}}
<tr>
    <td style="min-width:140px">
        <input type="text" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][po_number]" class="form-control" value="{{ $lineData['po_number'] ?? '' }}" required>
    </td>
    <td style="min-width:150px">
        <select name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][color_id]" class="form-control trc-select2" required>
            <option value="">— Select —</option>
            @foreach($colorsOptions as $c)
                <option value="{{ $c->id }}" @selected(($lineData['color_id'] ?? null) == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </td>
    <td style="min-width:150px">
        <select name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][fabric_id]" class="form-control trc-select2">
            <option value="">— Select —</option>
            @foreach($fabricsOptions as $f)
                <option value="{{ $f->id }}" @selected(($lineData['fabric_id'] ?? null) == $f->id)>{{ $f->fabric_code }}</option>
            @endforeach
        </select>
    </td>
    <td style="min-width:110px">
        <input type="text" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][fabric_code]" class="form-control" value="{{ $lineData['fabric_code'] ?? '' }}">
    </td>
    <td style="min-width:90px">
        <select name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][sample_rcv_status]" class="form-control">
            <option value="no" @selected(($lineData['sample_rcv_status'] ?? 'no') === 'no')>No</option>
            <option value="yes" @selected(($lineData['sample_rcv_status'] ?? '') === 'yes')>Yes</option>
        </select>
    </td>
    <td style="min-width:90px">
        <select name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][trim_card_rcv_status]" class="form-control">
            <option value="no" @selected(($lineData['trim_card_rcv_status'] ?? 'no') === 'no')>No</option>
            <option value="yes" @selected(($lineData['trim_card_rcv_status'] ?? '') === 'yes')>Yes</option>
        </select>
    </td>
    <td class="size-cells-placeholder" data-sidx="{{ $sIdx }}" data-lidx="{{ $lIdx }}" data-existing-sizes='@json($lineData['sizes'] ?? [])'></td>
    <td class="total-qty-cell text-center fw-bold" style="min-width:80px">0</td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][sample_send_date]" class="form-control form-control-sm" value="{{ $lineData['sample_send_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][pp_meeting_date]" class="form-control form-control-sm" value="{{ $lineData['pp_meeting_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][plan_cut_date]" class="form-control form-control-sm" value="{{ $lineData['plan_cut_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][plan_cut_close_date]" class="form-control form-control-sm" value="{{ $lineData['plan_cut_close_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][sewing_start_date]" class="form-control form-control-sm" value="{{ $lineData['sewing_start_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][sewing_close_date]" class="form-control form-control-sm" value="{{ $lineData['sewing_close_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][finishing_start_date]" class="form-control form-control-sm" value="{{ $lineData['finishing_start_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][finishing_close_date]" class="form-control form-control-sm" value="{{ $lineData['finishing_close_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][fri_date]" class="form-control form-control-sm" value="{{ $lineData['fri_date'] ?? '' }}"></td>
    <td style="min-width:130px"><input type="date" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][shipment_date]" class="form-control form-control-sm" value="{{ $lineData['shipment_date'] ?? '' }}"></td>
    <td style="min-width:150px"><input type="text" name="styles[{{ $sIdx }}][lines][{{ $lIdx }}][remarks]" class="form-control" value="{{ $lineData['remarks'] ?? '' }}"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove><i class="fa-solid fa-xmark"></i></button></td>
</tr>
