<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcBuyerInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_buyer_inspection.add');
    }

    public function rules(): array
    {
        return [
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'buyer_id' => ['nullable', 'integer'],
            'inspector_name' => ['nullable', 'string', 'max:150'],
            'inspection_type' => ['required', 'string', 'in:inline,midline,final,fri'],
            'inspection_date' => ['required', 'date'],
            'offered_qty' => ['required', 'integer', 'min:1'],
            'inspected_qty' => ['required', 'integer', 'min:1'],
            'aql_level' => ['nullable', 'numeric'],
            'sample_size' => ['nullable', 'integer', 'min:1'],
            'critical_found' => ['nullable', 'integer', 'min:0'],
            'major_found' => ['nullable', 'integer', 'min:0'],
            'minor_found' => ['nullable', 'integer', 'min:0'],
            'result' => ['required', 'string', 'in:approved,hold,rejected'],
            'report_ref' => ['nullable', 'string', 'max:100'],
            'report_file' => ['nullable', 'file', 'max:10240'],
            'remarks' => ['nullable', 'string'],

            'defects' => ['nullable', 'array'],
            'defects.*.defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'defects.*.severity' => ['required_with:defects', 'string', 'in:critical,major,minor'],
            'defects.*.qty' => ['required_with:defects', 'integer', 'min:1'],
        ];
    }
}
