<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcPartProcessJob;
use ME\ProductionTrace\Models\TrcPartProcessJobItem;

/**
 * work/prompt2.md §6 Module 05 — Issue (scan bundles → job), Receive
 * (scan bundles back, enter loss/reject), Job close. The QC step lives in
 * PartProcessQcService since it has its own gate/routing logic (rework vs
 * replacement cutting), mirroring how BundleQcService is split out from
 * BundleGenerationService in P5/P6.
 */
class PartProcessJobService
{
    public function __construct(
        private readonly PartProcessDocumentNumberService $documentNumbers,
        private readonly BundleStageGateService $gate,
    ) {
    }

    /**
     * @param array $data ['process_type','vendor_id','is_inhouse','plan_line_id',
     *   'issue_date','expected_return_date','remarks']
     */
    public function createJob(array $data, User $user): TrcPartProcessJob
    {
        return TrcPartProcessJob::create([
            'job_no' => $this->documentNumbers->nextJobNo($data['process_type']),
            'process_type' => $data['process_type'],
            'vendor_id' => $data['is_inhouse'] ? null : ($data['vendor_id'] ?? null),
            'is_inhouse' => (bool) ($data['is_inhouse'] ?? false),
            'plan_line_id' => $data['plan_line_id'],
            'issue_date' => $data['issue_date'],
            'expected_return_date' => $data['expected_return_date'] ?? null,
            'status' => 'issued',
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $user->id,
        ]);
    }

    public function issueBundle(TrcPartProcessJob $job, TrcBundle $bundle, User $user): TrcPartProcessJobItem
    {
        return DB::transaction(function () use ($job, $bundle, $user) {
            $bundle = TrcBundle::whereKey($bundle->id)->lockForUpdate()->firstOrFail();

            $this->gate->assertIssuableToProcess($bundle, $job->process_type);

            $issueQty = $bundle->bundle_qty - $bundle->reject_qty;

            $item = $job->items()->create([
                'bundle_id' => $bundle->id,
                'issue_qty' => $issueQty,
                'status' => 'issued',
            ]);

            $bundle->update(['current_stage' => $job->process_type]);

            return $item;
        });
    }

    public function receive(TrcPartProcessJobItem $item, int $receiveQty, int $lossQty, int $rejectQty, User $user): TrcPartProcessJobItem
    {
        return DB::transaction(function () use ($item, $receiveQty, $lossQty, $rejectQty) {
            $item = TrcPartProcessJobItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $balance = $item->receivedBalance();
            if ($receiveQty + $lossQty + $rejectQty > $balance) {
                throw new \RuntimeException("Receive+loss+reject ({$receiveQty}+{$lossQty}+{$rejectQty}) exceeds this item's remaining balance ({$balance}).");
            }

            $item->update([
                'receive_qty' => $item->receive_qty + $receiveQty,
                'loss_qty' => $item->loss_qty + $lossQty,
                'reject_qty' => $item->reject_qty + $rejectQty,
            ]);

            if ($item->receivedBalance() <= 0) {
                $item->update(['status' => 'received']);
            }

            $job = $item->job()->lockForUpdate()->first();
            $allItems = $job->items;
            $anyReceived = $allItems->contains(fn ($i) => $i->receive_qty + $i->loss_qty + $i->reject_qty > 0);
            $allReconciled = $allItems->every(fn ($i) => $i->receive_qty + $i->loss_qty + $i->reject_qty >= $i->issue_qty);
            $job->update([
                'status' => $allReconciled ? 'received' : ($anyReceived ? 'partial_received' : 'issued'),
                'receive_date' => $allReconciled ? now() : $job->receive_date,
            ]);

            return $item->fresh();
        });
    }

    public function closeJob(TrcPartProcessJob $job, User $user): TrcPartProcessJob
    {
        $job->load('items');

        if (! $job->isReconciled()) {
            throw new \RuntimeException("Job {$job->job_no} cannot close — receive_qty + loss_qty + reject_qty does not equal issue_qty for every bundle yet.");
        }

        $job->update(['status' => 'closed']);

        return $job;
    }
}
