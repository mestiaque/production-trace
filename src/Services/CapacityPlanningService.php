<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCapacityPlan;

/**
 * GARMENTS_ERP_MASTER_PROMPT.md §8/§9 — persists one line/day capacity
 * computation via IECalculationService, so a planner can see, per line
 * per date: how many pieces the current headcount can produce, and (when
 * a target is set) exactly how short-handed the line is.
 */
class CapacityPlanningService
{
    public function __construct(private IECalculationService $ie = new IECalculationService)
    {
    }

    public function save(array $data, ?TrcCapacityPlan $existing = null): TrcCapacityPlan
    {
        return DB::transaction(function () use ($data, $existing) {
            $operatorsAvailable = (int) ($data['operators_available'] ?? 0);
            $workingMinutes = (int) ($data['working_minutes_per_operator'] ?? 480);
            $efficiency = (float) ($data['efficiency_percent'] ?? 60);
            $smv = (float) $data['smv'];
            $targetPieces = $data['target_pieces'] ?? null;

            $capacityPieces = $this->ie->capacityPieces($operatorsAvailable, $workingMinutes, $efficiency, $smv);

            if ($targetPieces !== null && (int) $targetPieces > 0) {
                $operatorsRequired = $this->ie->operatorsRequired((int) $targetPieces, $workingMinutes, $efficiency, $smv);
            } else {
                // No explicit target: the current headcount defines its own
                // requirement, so there's nothing to be short of.
                $operatorsRequired = $operatorsAvailable;
            }

            $shortage = $this->ie->shortage($operatorsRequired, $operatorsAvailable);

            $attributes = array_merge($data, [
                'operators_available' => $operatorsAvailable,
                'working_minutes_per_operator' => $workingMinutes,
                'efficiency_percent' => $efficiency,
                'smv' => $smv,
                'target_pieces' => $targetPieces,
                'capacity_pieces' => $capacityPieces,
                'operators_required' => $operatorsRequired,
                'shortage_operators' => $shortage,
            ]);

            if ($existing) {
                $existing->update($attributes);

                return $existing->fresh();
            }

            return TrcCapacityPlan::create($attributes);
        });
    }
}
