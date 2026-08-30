<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrcCapacityPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('capacity_plan') ? 'trc_capacity_plan.edit' : 'trc_capacity_plan.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'line_id' => [
                'required', 'integer', 'exists:trc_lines,id',
                Rule::unique('trc_capacity_plans', 'line_id')
                    ->where('plan_date', $this->input('plan_date'))
                    ->ignore($this->route('capacity_plan')),
            ],
            'plan_line_id' => ['nullable', 'integer', 'exists:trc_plan_lines,id'],
            'plan_date' => ['required', 'date'],
            'working_minutes_per_operator' => ['required', 'integer', 'min:1'],
            'operators_available' => ['required', 'integer', 'min:0'],
            'efficiency_percent' => ['required', 'numeric', 'min:0.01', 'max:200'],
            'smv' => ['required', 'numeric', 'min:0.01'],
            'target_pieces' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
        ];
    }
}
