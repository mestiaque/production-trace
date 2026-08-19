<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcWorkflowStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('workflow_stage') ? 'trc_workflow_stage.edit' : 'trc_workflow_stage.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('trc_workflow_stages', 'code')->ignore($this->route('workflow_stage'))],
            'name' => ['required', 'string', 'max:150'],
            'sequence' => ['required', 'integer', 'min:0'],
            'is_optional' => ['nullable', 'boolean'],
            'applies_to' => ['required', 'string', 'in:bundle,garment'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
