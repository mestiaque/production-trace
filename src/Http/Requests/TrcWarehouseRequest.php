<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('warehouse') ? 'trc_warehouse.edit' : 'trc_warehouse.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_warehouses', 'code')->ignore($this->route('warehouse'))],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'in:fabric,wip,fg'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
