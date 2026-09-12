<?php

namespace ME\ProductionTrace\Services;

/**
 * work/prompt2.md §6 Module 16 — every KPI formula lives here, verbatim
 * from the spec's own table, as one small tested method each. Every
 * "*Percent" method returns 0.0 when its denominator is 0 rather than
 * dividing by zero, and rounds to 2 decimal places.
 */
class KpiService
{
    public function achievementPercent(float $achieved, float $target): float
    {
        return $target > 0 ? round(($achieved / $target) * 100, 2) : 0.0;
    }

    public function dhuPercent(float $totalDefectsFound, float $totalPiecesInspected): float
    {
        return $totalPiecesInspected > 0 ? round(($totalDefectsFound / $totalPiecesInspected) * 100, 2) : 0.0;
    }

    /**
     * "Total Defects from all applicable QC checks ÷ Total Pieces
     * Inspected × 100" — same shape as dhuPercent(), kept as its own
     * named method since the spec lists it as a distinct row (the
     * defects/inspected figures a caller passes in are expected to be
     * summed across every applicable QC stage, not one stage's alone).
     */
    public function overallDhuPercent(float $totalDefectsAllStages, float $totalPiecesInspectedAllStages): float
    {
        return $this->dhuPercent($totalDefectsAllStages, $totalPiecesInspectedAllStages);
    }

    public function reworkPercent(float $reworkQty, float $inspectedOrProducedQty): float
    {
        return $inspectedOrProducedQty > 0 ? round(($reworkQty / $inspectedOrProducedQty) * 100, 2) : 0.0;
    }

    public function rejectPercent(float $rejectQty, float $inspectedOrProducedQty): float
    {
        return $inspectedOrProducedQty > 0 ? round(($rejectQty / $inspectedOrProducedQty) * 100, 2) : 0.0;
    }

    public function buyerApprovalPercent(float $buyerApprovedQty, float $buyerInspectedQty): float
    {
        return $buyerInspectedQty > 0 ? round(($buyerApprovedQty / $buyerInspectedQty) * 100, 2) : 0.0;
    }

    /**
     * Right First Time % — passed without rework or reject, over total
     * inspected.
     */
    public function rftPercent(float $passedFirstTimeQty, float $totalInspectedQty): float
    {
        return $totalInspectedQty > 0 ? round(($passedFirstTimeQty / $totalInspectedQty) * 100, 2) : 0.0;
    }

    public function overallProductionAchievementPercent(float $overallFinalGoodOutput, float $overallPlannedTarget): float
    {
        return $overallPlannedTarget > 0 ? round(($overallFinalGoodOutput / $overallPlannedTarget) * 100, 2) : 0.0;
    }
}
