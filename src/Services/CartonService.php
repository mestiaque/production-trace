<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Models\TrcCartonGarmentUnit;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcPackingList;
use ME\ProductionTrace\Models\TrcPackingRatio;
use ME\ProductionTrace\Models\TrcPlanLineSize;

/**
 * work/prompt2.md §6 Module 13 Screen 2 — Carton Packing Station: scan
 * pieces into an open carton with a live counter and size-ratio
 * validation on every scan, then close + print label (label PDF lives in
 * TrcLabelController, reusing P3's barcode/PDF plumbing per its own
 * comment).
 */
class CartonService
{
    public function __construct(
        private readonly PackingDocumentNumberService $documentNumbers,
        private readonly PackingGateService $packingGate,
        private readonly BuyerApprovalGateService $buyerGate,
        private readonly BarcodeService $barcodes,
    ) {
    }

    public function openCarton(TrcPackingList $packingList, User $user): TrcCarton
    {
        return DB::transaction(function () use ($packingList, $user) {
            $packingList = TrcPackingList::whereKey($packingList->id)->lockForUpdate()->firstOrFail();

            $nextNo = ((int) $packingList->cartons()->max('carton_no')) + 1;
            $code = $this->documentNumbers->nextCartonCode($packingList->pl_no, $packingList->id);

            $carton = $packingList->cartons()->create([
                'carton_no' => $nextNo,
                'code' => $code,
                'status' => 'open',
                'created_by' => $user->id,
            ]);

            $this->barcodes->issue($carton, $code, 'carton');

            if ($packingList->status === 'draft') {
                $packingList->update(['status' => 'packing']);
            }
            $packingList->increment('total_cartons');

            return $carton;
        });
    }

    public function scanGarmentIntoCarton(TrcCarton $carton, TrcGarmentUnit $garment, User $user): TrcCartonGarmentUnit
    {
        return DB::transaction(function () use ($carton, $garment, $user) {
            $carton = TrcCarton::with('packingList.planLine')->whereKey($carton->id)->lockForUpdate()->firstOrFail();
            $garment = TrcGarmentUnit::with('planLineSize.planLine')->whereKey($garment->id)->lockForUpdate()->firstOrFail();

            if ($carton->status !== 'open') {
                throw new \RuntimeException("Carton {$carton->code} is {$carton->status} — it must be reopened before packing more pieces.");
            }

            $this->packingGate->assertPackable($garment);

            $packingList = $carton->packingList;
            $planLine = $garment->planLineSize->planLine;
            if ($planLine->id !== $packingList->plan_line_id) {
                throw new \RuntimeException("Piece {$garment->code} does not belong to this packing list's plan line.");
            }

            $sizeId = $garment->planLineSize->size_id;

            if ($packingList->pack_type === 'solid_size') {
                if ($carton->locked_size_id && $carton->locked_size_id !== $sizeId) {
                    throw new \RuntimeException("Carton {$carton->code} is solid-size — it already contains a different size.");
                }
            }

            if (in_array($packingList->pack_type, ['ratio', 'assorted'], true)) {
                $ratio = TrcPackingRatio::where('packing_list_id', $packingList->id)->where('size_id', $sizeId)->first();
                if (! $ratio) {
                    throw new \RuntimeException('No packing ratio is defined for this piece\'s size.');
                }
                $currentQty = (int) $carton->items()->where('size_id', $sizeId)->value('qty');
                if ($currentQty >= $ratio->ratio_qty) {
                    $sizeName = $garment->planLineSize->size->name ?? "#{$sizeId}";
                    throw new \RuntimeException("This carton's size {$sizeName} is already full (ratio {$ratio->ratio_qty}).");
                }
            }

            $alreadyPacked = (int) TrcPlanLineSize::where('plan_line_id', $planLine->id)->sum('packed_qty');
            $this->buyerGate->assertPackable($planLine, 1, $alreadyPacked);

            $carton->garmentUnits()->create(['garment_unit_id' => $garment->id]);

            $item = $carton->items()->firstOrNew(['size_id' => $sizeId, 'color_id' => null]);
            $item->qty = ($item->qty ?? 0) + 1;
            $item->save();

            $carton->increment('total_qty');
            if (! $carton->locked_size_id) {
                $carton->update(['locked_size_id' => $sizeId]);
            }

            $garment->update([
                'current_stage' => 'packed',
                'carton_id' => $carton->id,
                'packed_at' => now(),
            ]);

            TrcPlanLineSize::whereKey($garment->plan_line_size_id)->increment('packed_qty');
            $packingList->increment('total_qty');

            return $carton->garmentUnits()->where('garment_unit_id', $garment->id)->first();
        });
    }

    /**
     * @param array $dims ['gross_weight','net_weight','length','width','height']
     */
    public function closeCarton(TrcCarton $carton, array $dims, User $user): TrcCarton
    {
        if ($carton->status !== 'open') {
            throw new \RuntimeException("Carton {$carton->code} is not open.");
        }

        $cbm = null;
        if (! empty($dims['length']) && ! empty($dims['width']) && ! empty($dims['height'])) {
            $cbm = round(($dims['length'] * $dims['width'] * $dims['height']) / 1_000_000, 6);
        }

        $carton->update([
            'gross_weight' => $dims['gross_weight'] ?? null,
            'net_weight' => $dims['net_weight'] ?? null,
            'length' => $dims['length'] ?? null,
            'width' => $dims['width'] ?? null,
            'height' => $dims['height'] ?? null,
            'cbm' => $cbm,
            'status' => 'closed',
        ]);

        return $carton;
    }

    public function reopenCarton(TrcCarton $carton, User $user): TrcCarton
    {
        if ($carton->status !== 'closed') {
            throw new \RuntimeException("Carton {$carton->code} is not closed.");
        }

        $carton->update([
            'status' => 'open',
            'reopened_by' => $user->id,
            'reopened_at' => now(),
            'reopen_count' => $carton->reopen_count + 1,
        ]);

        return $carton;
    }

    public function completePackingList(TrcPackingList $packingList, User $user): TrcPackingList
    {
        if (! $packingList->cartons()->where('status', 'closed')->exists()) {
            throw new \RuntimeException('At least one closed carton is required before completing the packing list.');
        }

        $packingList->update(['status' => 'completed']);

        return $packingList;
    }
}
