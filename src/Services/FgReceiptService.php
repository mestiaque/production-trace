<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Models\TrcFgReceipt;
use ME\ProductionTrace\Models\TrcFgReceiptItem;
use ME\ProductionTrace\Models\TrcFgStock;

/**
 * work/prompt2.md §6 Module 14 — FG Receipt by carton scan into a
 * location/bin; only closed cartons are accepted (see the migration
 * comment on trc_fg_receipt_items for why no separate "packing list
 * approved" check is needed).
 */
class FgReceiptService
{
    public function __construct(private readonly FgDispatchDocumentNumberService $documentNumbers)
    {
    }

    public function createReceipt(User $user): TrcFgReceipt
    {
        return TrcFgReceipt::create([
            'receipt_no' => $this->documentNumbers->nextReceiptNo(),
            'receive_date' => now()->toDateString(),
            'received_by' => $user->id,
            'created_by' => $user->id,
        ]);
    }

    public function receiveCarton(TrcFgReceipt $receipt, TrcCarton $carton, int $locationId, User $user): TrcFgReceiptItem
    {
        return DB::transaction(function () use ($receipt, $carton, $locationId) {
            $carton = TrcCarton::with('packingList', 'items')->whereKey($carton->id)->lockForUpdate()->firstOrFail();

            if ($carton->status !== 'closed') {
                throw new \RuntimeException("Carton {$carton->code} is {$carton->status} — only closed cartons can be received into FG store.");
            }
            if (TrcFgReceiptItem::where('carton_id', $carton->id)->exists()) {
                throw new \RuntimeException("Carton {$carton->code} has already been received into FG store.");
            }

            $item = $receipt->items()->create([
                'carton_id' => $carton->id,
                'location_id' => $locationId,
            ]);

            $carton->update(['status' => 'fg_received']);

            $planLineId = $carton->packingList->plan_line_id;
            foreach ($carton->items as $cartonItem) {
                $stock = TrcFgStock::firstOrNew([
                    'plan_line_id' => $planLineId,
                    'size_id' => $cartonItem->size_id,
                    'color_id' => $cartonItem->color_id,
                    'location_id' => $locationId,
                ]);
                $stock->carton_qty = ($stock->carton_qty ?? 0) + 1;
                $stock->piece_qty = ($stock->piece_qty ?? 0) + $cartonItem->qty;
                $stock->save();
            }

            return $item;
        });
    }
}
