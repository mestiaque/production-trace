<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcBundleQcInspection;
use ME\ProductionTrace\Models\TrcReplacementCutting;

/**
 * work/prompt2.md §6 Module 04 + Appendix B's service skeleton, followed
 * closely: scan a bundle, enter pass/reject qty + defects, save →
 *   ok_qty += pass_qty, reject_qty += reject_qty
 *   ok_qty + replaced_qty >= bundle_qty → status=complete, qc_status=passed
 *   else → status=incomplete, auto-raise/update a replacement_cuttings request
 *
 * A pass here that's re-inspecting replacement-cutting pieces (an open
 * request in status=cut) routes its pass_qty into replaced_qty instead of
 * ok_qty, and closes the request once its own cut_qty is fully covered —
 * this is what makes "replaced_qty increases -> bundle becomes complete"
 * happen without a second, separate code path.
 */
class BundleQcService
{
    public function __construct(
        private readonly ReplacementCuttingService $replacementCutting,
    ) {
    }

    /**
     * @param array $data ['inspection_date','pass_qty','reject_qty','rework_qty','remarks',
     *   'defects' => [['defect_type_id','qty','remarks'], ...]]
     */
    public function inspect(TrcBundle $bundle, array $data, User $inspector): TrcBundleQcInspection
    {
        return DB::transaction(function () use ($bundle, $data, $inspector) {
            $bundle = TrcBundle::whereKey($bundle->id)->lockForUpdate()->firstOrFail();

            $passQty = (int) ($data['pass_qty'] ?? 0);
            $rejectQty = (int) ($data['reject_qty'] ?? 0);

            $openReplacement = TrcReplacementCutting::where('bundle_id', $bundle->id)
                ->where('status', 'cut')
                ->lockForUpdate()
                ->first();

            $balance = $openReplacement
                ? $openReplacement->cut_qty - $openReplacement->received_qty
                : $bundle->bundle_qty - $bundle->ok_qty - $bundle->reject_qty;

            if ($passQty + $rejectQty > $balance) {
                throw new \RuntimeException("Inspected qty ({$passQty} + {$rejectQty}) exceeds the bundle's remaining balance ({$balance}).");
            }

            $inspection = $bundle->qcInspections()->create([
                'inspection_date' => $data['inspection_date'],
                'inspected_qty' => $passQty + $rejectQty,
                'pass_qty' => $passQty,
                'reject_qty' => $rejectQty,
                'rework_qty' => $data['rework_qty'] ?? 0,
                'inspector_id' => $inspector->id,
                'result' => $rejectQty === 0 ? 'pass' : ($passQty > 0 ? 'partial' : 'fail'),
                'is_replacement_pass' => (bool) $openReplacement,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $inspector->id,
            ]);

            foreach ($data['defects'] ?? [] as $defect) {
                $inspection->defects()->create($defect);
            }

            if ($openReplacement) {
                $openReplacement->update(['received_qty' => $openReplacement->received_qty + $passQty]);
                $bundle->increment('replaced_qty', $passQty);
                if ($openReplacement->fresh()->received_qty >= $openReplacement->cut_qty) {
                    $openReplacement->update(['status' => 'closed', 'closed_at' => now()]);
                }
            } else {
                $bundle->increment('ok_qty', $passQty);
            }
            $bundle->increment('reject_qty', $rejectQty);
            $bundle->refresh();

            if ($bundle->ok_qty + $bundle->replaced_qty >= $bundle->bundle_qty) {
                $bundle->update(['status' => 'complete', 'qc_status' => 'passed', 'current_stage' => 'cutting_qc']);
            } else {
                $bundle->update(['status' => 'incomplete', 'qc_status' => $bundle->ok_qty > 0 ? 'partial' : 'failed']);
                $this->replacementCutting->raiseOrUpdate($bundle, $bundle->shortageQty(), $inspector);
            }

            return $inspection;
        });
    }
}
