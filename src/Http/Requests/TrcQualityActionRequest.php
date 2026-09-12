<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcQualityActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_reports.manage_quality_action');
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'process' => ['required', 'string', 'in:cutting,embroidery,sewing,washing,printing,finishing,buyer_qc,packing'],
            'line_id' => ['nullable', 'integer', 'exists:trc_lines,id'],
            'defect_type_id' => ['nullable', 'integer', 'exists:trc_defect_types,id'],
            'root_cause' => ['nullable', 'string', 'max:2000'],
            'corrective_action' => ['nullable', 'string', 'max:2000'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:open,in_progress,closed'],
        ];
    }
}
