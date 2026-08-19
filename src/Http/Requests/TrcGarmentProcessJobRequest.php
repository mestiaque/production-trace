<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcGarmentProcessJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_garment_process.add');
    }

    public function rules(): array
    {
        return [
            'process_type' => ['required', 'string', 'in:wash,print'],
            'is_inhouse' => ['nullable', 'boolean'],
            'vendor_id' => ['required_if:is_inhouse,0', 'nullable', 'integer', 'exists:trc_vendors,id'],
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'issue_date' => ['required', 'date'],
            'expected_return_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'remarks' => ['nullable', 'string'],
        ];
    }
}
