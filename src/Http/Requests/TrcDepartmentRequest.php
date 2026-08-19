<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('department') ? 'trc_department.edit' : 'trc_department.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_departments', 'code')->ignore($this->route('department'))],
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
