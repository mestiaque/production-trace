<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcFabricInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_fabric_inspection.add');
    }

    public function rules(): array
    {
        return [
            'fabric_roll_id' => ['required', 'integer', 'exists:trc_fabric_rolls,id'],
            'inspection_date' => ['required', 'date'],
            'inspected_qty' => ['required', 'numeric', 'min:0.0001'],
            'shade_result' => ['nullable', 'string', 'in:pass,fail'],
            'width_result' => ['nullable', 'string', 'in:pass,fail'],
            'gsm_result' => ['nullable', 'string', 'in:pass,fail'],
            'shrinkage_result' => ['nullable', 'string', 'in:pass,fail'],
            'result' => ['required', 'string', 'in:pass,hold,reject'],
            'remarks' => ['nullable', 'string'],

            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.point_value' => ['required_with:defects', 'integer', 'in:1,2,3,4'],
            'defects.*.qty' => ['required_with:defects', 'integer', 'min:1'],
            'defects.*.position' => ['nullable', 'string', 'max:100'],
        ];
    }
}
