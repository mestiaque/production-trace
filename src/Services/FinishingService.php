<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcFinishingRecord;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcReworkLog;

/**
 * work/prompt2.md §6 Module 09 — Input scan → sub-step checklist → output
 * scan → defect/rework/reject capture. A failed metal detection is a
 * critical flag that blocks the piece completely until an authorised
 * user clears it — enforced as its own guard in scanOut(), independent
 * of the rest of the checklist.
 */
class FinishingService
{
    public function __construct(private readonly GarmentStageGateService $gate)
    {
    }

    public function scanIn(TrcGarmentUnit $garment, User $user): TrcFinishingRecord
    {
        return DB::transaction(function () use ($garment, $user) {
            $garment = TrcGarmentUnit::with('planLineSize.planLine')->whereKey($garment->id)->lockForUpdate()->firstOrFail();

            $this->gate->assertReadyForFinishing($garment);

            $record = TrcFinishingRecord::create([
                'garment_unit_id' => $garment->id,
                'plan_line_id' => $garment->planLineSize->planLine->id,
                'size_id' => $garment->planLineSize->size_id,
                'input_at' => now(),
                'result' => 'pending',
                'entered_by' => $user->id,
                'created_by' => $user->id,
            ]);

            $garment->update(['current_stage' => 'finishing']);

            return $record;
        });
    }

    /**
     * @param array $data ['thread_trimmed','measured','pressed','metal_detection_done',
     *   'metal_detect_result' => 'pass'|'fail'|null, 'poly_ready']
     */
    public function updateChecklist(TrcFinishingRecord $record, array $data, User $user): TrcFinishingRecord
    {
        if ($record->result !== 'pending') {
            throw new \RuntimeException("This finishing attempt for piece is already \"{$record->result}\" — it cannot be edited.");
        }

        $record->fill([
            'thread_trimmed' => (bool) ($data['thread_trimmed'] ?? $record->thread_trimmed),
            'measured' => (bool) ($data['measured'] ?? $record->measured),
            'pressed' => (bool) ($data['pressed'] ?? $record->pressed),
            'metal_detection_done' => (bool) ($data['metal_detection_done'] ?? $record->metal_detection_done),
            'metal_detect_result' => $data['metal_detect_result'] ?? $record->metal_detect_result,
            'poly_ready' => (bool) ($data['poly_ready'] ?? $record->poly_ready),
        ]);

        if ($record->metal_detection_done && $record->metal_detect_result === 'fail') {
            $record->is_metal_blocked = true;
        }

        $record->save();

        return $record;
    }

    public function clearMetalBlock(TrcFinishingRecord $record, User $user): TrcFinishingRecord
    {
        if (! $record->is_metal_blocked) {
            throw new \RuntimeException('This piece is not metal-blocked.');
        }

        $record->update([
            'is_metal_blocked' => false,
            'metal_cleared_by' => $user->id,
            'metal_cleared_at' => now(),
        ]);

        return $record;
    }

    /**
     * @param array $data ['result' => 'pass'|'rework'|'reject', 'defect_type_id', 'remarks']
     */
    public function scanOut(TrcFinishingRecord $record, array $data, User $user): TrcFinishingRecord
    {
        return DB::transaction(function () use ($record, $data, $user) {
            $record = TrcFinishingRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();

            if ($record->result !== 'pending') {
                throw new \RuntimeException('This finishing attempt has already been closed.');
            }
            if ($record->is_metal_blocked) {
                throw new \RuntimeException('Piece is metal-blocked — an authorised user must clear it before output scan.');
            }
            if (! $record->isChecklistComplete()) {
                throw new \RuntimeException('All finishing checklist steps must be completed before output scan.');
            }

            $result = $data['result'];
            if (! in_array($result, ['pass', 'rework', 'reject'], true)) {
                throw new \RuntimeException("Unknown finishing result \"{$result}\".");
            }

            $record->update([
                'output_at' => now(),
                'result' => $result,
                'remarks' => $data['remarks'] ?? $record->remarks,
            ]);

            $garment = TrcGarmentUnit::whereKey($record->garment_unit_id)->lockForUpdate()->first();

            if ($result === 'pass') {
                $garment->update(['current_stage' => 'finishing_qc']);
            } elseif ($result === 'reject') {
                $garment->update(['status' => 'rejected']);
            } else { // rework
                $garment->update(['status' => 'rework']);
                TrcReworkLog::create([
                    'garment_unit_id' => $garment->id,
                    'stage' => 'finishing',
                    'defect_type_id' => $data['defect_type_id'] ?? null,
                    'qty' => 1,
                    'sent_at' => now(),
                    'status' => 'pending',
                    'by_user' => $user->id,
                ]);
            }

            return $record;
        });
    }
}
