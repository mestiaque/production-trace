<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcDefectTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('defect_type') ? 'trc_defect_type.edit' : 'trc_defect_type.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_defect_types', 'code')->ignore($this->route('defect_type'))],
            'name' => ['required', 'string', 'max:150'],
            'stage' => ['required', 'string', 'in:fabric,cutting,embroidery,print,sewing,wash,finishing,final'],
            'category' => ['nullable', 'string', 'max:100'],
            'severity' => ['required', 'string', 'in:critical,major,minor'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
