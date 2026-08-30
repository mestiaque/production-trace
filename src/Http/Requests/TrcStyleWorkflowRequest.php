<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcStyleWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('style_workflow') ? 'trc_style_workflow.edit' : 'trc_style_workflow.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            // Empty/omitted style_id = the default route applied to every
            // style without its own override (see StageGateService).
            'style_id' => ['nullable', 'integer', 'exists:mer_styles,id'],
            'workflow_stage_id' => [
                'required', 'integer', 'exists:trc_workflow_stages,id',
                Rule::unique('trc_style_workflows', 'workflow_stage_id')
                    ->where('style_id', $this->input('style_id'))
                    ->ignore($this->route('style_workflow')),
            ],
            'sequence' => ['required', 'integer', 'min:0'],
            'is_required' => ['nullable', 'boolean'],
        ];
    }
}
