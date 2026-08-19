<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Exceptions\PackingNotAuthorizedException;
use ME\ProductionTrace\Models\TrcBuyerApproval;
use ME\ProductionTrace\Models\TrcPlanLine;

/**
 * work/prompt2.md §5.9 — "This is the packing gate. released_qty is the
 * only quantity packing may consume." Built in P12 alongside Buyer
 * Approval/Release even though Packing (P13) doesn't exist yet, the same
 * way every prior phase's forward gate (BundleStageGateService,
 * GarmentStageGateService) was introduced ahead of its consumer —
 * P13's PackingService only has to call assertPackable() before creating
 * a carton.
 */
class BuyerApprovalGateService
{
    /**
     * Sum of released_qty across every "released" buyer approval for this
     * plan line. A plan line can have multiple inspections (inline,
     * midline, final, fri, re-inspections) each with their own approval,
     * so packing capacity accumulates across all of them.
     */
    public function releasedQtyForPlanLine(TrcPlanLine $planLine): int
    {
        return (int) TrcBuyerApproval::query()
            ->whereHas('inspection', fn ($q) => $q->where('plan_line_id', $planLine->id))
            ->where('status', 'released')
            ->sum('released_qty');
    }

    public function assertPackable(TrcPlanLine $planLine, int $newQty, int $alreadyPackedQty = 0): void
    {
        $released = $this->releasedQtyForPlanLine($planLine);

        if ($released === 0) {
            throw new PackingNotAuthorizedException("Plan line {$planLine->po_number} has no buyer-approval release — packing is not authorized.");
        }

        if ($alreadyPackedQty + $newQty > $released) {
            $balance = max(0, $released - $alreadyPackedQty);
            throw new PackingNotAuthorizedException("Packing {$newQty} pcs would exceed the released balance for {$planLine->po_number} — released {$released}, already packed {$alreadyPackedQty}, balance {$balance}.");
        }
    }
}
