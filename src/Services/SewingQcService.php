<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcReworkLog;
use ME\ProductionTrace\Models\TrcSewingQcInspection;

/**
 * work/prompt2.md §6 Module 07 — Sewing QC (inline + endline). Endline
 * scans one piece at a time and rolls up into an hourly aggregate row
 * (mirrors SewingOutputService's upsert pattern from P8); inline enters a
 * batch qty/defect count directly with no per-piece tracking, so it never
 * touches trc_rework_logs — that mechanism is endline-only, matching the
 * module's own acceptance criterion ("a piece marked rework...").
 */
class SewingQcService
{
    public function __construct(private readonly StageScanService $stageScans)
    {
    }

    /**
     * @param array $defects [['defect_type_id' => int, 'qty' => int], ...]
     */
    public function inspectPiece(TrcGarmentUnit $garment, string $action, array $defects, User $inspector): TrcSewingQcInspection
    {
        return DB::transaction(function () use ($garment, $action, $defects, $inspector) {
            $garment = TrcGarmentUnit::with('planLineSize.planLine')->whereKey($garment->id)->lockForUpdate()->firstOrFail();

            if (! $garment->sewn_at) {
                throw new \RuntimeException("Piece {$garment->code} has not been sewn yet.");
            }
            if ($garment->status === 'rejected') {
                throw new \RuntimeException("Piece {$garment->code} is already rejected.");
            }

            $reworkLog = null;
            if ($action === 'rework') {
                if ($garment->status === 'rework') {
                    throw new \RuntimeException("Piece {$garment->code} is already in rework.");
                }
                $garment->update(['status' => 'rework']);
                $reworkLog = TrcReworkLog::create([
                    'garment_unit_id' => $garment->id,
                    'stage' => 'sewing_qc',
                    'defect_type_id' => $defects[0]['defect_type_id'] ?? null,
                    'qty' => 1,
                    'sent_at' => now(),
                    'status' => 'pending',
                    'by_user' => $inspector->id,
                ]);
            } elseif ($action === 'pass_after_rework') {
                if ($garment->status !== 'rework') {
                    throw new \RuntimeException("Piece {$garment->code} is not in rework — use \"pass\" instead.");
                }
                $open = TrcReworkLog::where('garment_unit_id', $garment->id)->where('status', 'pending')->latest('id')->first();
                $open?->update(['status' => 'returned', 'returned_at' => now()]);
                $garment->update(['status' => 'active', 'current_stage' => 'sewing_qc']);
            } elseif ($action === 'reject') {
                $garment->update(['status' => 'rejected']);
            } elseif ($action === 'pass') {
                if ($garment->status === 'rework') {
                    throw new \RuntimeException("Piece {$garment->code} is in rework — use \"pass_after_rework\" instead.");
                }
                $garment->update(['current_stage' => 'sewing_qc']);
            } else {
                throw new \RuntimeException("Unknown action \"{$action}\".");
            }

            $planLine = $garment->planLineSize->planLine;
            $now = now();
            $hourSlot = ($now->hour % 12) + 1;

            $inspection = TrcSewingQcInspection::firstOrNew([
                'type' => 'endline',
                'line_id' => $garment->line_id,
                'plan_line_id' => $planLine->id,
                'size_id' => $garment->planLineSize->size_id,
                'inspection_date' => $now->toDateString(),
                'hour_slot' => $hourSlot,
            ]);
            if (! $inspection->exists) {
                $inspection->inspector_id = $inspector->id;
                $inspection->created_by = $inspector->id;
            }
            $inspection->inspected_qty = ($inspection->inspected_qty ?? 0) + 1;
            $defectQtySum = collect($defects)->sum('qty') ?: (in_array($action, ['rework', 'reject'], true) ? 1 : 0);
            $inspection->defect_qty = ($inspection->defect_qty ?? 0) + $defectQtySum;
            $inspection->pass_qty = ($inspection->pass_qty ?? 0) + ($action === 'pass' || $action === 'pass_after_rework' ? 1 : 0);
            $inspection->rework_qty = ($inspection->rework_qty ?? 0) + ($action === 'rework' ? 1 : 0);
            $inspection->reject_qty = ($inspection->reject_qty ?? 0) + ($action === 'reject' ? 1 : 0);
            $inspection->recomputeDhu();
            $inspection->save();

            foreach ($defects as $defect) {
                $inspection->defects()->create([
                    'defect_type_id' => $defect['defect_type_id'] ?? null,
                    'garment_unit_id' => $garment->id,
                    'operator_id' => $garment->operator_id,
                    'qty' => $defect['qty'] ?? 1,
                    'action' => $action === 'pass' ? 'pass_after_rework' : $action,
                ]);
            }

            $this->stageScans->log($garment, [
                'barcode_code' => $garment->code,
                'stage' => 'sewing_qc',
                'action' => match ($action) {
                    'pass', 'pass_after_rework' => 'qc_pass',
                    'reject' => 'qc_fail',
                    'rework' => 'rework',
                    default => 'qc_fail',
                },
                'line_id' => $garment->line_id,
                'operator_id' => $garment->operator_id,
                'plan_line_id' => $planLine->id,
                'size_id' => $garment->planLineSize->size_id,
                'qty' => 1,
                'scanned_by' => $inspector->id,
            ]);

            return $inspection;
        });
    }

    /**
     * @param array $data ['line_id','plan_line_id','size_id','inspection_date','hour_slot',
     *   'inspected_qty','pass_qty','rework_qty','reject_qty','remarks',
     *   'defects' => [['defect_type_id','qty']]]
     */
    public function inspectBatch(array $data, User $inspector): TrcSewingQcInspection
    {
        $defectQty = collect($data['defects'] ?? [])->sum('qty');

        $inspection = TrcSewingQcInspection::create([
            'type' => 'inline',
            'line_id' => $data['line_id'],
            'plan_line_id' => $data['plan_line_id'],
            'size_id' => $data['size_id'] ?? null,
            'inspection_date' => $data['inspection_date'],
            'hour_slot' => $data['hour_slot'],
            'inspected_qty' => $data['inspected_qty'],
            'pass_qty' => $data['pass_qty'] ?? 0,
            'defect_qty' => $defectQty,
            'rework_qty' => $data['rework_qty'] ?? 0,
            'reject_qty' => $data['reject_qty'] ?? 0,
            'inspector_id' => $inspector->id,
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $inspector->id,
        ]);
        $inspection->recomputeDhu();
        $inspection->save();

        foreach ($data['defects'] ?? [] as $defect) {
            $inspection->defects()->create([
                'defect_type_id' => $defect['defect_type_id'] ?? null,
                'qty' => $defect['qty'] ?? 1,
                'action' => 'rework',
            ]);
        }

        return $inspection;
    }
}
