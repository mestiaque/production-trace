<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcFabricRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('fabric') ? 'trc_fabric.edit' : 'trc_fabric.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'fabric_code' => ['required', 'string', 'max:50', Rule::unique('trc_fabrics', 'fabric_code')->ignore($this->route('fabric'))],
            'description' => ['nullable', 'string', 'max:255'],
            'composition' => ['nullable', 'string', 'max:150'],
            'gsm' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'construction' => ['nullable', 'string', 'max:150'],
            'uom' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
