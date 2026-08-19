<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcGarmentUnit;

/**
 * work/prompt2.md §6 Module 07: "A piece marked rework cannot be scanned
 * at finishing until returned." Finishing (P11) doesn't exist yet, but
 * the gate is introduced here alongside the QC action that sets
 * status=rework, so P11 only has to call it — the same pattern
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

    /**
     * work/prompt2.md §6 Module 08 gate: "only sewing-QC-passed pieces can
     * be issued" to washing/garment print. A piece not yet sewing-QC'd, in
     * rework, or already rejected is refused; a piece already open in an
     * unclosed job for the same process type is refused too (mirrors
     * BundleStageGateService::assertIssuableToProcess's double-issue
     * guard from P7).
     */
    public function assertIssuableToGarmentProcess(TrcGarmentUnit $garment, string $processType): void
    {
        $this->assertNotInRework($garment);

        if ($garment->status === 'rejected') {
            throw new \RuntimeException("Piece {$garment->code} is rejected and cannot be issued to {$processType}.");
        }

        // Checked before the stage check: once a piece is issued its
        // current_stage moves off "sewing_qc" (to "washing"/"printing"),
        // so re-issuing it would otherwise report a misleading "not
        // passed Sewing QC yet" instead of the actual reason.
        $alreadyOpen = $garment->processJobItems()
            ->whereHas('job', fn ($q) => $q->where('process_type', $processType)->whereIn('status', ['issued', 'partial_received']))
            ->exists();

        if ($alreadyOpen) {
            throw new \RuntimeException("Piece {$garment->code} is already open in an unclosed {$processType} job.");
        }

        if ($garment->current_stage !== 'sewing_qc') {
            throw new \RuntimeException("Piece {$garment->code} has not passed Sewing QC yet (current stage: {$garment->current_stage}) — it cannot be issued to {$processType}.");
        }
    }
}
