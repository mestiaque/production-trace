<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcPackingListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_packing_list.add');
    }

    public function rules(): array
    {
        return [
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'pack_type' => ['required', 'string', 'in:solid_size,solid_color,ratio,assorted'],
            'pack_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string'],
        ];
    }
}
