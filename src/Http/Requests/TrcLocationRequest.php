<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('location') ? 'trc_location.edit' : 'trc_location.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', 'exists:trc_warehouses,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_locations', 'code')->ignore($this->route('location'))],
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
