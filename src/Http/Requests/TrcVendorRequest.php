<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('vendor') ? 'trc_vendor.edit' : 'trc_vendor.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_vendors', 'code')->ignore($this->route('vendor'))],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'in:embroidery,print,wash,other'],
            'contact' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
