<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcSewingQcBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_sewing_qc.add');
    }

    public function rules(): array
    {
        return [
            'line_id' => ['required', 'integer', 'exists:trc_lines,id'],
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'size_id' => ['nullable', 'integer'],
            'inspection_date' => ['required', 'date'],
            'hour_slot' => ['required', 'integer', 'min:1', 'max:12'],
            'inspected_qty' => ['required', 'integer', 'min:1'],
            'pass_qty' => ['required', 'integer', 'min:0'],
            'rework_qty' => ['nullable', 'integer', 'min:0'],
            'reject_qty' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],

            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.qty' => ['required_with:defects', 'integer', 'min:1'],
        ];
    }
}
