<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcGarmentProcessQcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_garment_process.qc');
    }

    public function rules(): array
    {
        return [
            'job_item_id' => ['required', 'integer', 'exists:trc_garment_process_job_items,id'],
            'result' => ['required', 'string', 'in:pass,hold,rewash,reject'],
            'shade_result' => ['nullable', 'string', 'in:pass,fail'],
            'hand_feel_result' => ['nullable', 'string', 'in:pass,fail'],
            'shrinkage_result' => ['nullable', 'string', 'in:pass,fail'],
            'measurement_result' => ['nullable', 'string', 'in:pass,fail'],
            'remarks' => ['nullable', 'string'],

            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.qty' => ['required_with:defects', 'integer', 'min:1'],
            'defects.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }
}
