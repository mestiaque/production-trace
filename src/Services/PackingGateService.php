<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcGarmentUnit;

/**
 * work/prompt2.md §6 Module 13 — a piece must have passed Finishing (and
 * therefore Internal Final QC has had a chance to release it, per P11/P12)
 * before it can be scanned into a carton, and can belong to exactly one
 * open carton ever (mirrors GarmentStageGateService's pattern from P9-P11).
 */
class PackingGateService
{
    public function assertPackable(TrcGarmentUnit $garment): void
    {
        if ($garment->status === 'rejected') {
            throw new \RuntimeException("Piece {$garment->code} is rejected and cannot be packed.");
        }
        if ($garment->status === 'rework') {
            throw new \RuntimeException("Piece {$garment->code} is in rework and cannot be packed.");
        }

        // Checked before the stage check: once a piece is packed its
        // current_stage moves off "finishing_qc" (to "packed"), so
        // re-scanning it would otherwise report a misleading "not passed
        // Finishing yet" instead of the actual already-packed reason —
        // the same class of bug fixed in P8's SewingInputService and
        // P10's GarmentStageGateService.
        if ($garment->cartonUnit()->exists()) {
            throw new \RuntimeException("Piece {$garment->code} is already packed into a carton.");
        }

        if ($garment->current_stage !== 'finishing_qc') {
            throw new \RuntimeException("Piece {$garment->code} has not passed Finishing yet (current stage: {$garment->current_stage}) — it cannot be packed.");
        }
    }
}
