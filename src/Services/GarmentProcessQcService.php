<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcGarmentProcessJobItem;
use ME\ProductionTrace\Models\TrcGarmentProcessQc;
use ME\ProductionTrace\Models\TrcGarmentUnit;

/**
 * work/prompt2.md §6 Module 08 QC — shade, hand feel, shrinkage,
 * measurement, stain; result = pass / hold / rewash / reject.
 * - pass: piece advances (current_stage becomes "{process}_qc").
 * - hold: recorded only, no state change — a supervisor reviews later.
 * - rewash: the SAME job item is reopened (status reset to "issued") so
 *   it naturally flows back through receive → QC again, instead of
 *   spawning a new job/item.
 * - reject: piece is permanently rejected.
 */
class GarmentProcessQcService
{
    public function inspect(TrcGarmentProcessJobItem $item, array $data, User $inspector): TrcGarmentProcessQc
    {
        return DB::transaction(function () use ($item, $data, $inspector) {
            $item = TrcGarmentProcessJobItem::with('job')->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== 'received') {
                throw new \RuntimeException('Only a piece marked "received" can be QC\'d.');
            }

            $result = $data['result'];
            if (! in_array($result, ['pass', 'hold', 'rewash', 'reject'], true)) {
                throw new \RuntimeException("Unknown QC result \"{$result}\".");
            }

            $inspection = TrcGarmentProcessQc::create([
                'job_item_id' => $item->id,
                'garment_unit_id' => $item->garment_unit_id,
                'result' => $result,
                'shade_result' => $data['shade_result'] ?? null,
                'hand_feel_result' => $data['hand_feel_result'] ?? null,
                'shrinkage_result' => $data['shrinkage_result'] ?? null,
                'measurement_result' => $data['measurement_result'] ?? null,
                'inspector_id' => $inspector->id,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $inspector->id,
            ]);

            foreach ($data['defects'] ?? [] as $defect) {
                $inspection->defects()->create($defect);
            }

            $garment = TrcGarmentUnit::whereKey($item->garment_unit_id)->lockForUpdate()->first();

            match ($result) {
                'pass' => $garment->update(['current_stage' => $item->job->process_type === 'print' ? 'printing_qc' : 'washing_qc']),
                'reject' => $garment->update(['status' => 'rejected']),
                'rewash' => $item->update(['status' => 'issued']),
                default => null,
            };

            return $inspection;
        });
    }
}
