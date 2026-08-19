<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcStylePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('style_part') ? 'trc_style_part.edit' : 'trc_style_part.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'style_id' => ['required', 'integer', 'exists:mer_styles,id'],
            'part_id' => [
                'required', 'integer', 'exists:trc_parts,id',
                Rule::unique('trc_style_parts', 'part_id')->where('style_id', $this->input('style_id'))->ignore($this->route('style_part')),
            ],
            'qty_per_garment' => ['required', 'integer', 'min:1'],
            'requires_embroidery' => ['nullable', 'boolean'],
            'requires_print' => ['nullable', 'boolean'],
            'is_critical' => ['nullable', 'boolean'],
        ];
    }
}
