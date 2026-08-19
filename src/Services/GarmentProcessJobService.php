<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcGarmentProcessJob;
use ME\ProductionTrace\Models\TrcGarmentProcessJobItem;
use ME\ProductionTrace\Models\TrcGarmentUnit;

/**
 * work/prompt2.md §6 Module 08 — Issue (scan garments → job) → Receive
 * (mark each piece received/loss/reject) → Job close. QC lives in
 * GarmentProcessQcService, same split as P7's Part-Process services.
 */
class GarmentProcessJobService
{
    public function __construct(
        private readonly GarmentProcessDocumentNumberService $documentNumbers,
        private readonly GarmentStageGateService $gate,
    ) {
    }

    /**
     * @param array $data ['process_type','vendor_id','is_inhouse','plan_line_id',
     *   'issue_date','expected_return_date','remarks']
     */
    public function createJob(array $data, User $user): TrcGarmentProcessJob
    {
        return TrcGarmentProcessJob::create([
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

    public function issueGarment(TrcGarmentProcessJob $job, TrcGarmentUnit $garment, User $user): TrcGarmentProcessJobItem
    {
        return DB::transaction(function () use ($job, $garment, $user) {
            $garment = TrcGarmentUnit::with('planLineSize.planLine')->whereKey($garment->id)->lockForUpdate()->firstOrFail();

            $this->gate->assertIssuableToGarmentProcess($garment, $job->process_type);

            if ($garment->planLineSize->planLine->id !== $job->plan_line_id) {
                throw new \RuntimeException("Piece {$garment->code} does not belong to this job's plan line.");
            }

            $item = $job->items()->create([
                'garment_unit_id' => $garment->id,
                'status' => 'issued',
            ]);

            $garment->update(['current_stage' => $job->process_type === 'print' ? 'printing' : 'washing']);

            return $item;
        });
    }

    public function receive(TrcGarmentProcessJobItem $item, string $outcome, User $user): TrcGarmentProcessJobItem
    {
        return DB::transaction(function () use ($item, $outcome) {
            $item = TrcGarmentProcessJobItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== 'issued') {
                throw new \RuntimeException('This piece has already been received/marked for this job.');
            }
            if (! in_array($outcome, ['received', 'loss', 'reject'], true)) {
                throw new \RuntimeException("Unknown receive outcome \"{$outcome}\".");
            }

            $item->update(['status' => $outcome]);

            if ($outcome === 'reject') {
                \ME\ProductionTrace\Models\TrcGarmentUnit::whereKey($item->garment_unit_id)->update(['status' => 'rejected']);
            }

            $job = $item->job()->lockForUpdate()->first();
            $allItems = $job->items;
            $anyResolved = $allItems->contains(fn ($i) => $i->status !== 'issued');
            $allResolved = $allItems->every(fn ($i) => $i->status !== 'issued');
            $job->update([
                'status' => $allResolved ? 'received' : ($anyResolved ? 'partial_received' : 'issued'),
                'receive_date' => $allResolved ? now() : $job->receive_date,
            ]);

            return $item->fresh();
        });
    }

    public function closeJob(TrcGarmentProcessJob $job, User $user): TrcGarmentProcessJob
    {
        $job->load('items');

        if (! $job->isReconciled()) {
            throw new \RuntimeException("Job {$job->job_no} cannot close — every piece must be received, marked loss, or rejected first (and no piece left pending re-receive after a rewash).");
        }

        $job->update(['status' => 'closed']);

        return $job;
    }
}
