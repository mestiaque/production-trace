<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcBundleQcInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_bundle_qc.add');
    }

    public function rules(): array
    {
        return [
            'bundle_id' => ['required', 'integer', 'exists:trc_bundles,id'],
            'inspection_date' => ['required', 'date'],
            'pass_qty' => ['required', 'integer', 'min:0'],
            'reject_qty' => ['required', 'integer', 'min:0'],
            'rework_qty' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],

            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.qty' => ['required_with:defects', 'integer', 'min:1'],
            'defects.*.remarks' => ['nullable', 'string', 'max:255'],
        ];
    }
}
