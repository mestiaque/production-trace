<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use ME\ProductionTrace\Models\TrcPackingList;
use ME\ProductionTrace\Models\TrcPlanLine;

/**
 * work/prompt2.md §6 Module 13 Screen 1 — Packing List create + ratio
 * builder. buyer_id is derived from the plan line's own plan rather than
 * asked for again on the form (the plan already carries it).
 */
class PackingListService
{
    public function __construct(private readonly PackingDocumentNumberService $documentNumbers)
    {
    }

    /**
     * @param array $data ['plan_line_id','pack_type','pack_date','remarks']
     */
    public function create(array $data, User $user): TrcPackingList
    {
        $planLine = TrcPlanLine::with('planStyle.plan')->findOrFail($data['plan_line_id']);

        return TrcPackingList::create([
            'pl_no' => $this->documentNumbers->nextPlNo(),
            'plan_line_id' => $planLine->id,
            'buyer_id' => $planLine->planStyle->plan->buyer_id ?? null,
            'pack_type' => $data['pack_type'],
            'pack_date' => $data['pack_date'],
            'status' => 'draft',
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $user->id,
        ]);
    }

    /**
     * Replaces the packing list's ratio rows wholesale — this is a
     * planning artifact edited as a whole set, not incrementally.
     *
     * @param array $rows [['size_id','color_id','ratio_qty'], ...]
     */
    public function setRatios(TrcPackingList $packingList, array $rows, User $user): void
    {
        $packingList->ratios()->delete();

        foreach ($rows as $row) {
            $packingList->ratios()->create($row);
        }
    }
}
