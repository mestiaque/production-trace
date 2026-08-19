<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcSizeGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('size_group') ? 'trc_size_group.edit' : 'trc_size_group.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.size_id' => ['required_with:items', 'integer', 'exists:mer_sizes,id'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
