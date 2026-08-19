<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('line') ? 'trc_line.edit' : 'trc_line.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_lines', 'code')->ignore($this->route('line'))],
            'name' => ['required', 'string', 'max:150'],
            'floor' => ['nullable', 'string', 'max:100'],
            'capacity_per_hour' => ['nullable', 'integer', 'min:0'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
