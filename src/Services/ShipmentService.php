<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcShipment;
use ME\ProductionTrace\Models\TrcShipmentCarton;

/**
 * work/prompt2.md §6 Module 14 — shipment header + carton scan-out,
 * balance qty vs order qty (shown, not hard-blocked — the spec marks
 * P12's packing gate as the one HARD GATE in this area, not this
 * balance), partial shipment support, order closure when
 * shipped_qty >= order_qty or a manual short-close with a reason.
 */
class ShipmentService
{
    public function __construct(private readonly FgDispatchDocumentNumberService $documentNumbers)
    {
    }

    /**
     * @param array $data ['plan_line_id','buyer_id','invoice_no','lc_no','bl_no',
     *   'ex_factory_date','shipment_date','destination','remarks']
     */
    public function createShipment(array $data, User $user): TrcShipment
    {
        return TrcShipment::create([
            'shipment_no' => $this->documentNumbers->nextShipmentNo(),
            'plan_line_id' => $data['plan_line_id'],
            'buyer_id' => $data['buyer_id'] ?? null,
            'invoice_no' => $data['invoice_no'] ?? null,
            'lc_no' => $data['lc_no'] ?? null,
            'bl_no' => $data['bl_no'] ?? null,
            'ex_factory_date' => $data['ex_factory_date'] ?? null,
            'shipment_date' => $data['shipment_date'] ?? null,
            'destination' => $data['destination'] ?? null,
            'status' => 'draft',
            'remarks' => $data['remarks'] ?? null,
            'created_by' => $user->id,
        ]);
    }

    public function addCarton(TrcShipment $shipment, TrcCarton $carton, User $user): TrcShipmentCarton
    {
        return DB::transaction(function () use ($shipment, $carton) {
            $shipment = TrcShipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $carton = TrcCarton::with('packingList')->whereKey($carton->id)->lockForUpdate()->firstOrFail();

            if ($shipment->status !== 'draft') {
                throw new \RuntimeException("Shipment {$shipment->shipment_no} is {$shipment->status} — cartons can only be added while draft.");
            }
            if ($carton->status !== 'fg_received') {
                throw new \RuntimeException("Carton {$carton->code} is {$carton->status} — only cartons received into FG store can be shipped.");
            }
            if ($carton->packingList->plan_line_id !== $shipment->plan_line_id) {
                throw new \RuntimeException("Carton {$carton->code} does not belong to this shipment's plan line.");
            }
            if (TrcShipmentCarton::where('carton_id', $carton->id)->exists()) {
                throw new \RuntimeException("Carton {$carton->code} is already in a shipment.");
            }

            $row = $shipment->cartons()->create(['carton_id' => $carton->id]);

            $shipment->increment('total_cartons');
            $shipment->increment('total_qty', $carton->total_qty);

            return $row;
        });
    }

    public function dispatch(TrcShipment $shipment, User $user): TrcShipment
    {
        return DB::transaction(function () use ($shipment) {
            $shipment = TrcShipment::with('cartons.carton', 'planLine')->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->status !== 'draft') {
                throw new \RuntimeException("Shipment {$shipment->shipment_no} is already {$shipment->status}.");
            }
            if ($shipment->cartons->isEmpty()) {
                throw new \RuntimeException("Shipment {$shipment->shipment_no} has no cartons — nothing to dispatch.");
            }

            $shipment->update([
                'status' => 'dispatched',
                'shipment_date' => $shipment->shipment_date ?? now()->toDateString(),
            ]);

            foreach ($shipment->cartons as $sc) {
                $sc->carton->update(['status' => 'shipped']);
            }

            $planLine = TrcPlanLine::whereKey($shipment->plan_line_id)->lockForUpdate()->first();
            $planLine->increment('shipped_qty', $shipment->total_qty);
            $planLine->refresh();

            $planLine->update(['status' => $planLine->shipped_qty >= $planLine->total_order_qty ? 'closed' : 'shipped']);
            if ($planLine->status === 'closed' && ! $planLine->closed_at) {
                $planLine->update(['closed_at' => now()]);
            }

            return $shipment;
        });
    }

    public function shortClose(TrcPlanLine $planLine, string $reason, User $user): TrcPlanLine
    {
        $planLine->update([
            'status' => 'closed',
            'closed_at' => now(),
            'closed_reason' => $reason,
        ]);

        return $planLine;
    }
}
