<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcDailyTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_reports.set_target');
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'stage' => ['required', 'string', 'in:cutting,embroidery,sewing,washing,printing,finishing,buyer_qc,packing'],
            'plan_line_id' => ['nullable', 'integer', 'exists:trc_plan_lines,id'],
            'line_id' => ['nullable', 'integer', 'exists:trc_lines,id'],
            'target_qty' => ['required', 'integer', 'min:0'],
        ];
    }
}
