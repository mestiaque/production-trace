<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcMachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('machine') ? 'trc_machine.edit' : 'trc_machine.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_machines', 'code')->ignore($this->route('machine'))],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'max:100'],
            'line_id' => ['nullable', 'integer', 'exists:trc_lines,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
