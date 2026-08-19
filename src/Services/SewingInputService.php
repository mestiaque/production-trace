<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcSewingInput;

/**
 * work/prompt2.md §6 Module 06 Screen A — Bundle Input Scan. The device is
 * bound to one line for the whole session; the operator card is scanned
 * once (or re-scanned when they change), then bundles are scanned one by
 * one against that (line, operator) pair.
 */
class SewingInputService
{
    public function __construct(
        private readonly BundleStageGateService $gate,
        private readonly OperatorLineAssignmentService $assignments,
        private readonly StageScanService $stageScans,
    ) {
    }

    public function scanIn(TrcBundle $bundle, TrcLine $line, TrcOperator $operator, User $user): TrcSewingInput
    {
        return DB::transaction(function () use ($bundle, $line, $operator, $user) {
            $bundle = TrcBundle::whereKey($bundle->id)->lockForUpdate()->firstOrFail();

            // Checked before the completeness gate: once a bundle is
            // consumed its status is no longer "complete", so the gate
            // would otherwise report a misleading "INCOMPLETE" on re-scan
            // instead of the actual reason (already input).
            if (TrcSewingInput::where('bundle_id', $bundle->id)->exists()) {
                throw new \RuntimeException("Bundle {$bundle->bundle_no} has already been input to sewing.");
            }

            $this->gate->assertReadyForSewing($bundle);

            $this->assignments->autoAssign($operator, $line, now()->toDateString());

            $inputQty = $bundle->ok_qty + $bundle->replaced_qty;

            $input = TrcSewingInput::create([
                'bundle_id' => $bundle->id,
                'line_id' => $line->id,
                'plan_line_id' => $bundle->plan_line_id,
                'input_date' => now()->toDateString(),
                'input_qty' => $inputQty,
                'scanned_by' => $user->id,
                'scanned_at' => now(),
            ]);

            $bundle->update(['status' => 'consumed', 'current_stage' => 'sewing']);

            $this->stageScans->log($bundle, [
                'barcode_code' => $bundle->code,
                'stage' => 'sewing',
                'action' => 'in',
                'line_id' => $line->id,
                'operator_id' => $operator->id,
                'plan_line_id' => $bundle->plan_line_id,
                'qty' => $inputQty,
                'scanned_by' => $user->id,
            ]);

            return $input;
        });
    }
}
