<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcOperatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('operator') ? 'trc_operator.edit' : 'trc_operator.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'card_no' => ['required', 'string', 'max:50', Rule::unique('trc_operators', 'card_no')->ignore($this->route('operator'))],
            'name' => ['required', 'string', 'max:150'],
            'line_id' => ['nullable', 'integer', 'exists:trc_lines,id'],
            'designation' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:50'],
            'joining_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
