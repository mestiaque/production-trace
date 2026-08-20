<?php

namespace ME\ProductionTrace\Services;

use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcCartonGarmentUnit;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcFabricIssue;
use ME\ProductionTrace\Models\TrcFabricRoll;
use ME\ProductionTrace\Models\TrcFinishingRecord;
use ME\ProductionTrace\Models\TrcGarmentProcessJobItem;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcInternalFinalInspection;
use ME\ProductionTrace\Models\TrcBuyerInspection;
use ME\ProductionTrace\Models\TrcPartProcessJobItem;
use ME\ProductionTrace\Models\TrcStageScan;

/**
 * work/prompt2.md §6 Module 15 — the timeline a garment piece's full
 * plan → PO → color → size → source bundle → cutting → fabric roll(s) →
 * embroidery/print → sewing (line+operator+time) → QC → wash/print →
 * finishing → internal QC → buyer inspection/approval → carton →
 * shipment chain.
 *
 * Precision note (a real schema constraint, not an oversight): several
 * per-piece FK tables built in P8-P14 (garment_process_job_items,
 * finishing_records, carton_garment_units, shipment_cartons, and the
 * garment-scoped rows in stage_scans from P8/P9) are exact — this piece,
 * this record. But garment_units.bundle_id was never populated (bundles
 * are cut/QC'd/issued in bulk, never re-linked 1:1 to the individual
 * pieces they become), so the bundle/cutting/fabric-roll/embroidery
 * sections below are necessarily "everything at this piece's plan line"
 * context, not a proven single source bundle — each such section is
 * labeled accordingly in the returned data so the UI never overstates
 * certainty it doesn't have.
 */
class TraceabilityService
{
    public function buildGarmentTimeline(TrcGarmentUnit $garment): array
    {
        $garment->load(['planLineSize.size', 'planLineSize.planLine.color', 'planLineSize.planLine.planStyle.plan', 'line', 'operator']);
        $planLine = $garment->planLineSize->planLine;

        $timeline = [];

        $timeline[] = [
            'stage' => 'Piece Created',
            'precise' => true,
            'at' => $garment->created_at,
            'detail' => "Code {$garment->code} generated on plan confirm.",
        ];

        $cuttings = TrcCutting::where('plan_line_id', $planLine->id)->orderBy('cut_date')->get();
        foreach ($cuttings as $cutting) {
            $timeline[] = [
                'stage' => 'Cutting (plan-line context)',
                'precise' => false,
                'at' => $cutting->cut_date,
                'detail' => "Cut {$cutting->cut_no} — table {$cutting->table_no}, {$cutting->layer_qty} layers.",
            ];
        }

        $fabricIssues = TrcFabricIssue::with('items.roll.receiptItem.fabric')->where('plan_line_id', $planLine->id)->get();
        foreach ($fabricIssues as $issue) {
            $rolls = $issue->items->map(fn ($i) => $i->roll->roll_no ?? $i->roll->code ?? '?')->implode(', ');
            $timeline[] = [
                'stage' => 'Fabric Issue (plan-line context)',
                'precise' => false,
                'at' => $issue->issue_date,
                'detail' => "Issue {$issue->issue_no} — rolls: {$rolls}.",
            ];
        }

        $bundles = TrcBundle::where('plan_line_id', $planLine->id)->where('size_id', $garment->planLineSize->size_id)->get();
        if ($bundles->isNotEmpty()) {
            $timeline[] = [
                'stage' => 'Bundle QC (plan-line + size context)',
                'precise' => false,
                'at' => null,
                'detail' => $bundles->count() . ' bundle(s) of this size: ' . $bundles->pluck('bundle_no')->implode(', ') . '.',
            ];
        }

        $partProcessItems = TrcPartProcessJobItem::with('job')->whereIn('bundle_id', $bundles->pluck('id'))->get();
        foreach ($partProcessItems as $item) {
            $timeline[] = [
                'stage' => ucfirst($item->job->process_type) . ' (bundle context)',
                'precise' => false,
                'at' => $item->job->issue_date,
                'detail' => "Job {$item->job->job_no} — status {$item->status}.",
            ];
        }

        $sewingScans = TrcStageScan::where('scannable_type', $garment->getMorphClass())
            ->where('scannable_id', $garment->id)
            ->orderBy('scanned_at')
            ->get();
        foreach ($sewingScans as $scan) {
            $timeline[] = [
                'stage' => 'Sewing / Sewing QC',
                'precise' => true,
                'at' => $scan->scanned_at,
                'detail' => "Stage {$scan->stage}, action {$scan->action}" . ($scan->line_id ? " — Line #{$scan->line_id}, Operator #{$scan->operator_id}" : '') . '.',
            ];
        }

        $garmentProcessItems = TrcGarmentProcessJobItem::with(['job', 'qcInspections'])->where('garment_unit_id', $garment->id)->get();
        foreach ($garmentProcessItems as $item) {
            $timeline[] = [
                'stage' => ucfirst($item->job->process_type) . ' Issue',
                'precise' => true,
                'at' => $item->created_at,
                'detail' => "Job {$item->job->job_no} — item status {$item->status}.",
            ];
            foreach ($item->qcInspections as $qc) {
                $timeline[] = [
                    'stage' => ucfirst($item->job->process_type) . ' QC',
                    'precise' => true,
                    'at' => $qc->created_at,
                    'detail' => "Result: {$qc->result}" . ($qc->remarks ? " — {$qc->remarks}" : ''),
                ];
            }
        }

        $finishingRecords = TrcFinishingRecord::where('garment_unit_id', $garment->id)->orderBy('input_at')->get();
        foreach ($finishingRecords as $record) {
            $timeline[] = [
                'stage' => 'Finishing',
                'precise' => true,
                'at' => $record->input_at,
                'detail' => "Result: {$record->result}" . ($record->is_metal_blocked ? ' (METAL BLOCKED)' : ''),
            ];
        }

        $internalQc = TrcInternalFinalInspection::where('plan_line_id', $planLine->id)->get();
        foreach ($internalQc as $insp) {
            $timeline[] = [
                'stage' => 'Internal Final QC / AQL (plan-line context)',
                'precise' => false,
                'at' => $insp->inspection_date,
                'detail' => "{$insp->inspection_no} — {$insp->result}, released {$insp->released_qty}/{$insp->offered_qty}.",
            ];
        }

        $buyerInspections = TrcBuyerInspection::with('approval')->where('plan_line_id', $planLine->id)->get();
        foreach ($buyerInspections as $insp) {
            $timeline[] = [
                'stage' => 'Buyer Inspection & Approval (plan-line context)',
                'precise' => false,
                'at' => $insp->inspection_date,
                'detail' => "{$insp->inspection_no} — {$insp->result}" . ($insp->approval ? ", released {$insp->approval->released_qty}" : '') . '.',
            ];
        }

        $cartonUnit = TrcCartonGarmentUnit::with('carton.packingList')->where('garment_unit_id', $garment->id)->first();
        if ($cartonUnit) {
            $timeline[] = [
                'stage' => 'Packed into Carton',
                'precise' => true,
                'at' => $cartonUnit->created_at,
                'detail' => "Carton {$cartonUnit->carton->code} (PL {$cartonUnit->carton->packingList->pl_no}).",
            ];

            $shipmentCarton = \ME\ProductionTrace\Models\TrcShipmentCarton::with('shipment')->where('carton_id', $cartonUnit->carton_id)->first();
            if ($shipmentCarton) {
                $timeline[] = [
                    'stage' => 'Shipment',
                    'precise' => true,
                    // shipment_date is date-only (midnight) while every other
                    // entry here carries a full datetime, so sorting by it
                    // would place same-day shipments ahead of earlier-that-day
                    // events — created_at (full precision, "when this carton
                    // was recorded as shipped") is used for ordering instead.
                    'at' => $shipmentCarton->created_at,
                    'detail' => "{$shipmentCarton->shipment->shipment_no} — status {$shipmentCarton->shipment->status}, date {$shipmentCarton->shipment->shipment_date?->format('d M Y')}.",
                ];
            }
        }

        usort($timeline, fn ($a, $b) => ($a['at']?->timestamp ?? 0) <=> ($b['at']?->timestamp ?? 0));

        return [
            'garment' => $garment,
            'plan_line' => $planLine,
            'timeline' => $timeline,
        ];
    }

    /**
     * Reverse trace from a bundle: every garment unit sharing the bundle's
     * plan line + size (see class docblock — exact per-piece bundle
     * linkage isn't tracked), plus every carton for that plan line.
     */
    public function reverseTraceFromBundle(TrcBundle $bundle): array
    {
        $units = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $bundle->plan_line_id)->where('size_id', $bundle->size_id))
            ->orderBy('id')
            ->limit(500)
            ->get();

        $cartons = \ME\ProductionTrace\Models\TrcCarton::whereHas('packingList', fn ($q) => $q->where('plan_line_id', $bundle->plan_line_id))
            ->orderBy('id')
            ->get();

        return ['source' => $bundle, 'units' => $units, 'cartons' => $cartons];
    }

    /**
     * Reverse trace from a fabric roll: the plan line(s) it was issued to,
     * and every downstream garment unit / carton for those plan lines.
     */
    public function reverseTraceFromFabricRoll(TrcFabricRoll $roll): array
    {
        $planLineIds = \ME\ProductionTrace\Models\TrcFabricIssueItem::where('fabric_roll_id', $roll->id)
            ->with('issue')
            ->get()
            ->pluck('issue.plan_line_id')
            ->filter()
            ->unique();

        $units = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->whereIn('plan_line_id', $planLineIds))
            ->orderBy('id')
            ->limit(500)
            ->get();

        $cartons = \ME\ProductionTrace\Models\TrcCarton::whereHas('packingList', fn ($q) => $q->whereIn('plan_line_id', $planLineIds))
            ->orderBy('id')
            ->get();

        return ['source' => $roll, 'plan_line_ids' => $planLineIds, 'units' => $units, 'cartons' => $cartons];
    }
}
