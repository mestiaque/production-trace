<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcCuttingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_cutting.add');
    }

    public function rules(): array
    {
        return [
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'cut_date' => ['required', 'date'],
            'table_no' => ['nullable', 'string', 'max:50'],
            'lay_no' => ['nullable', 'string', 'max:50'],
            'marker_length' => ['nullable', 'numeric', 'min:0'],
            'layer_qty' => ['nullable', 'integer', 'min:0'],
            'fabric_issue_id' => ['nullable', 'integer', 'exists:trc_fabric_issues,id'],
            'remarks' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.part_id' => ['required', 'integer', 'exists:trc_parts,id'],
            'items.*.size_id' => ['required', 'integer', 'exists:mer_sizes,id'],
            'items.*.cut_qty' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
