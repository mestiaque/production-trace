<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcFabricReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('receipt') ? 'trc_fabric_receipt.edit' : 'trc_fabric_receipt.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'challan_no' => ['nullable', 'string', 'max:100'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'receipt_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'items.*.fabric_id' => ['required', 'integer', 'exists:trc_fabrics,id'],
            'items.*.lot' => ['nullable', 'string', 'max:100'],
            'items.*.received_qty' => ['required', 'numeric', 'min:0'],
            'items.*.uom' => ['nullable', 'string', 'max:20'],
            'items.*.remarks' => ['nullable', 'string'],

            'items.*.rolls' => ['required', 'array', 'min:1'],
            'items.*.rolls.*.roll_no' => ['required', 'string', 'max:100'],
            'items.*.rolls.*.shade' => ['nullable', 'string', 'max:100'],
            'items.*.rolls.*.batch_lot' => ['nullable', 'string', 'max:100'],
            'items.*.rolls.*.qty' => ['required', 'numeric', 'min:0.0001'],
            'items.*.rolls.*.uom' => ['nullable', 'string', 'max:20'],
            'items.*.rolls.*.width' => ['nullable', 'numeric', 'min:0'],
            'items.*.rolls.*.gsm' => ['nullable', 'numeric', 'min:0'],
            'items.*.rolls.*.location_id' => ['nullable', 'integer', 'exists:trc_locations,id'],
        ];
    }
}
