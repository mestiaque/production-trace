<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use ME\ProductionTrace\Models\TrcBuyerApproval;
use ME\ProductionTrace\Models\TrcBuyerInspection;

/**
 * work/prompt2.md §6 Module 12 — Buyer Final Approval/Release. One
 * approval per inspection (unique buyer_inspection_id); released_qty is
 * the figure BuyerApprovalGateService::assertPackable() sums for the
 * packing gate.
 */
class BuyerApprovalService
{
    /**
     * @param array $data ['approved_qty','hold_qty','rejected_qty','released_qty',
     *   'corrective_action','re_inspection_required']
     */
    public function approve(TrcBuyerInspection $inspection, array $data, User $user): TrcBuyerApproval
    {
        $approvedQty = (int) ($data['approved_qty'] ?? 0);
        $holdQty = (int) ($data['hold_qty'] ?? 0);
        $rejectedQty = (int) ($data['rejected_qty'] ?? 0);
        $releasedQty = (int) ($data['released_qty'] ?? 0);

        if ($approvedQty + $holdQty + $rejectedQty > $inspection->inspected_qty) {
            throw new \RuntimeException("Approved + hold + rejected ({$approvedQty}+{$holdQty}+{$rejectedQty}) exceeds inspected qty ({$inspection->inspected_qty}).");
        }
        if ($releasedQty > $approvedQty) {
            throw new \RuntimeException("Released qty ({$releasedQty}) cannot exceed approved qty ({$approvedQty}).");
        }

        $reInspectionRequired = (bool) ($data['re_inspection_required'] ?? false);
        $status = $reInspectionRequired ? 're_inspection' : ($releasedQty > 0 ? 'released' : 'pending');

        $approval = TrcBuyerApproval::updateOrCreate(
            ['buyer_inspection_id' => $inspection->id],
            [
                'approved_qty' => $approvedQty,
                'hold_qty' => $holdQty,
                'rejected_qty' => $rejectedQty,
                'released_qty' => $releasedQty,
                'released_by' => $releasedQty > 0 ? $user->id : null,
                'released_at' => $releasedQty > 0 ? now() : null,
                'corrective_action' => $data['corrective_action'] ?? null,
                're_inspection_required' => $reInspectionRequired,
                'status' => $status,
                'created_by' => $user->id,
            ]
        );

        return $approval;
    }
}
