<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcSeasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('season') ? 'trc_season.edit' : 'trc_season.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_seasons', 'code')->ignore($this->route('season'))],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
