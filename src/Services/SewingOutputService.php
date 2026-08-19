<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcSewingHourlyTarget;
use ME\ProductionTrace\Models\TrcSewingInput;
use ME\ProductionTrace\Models\TrcSewingOutput;
use ME\ProductionTrace\Models\TrcStageScan;

/**
 * work/prompt2.md §6 Module 06 Screen B — the operator scans the
 * pre-generated garment piece barcode to register it as sewn. Written as
 * stage='sewing', action='out' (the piece leaving sewing as a finished
 * unit) — distinct from the bundle-level 'in' event SewingInputService
 * writes when WIP enters the line.
 */
class SewingOutputService
{
    public function __construct(private readonly StageScanService $stageScans)
    {
    }

    public function scanOut(TrcGarmentUnit $garment, TrcLine $line, TrcOperator $operator, User $user): TrcGarmentUnit
    {
        return DB::transaction(function () use ($garment, $line, $operator, $user) {
            $garment = TrcGarmentUnit::with('planLineSize.planLine')->whereKey($garment->id)->lockForUpdate()->firstOrFail();

            $alreadyScanned = TrcStageScan::where('scannable_type', $garment->getMorphClass())
                ->where('scannable_id', $garment->id)
                ->where('stage', 'sewing')
                ->where('action', 'out')
                ->exists();

            if ($alreadyScanned) {
                throw new \RuntimeException("Piece {$garment->code} has already been scanned at sewing.");
            }

            $planLineSize = $garment->planLineSize;
            $planLineId = $planLineSize->planLine->id;

            $runningOnLine = TrcSewingInput::where('line_id', $line->id)->where('plan_line_id', $planLineId)->exists();
            if (! $runningOnLine) {
                throw new \RuntimeException("Piece {$garment->code}'s plan line is not currently running on line {$line->name}.");
            }

            if ($planLineSize->sewn_qty >= $planLineSize->order_qty) {
                throw new \RuntimeException("Size {$planLineSize->size?->name} on this plan line has no remaining balance to sew.");
            }

            $garment->update([
                'line_id' => $line->id,
                'operator_id' => $operator->id,
                'current_stage' => 'sewing',
                'sewn_at' => now(),
            ]);

            $planLineSize->increment('sewn_qty');

            $this->stageScans->log($garment, [
                'barcode_code' => $garment->code,
                'stage' => 'sewing',
                'action' => 'out',
                'line_id' => $line->id,
                'operator_id' => $operator->id,
                'plan_line_id' => $planLineId,
                'size_id' => $planLineSize->size_id,
                'qty' => 1,
                'scanned_by' => $user->id,
            ]);

            $hourSlot = (($now = now())->hour % 12) + 1;

            $output = TrcSewingOutput::firstOrNew([
                'line_id' => $line->id,
                'plan_line_id' => $planLineId,
                'size_id' => $planLineSize->size_id,
                'operator_id' => $operator->id,
                'output_date' => $now->toDateString(),
                'hour_slot' => $hourSlot,
            ]);
            $output->output_qty = ($output->output_qty ?? 0) + 1;
            $output->entered_by = $user->id;
            $output->save();

            $target = TrcSewingHourlyTarget::firstOrNew([
                'line_id' => $line->id,
                'date' => $now->toDateString(),
                'hour_slot' => $hourSlot,
            ]);
            if (! $target->exists) {
                $target->plan_line_id = $planLineId;
                $target->target_qty = 0;
            }
            $target->achieved_qty = ($target->achieved_qty ?? 0) + 1;
            $target->save();

            return $garment;
        });
    }
}
