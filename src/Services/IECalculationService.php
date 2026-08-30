<?php

namespace ME\ProductionTrace\Services;

/**
 * GARMENTS_ERP_MASTER_PROMPT.md §8 IE / INDUSTRIAL ENGINEERING —
 * "Capacity = Available Minutes × Efficiency ÷ SMV", expressed per-line by
 * treating Available Minutes as working-minutes-per-operator × headcount.
 * Every formula here is a pure function (no DB), so it's trivially unit
 * tested and reusable for both "what can this headcount produce" and
 * "how many operators does this target need" — the two directions
 * CapacityPlanningService needs for §9's manpower-shortage calculation.
 */
class IECalculationService
{
    /**
     * Pieces producible by a given headcount over a day.
     */
    public function capacityPieces(
        int $operatorsAvailable,
        int $workingMinutesPerOperator,
        float $efficiencyPercent,
        float $smv
    ): int {
        if ($smv <= 0) {
            return 0;
        }

        $availableMinutes = $operatorsAvailable * $workingMinutesPerOperator;

        return (int) floor(($availableMinutes * ($efficiencyPercent / 100)) / $smv);
    }

    /**
     * §9 "When required manpower is greater than available manpower" —
     * operators needed to hit a target output, the inverse of
     * capacityPieces(). Rounds up: partial-operator requirements still
     * need a whole extra person.
     */
    public function operatorsRequired(
        int $targetPieces,
        int $workingMinutesPerOperator,
        float $efficiencyPercent,
        float $smv
    ): int {
        if ($workingMinutesPerOperator <= 0 || $efficiencyPercent <= 0) {
            return 0;
        }

        $minutesNeeded = $targetPieces * $smv / ($efficiencyPercent / 100);

        return (int) ceil($minutesNeeded / $workingMinutesPerOperator);
    }

    /**
     * §9's shortage table: "Overlock required 5 / available 5" — zero
     * when available covers required, never negative.
     */
    public function shortage(int $required, int $available): int
    {
        return max(0, $required - $available);
    }

    /**
     * §8 "Line efficiency = (output × SMV) ÷ (operators × working minutes) × 100".
     */
    public function lineEfficiencyPercent(
        int $outputPieces,
        float $smv,
        int $operators,
        int $workingMinutes
    ): float {
        $denominator = $operators * $workingMinutes;

        return $denominator > 0 ? round(($outputPieces * $smv) / $denominator * 100, 2) : 0.0;
    }
}
