<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcFabricInspection;
use ME\ProductionTrace\Models\TrcFabricRoll;

/**
 * The 4-point fabric inspection system (work/prompt2.md §6 Module 02):
 * each defect is scored 1/2/3/4 points by its length band (≤3"/≤6"/≤9"/>9"),
 * summed, then normalized to points-per-100-sq-yd so rolls of any size are
 * comparable against one pass/fail threshold.
 */
class FabricInspectionService
{
    public function __construct(private readonly BarcodeService $barcodes)
    {
    }

    /**
     * points per 100 sq yd = (total defect points × 3600) ÷ (inspected yards × width in inches)
     */
    public function pointsPer100SqYd(int $defectPoints, float $inspectedYards, float $widthInches): float
    {
        if ($inspectedYards <= 0 || $widthInches <= 0) {
            return 0.0;
        }

        return round(($defectPoints * 3600) / ($inspectedYards * $widthInches), 2);
    }

    /**
     * @param array $data Validated inspection fields (roll_id, inspection_date,
     *   inspected_qty, shade_result, width_result, gsm_result, shrinkage_result,
     *   result, remarks) plus 'defects' => [['defect_type_id','point_value','qty','position'], ...]
     */
    public function inspect(TrcFabricRoll $roll, array $data, User $inspector): TrcFabricInspection
    {
        return DB::transaction(function () use ($roll, $data, $inspector) {
            $roll = TrcFabricRoll::whereKey($roll->id)->lockForUpdate()->firstOrFail();

            $defects = $data['defects'] ?? [];
            $defectPoints = array_sum(array_map(fn ($d) => (int) $d['point_value'] * (int) $d['qty'], $defects));
            $points = $this->pointsPer100SqYd($defectPoints, (float) $data['inspected_qty'], (float) ($roll->width ?? 0));

            $inspection = $roll->inspections()->create([
                'inspection_date' => $data['inspection_date'],
                'inspected_qty' => $data['inspected_qty'],
                'defect_points' => $defectPoints,
                'points_per_100sqyd' => $points,
                'shade_result' => $data['shade_result'] ?? null,
                'width_result' => $data['width_result'] ?? null,
                'gsm_result' => $data['gsm_result'] ?? null,
                'shrinkage_result' => $data['shrinkage_result'] ?? null,
                'result' => $data['result'],
                'inspector_id' => $inspector->id,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $inspector->id,
            ]);

            foreach ($defects as $defect) {
                $inspection->defects()->create($defect);
            }

            $roll->update(['qc_status' => $data['result']]);

            // A rejected roll's label is voided — it must stop resolving as
            // scannable in the universal scan engine (§6 Module 02).
            if ($data['result'] === 'reject') {
                $barcode = $this->barcodes->resolve($roll->code);
                $barcode?->update(['is_active' => false]);
            }

            return $inspection;
        });
    }
}
