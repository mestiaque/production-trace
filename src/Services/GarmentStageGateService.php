<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcGarmentUnit;

/**
 * work/prompt2.md §6 Module 07: "A piece marked rework cannot be scanned
 * at finishing until returned." Finishing (P10) doesn't exist yet, but
 * the gate is introduced here alongside the QC action that sets
 * status=rework, so P10 only has to call it — the same pattern
 * BundleStageGateService follows for stages built ahead of their
 * consumers.
 */
class GarmentStageGateService
{
    public function assertNotInRework(TrcGarmentUnit $garment): void
    {
        if ($garment->status === 'rework') {
            throw new \RuntimeException("Piece {$garment->code} is in REWORK and must be returned (re-scanned pass/pass_after_rework at Sewing QC) before it can proceed.");
        }
    }
}
