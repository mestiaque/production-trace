<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcProductionPlan;

/**
 * Persists the styles[]/lines[]/sizes[] nested payload for a plan — shared
 * by the manual 3-level form (TrcProductionPlanController) and the
 * Merchandising PO import commit step (TrcProductionPlanImportController),
 * so both paths produce identical data.
 */
class PlanBuilderService
{
    public function saveStyles(TrcProductionPlan $plan, array $styles): void
    {
        foreach ($styles as $styleIndex => $styleData) {
            $style = $plan->styles()->create([
                'style_id' => $styleData['style_id'] ?? null,
                'style_name' => $styleData['style_name'],
                'style_no' => $styleData['style_no'] ?? null,
                'styling_confirmed' => $styleData['styling_confirmed'] ?? 'no',
                'styling_note' => $styleData['styling_note'] ?? null,
                'sort_order' => $styleIndex + 1,
            ]);

            foreach (array_values($styleData['lines']) as $slIndex => $lineData) {
                $totalQty = array_sum(array_map('intval', $lineData['sizes']));

                $line = $style->lines()->create([
                    'sl_no' => $slIndex + 1,
                    'po_number' => $lineData['po_number'],
                    'merch_order_id' => $lineData['merch_order_id'] ?? null,
                    'color_id' => $lineData['color_id'],
                    'fabric_id' => $lineData['fabric_id'] ?? null,
                    'fabric_code' => $lineData['fabric_code'] ?? null,
                    'sample_rcv_status' => $lineData['sample_rcv_status'] ?? 'no',
                    'trim_card_rcv_status' => $lineData['trim_card_rcv_status'] ?? 'no',
                    'total_order_qty' => $totalQty,
                    'sample_send_date' => $lineData['sample_send_date'] ?? null,
                    'pp_meeting_date' => $lineData['pp_meeting_date'] ?? null,
                    'plan_cut_date' => $lineData['plan_cut_date'] ?? null,
                    'plan_cut_close_date' => $lineData['plan_cut_close_date'] ?? null,
                    'sewing_start_date' => $lineData['sewing_start_date'] ?? null,
                    'sewing_close_date' => $lineData['sewing_close_date'] ?? null,
                    'finishing_start_date' => $lineData['finishing_start_date'] ?? null,
                    'finishing_close_date' => $lineData['finishing_close_date'] ?? null,
                    'fri_date' => $lineData['fri_date'] ?? null,
                    'shipment_date' => $lineData['shipment_date'] ?? null,
                    'remarks' => $lineData['remarks'] ?? null,
                    'status' => 'pending',
                ]);

                foreach ($lineData['sizes'] as $sizeId => $qty) {
                    if ((int) $qty <= 0) {
                        continue;
                    }
                    $line->sizes()->create(['size_id' => $sizeId, 'order_qty' => (int) $qty]);
                }
            }
        }
    }
}
