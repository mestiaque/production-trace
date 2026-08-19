<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcFabricIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_fabric_issue.add');
    }

    public function rules(): array
    {
        return [
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'issue_date' => ['required', 'date'],
            'received_by' => ['nullable', 'integer', 'exists:users,id'],
            'remarks' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.fabric_roll_id' => ['required', 'integer', 'exists:trc_fabric_rolls,id'],
            'items.*.issued_qty' => ['required', 'numeric', 'min:0.0001'],
        ];
    }
}
