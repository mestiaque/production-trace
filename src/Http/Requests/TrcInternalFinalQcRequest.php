<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcInternalFinalQcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_internal_final_qc.add');
    }

    public function rules(): array
    {
        return [
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'inspection_date' => ['required', 'date'],
            'offered_qty' => ['required', 'integer', 'min:2'],
            'aql_level' => ['required', 'numeric', 'in:2.5,4.0'],
            'critical_found' => ['nullable', 'integer', 'min:0'],
            'major_found' => ['nullable', 'integer', 'min:0'],
            'minor_found' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],

            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.severity' => ['required_with:defects', 'string', 'in:critical,major,minor'],
            'defects.*.qty' => ['required_with:defects', 'integer', 'min:1'],
        ];
    }
}
