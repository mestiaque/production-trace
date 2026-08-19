<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcPartProcessJobItem;
use ME\ProductionTrace\Models\TrcPartProcessQc;

/**
 * work/prompt2.md §6 Module 05 QC scan: "QC-failed pieces route to rework
 * or trigger a replacement cutting request." A rework qty stays within the
 * process (sent back, no bundle-level effect). A reject qty destroys
 * pieces that were already counted as "good" in the bundle's ok/replaced
 * total, so it is subtracted back out of ok_qty here — the exact same
 * shortage mechanics BundleQcService uses — which naturally reopens the
 * bundle and raises/updates a replacement_cuttings request through the
 * same ReplacementCuttingService used in P6.
 */
class PartProcessQcService
{
    public function __construct(private readonly ReplacementCuttingService $replacementCutting)
    {
    }

    /**
     * @param array $data ['inspection_date' (unused, kept for parity — no
     *   inspection_date column on this table), 'pass_qty','reject_qty',
     *   'rework_qty','remarks','defects' => [['defect_type_id','qty','remarks']]]
     */
    public function inspect(TrcPartProcessJobItem $item, array $data, User $inspector): TrcPartProcessQc
    {
        return DB::transaction(function () use ($item, $data, $inspector) {
            $item = TrcPartProcessJobItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $passQty = (int) ($data['pass_qty'] ?? 0);
            $rejectQty = (int) ($data['reject_qty'] ?? 0);
            $reworkQty = (int) ($data['rework_qty'] ?? 0);

            $balance = $item->qcBalance();
            if ($passQty + $rejectQty + $reworkQty > $balance) {
                throw new \RuntimeException("Inspected qty exceeds this item's remaining received-but-not-QC'd balance ({$balance}).");
            }

            $inspection = TrcPartProcessQc::create([
                'job_item_id' => $item->id,
                'bundle_id' => $item->bundle_id,
                'inspected_qty' => $passQty + $rejectQty + $reworkQty,
                'pass_qty' => $passQty,
                'reject_qty' => $rejectQty,
                'rework_qty' => $reworkQty,
                'inspector_id' => $inspector->id,
                'result' => $rejectQty === 0 ? 'pass' : ($passQty > 0 ? 'partial' : 'fail'),
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $inspector->id,
            ]);

            foreach ($data['defects'] ?? [] as $defect) {
                $inspection->defects()->create($defect);
            }

            if ($rejectQty > 0) {
                $bundle = TrcBundle::whereKey($item->bundle_id)->lockForUpdate()->firstOrFail();
                $bundle->update(['ok_qty' => max(0, $bundle->ok_qty - $rejectQty)]);
                $bundle->refresh();

                if ($bundle->shortageQty() > 0) {
                    $bundle->update(['status' => 'incomplete', 'qc_status' => 'partial']);
                    $this->replacementCutting->raiseOrUpdate($bundle, $bundle->shortageQty(), $inspector);
                }
            }

            if ($item->qcBalance() <= 0 && $item->status === 'received') {
                $bundle = TrcBundle::find($item->bundle_id);
                if ($bundle && $bundle->isComplete() && ! str_ends_with($bundle->current_stage, '_qc')) {
                    $bundle->update(['current_stage' => $bundle->current_stage . '_qc']);
                }
            }

            return $inspection;
        });
    }
}
