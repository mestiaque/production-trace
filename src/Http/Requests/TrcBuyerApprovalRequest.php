<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcBuyerApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('trc_buyer_approval.add');
    }

    public function rules(): array
    {
        return [
            'approved_qty' => ['required', 'integer', 'min:0'],
            'hold_qty' => ['nullable', 'integer', 'min:0'],
            'rejected_qty' => ['nullable', 'integer', 'min:0'],
            'released_qty' => ['required', 'integer', 'min:0'],
            'corrective_action' => ['nullable', 'string'],
            're_inspection_required' => ['nullable', 'boolean'],
        ];
    }
}
