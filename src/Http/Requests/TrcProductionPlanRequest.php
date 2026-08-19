<?php

namespace ME\ProductionTrace\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrcProductionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = $this->route('plan') ? 'trc_production_plan.edit' : 'trc_production_plan.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'buyer_id' => ['required', 'integer', 'exists:mer_buyers,id'],
            'product_id' => ['required', 'integer', 'exists:trc_products,id'],
            'season_id' => ['nullable', 'integer', 'exists:trc_seasons,id'],
            'size_group_id' => ['required', 'integer', 'exists:trc_size_groups,id'],
            'up_date' => ['required', 'date'],
            'order_ref' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string'],

            'styles' => ['required', 'array', 'min:1'],
            'styles.*.style_id' => ['nullable', 'integer', 'exists:mer_styles,id'],
            'styles.*.style_name' => ['required', 'string', 'max:150'],
            'styles.*.style_no' => ['nullable', 'string', 'max:100'],
            'styles.*.styling_confirmed' => ['required', 'string', 'in:yes,no,partial'],
            'styles.*.styling_note' => ['nullable', 'string'],

            'styles.*.lines' => ['required', 'array', 'min:1'],
            'styles.*.lines.*.po_number' => ['required', 'string', 'max:100'],
            'styles.*.lines.*.color_id' => ['required', 'integer', 'exists:mer_colors,id'],
            'styles.*.lines.*.fabric_id' => ['nullable', 'integer', 'exists:trc_fabrics,id'],
            'styles.*.lines.*.fabric_code' => ['nullable', 'string', 'max:100'],
            'styles.*.lines.*.sample_rcv_status' => ['required', 'string', 'in:yes,no'],
            'styles.*.lines.*.trim_card_rcv_status' => ['required', 'string', 'in:yes,no'],
            'styles.*.lines.*.sample_send_date' => ['nullable', 'date'],
            'styles.*.lines.*.pp_meeting_date' => ['nullable', 'date'],
            'styles.*.lines.*.plan_cut_date' => ['nullable', 'date'],
            'styles.*.lines.*.plan_cut_close_date' => ['nullable', 'date'],
            'styles.*.lines.*.sewing_start_date' => ['nullable', 'date'],
            'styles.*.lines.*.sewing_close_date' => ['nullable', 'date'],
            'styles.*.lines.*.finishing_start_date' => ['nullable', 'date'],
            'styles.*.lines.*.finishing_close_date' => ['nullable', 'date'],
            'styles.*.lines.*.fri_date' => ['nullable', 'date'],
            'styles.*.lines.*.shipment_date' => ['nullable', 'date'],
            'styles.*.lines.*.remarks' => ['nullable', 'string'],

            // Keyed by size_id => qty, e.g. lines[0][sizes][3] = 100.
            'styles.*.lines.*.sizes' => ['required', 'array', 'min:1'],
            'styles.*.lines.*.sizes.*' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
