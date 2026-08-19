<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcPlanLineSize;
use ME\ProductionTrace\Models\TrcProductionPlan;

/**
 * Confirms a plan and syncs trc_garment_units to match each size line's
 * order_qty — bulk chunked inserts on increase, existing codes/serials are
 * never touched. A quantity decrease only removes pieces still untouched
 * (status=active, current_stage=created); anything already moved into
 * production blocks the reduction with an exception the controller turns
 * into a validation error naming the offending style/PO/size.
 *
 * Code format: G{planSeq:3}{styleSeq:3}{colorCode:2}{sizeCode:2}{serial:6}.
 * Every generated unit also gets a matching trc_barcodes row (P3's universal
 * resolver) issued in the same transaction, so a newly confirmed plan's
 * pieces are scannable immediately.
 */
class PlanConfirmService
{
    private const CHUNK_SIZE = 2000;

    public function __construct(private readonly BarcodeService $barcodes)
    {
    }

    public function confirm(TrcProductionPlan $plan): void
    {
        DB::transaction(function () use ($plan) {
            $plan = TrcProductionPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $styles = $plan->styles()->with('lines.sizes.size', 'lines.color')->get();

            $planSeq = str_pad((string) ((int) preg_replace('/\D/', '', $plan->plan_no) % 1000), 3, '0', STR_PAD_LEFT);

            foreach ($styles as $index => $style) {
                $styleSeq = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

                foreach ($style->lines as $line) {
                    $colorCode = strtoupper(substr($line->color->code ?? $line->color->name ?? 'XX', 0, 2));

                    foreach ($line->sizes as $planLineSize) {
                        $sizeCode = strtoupper(substr($planLineSize->size->name ?? 'XX', 0, 2));
                        $this->syncGarmentUnits($planLineSize->id, $planSeq, $styleSeq, $colorCode, $sizeCode, $line->po_number, $planLineSize->size->name ?? '?');
                    }
                }
            }

            $plan->update(['status' => 'confirmed']);
        });
    }

    private function syncGarmentUnits(int $planLineSizeId, string $planSeq, string $styleSeq, string $colorCode, string $sizeCode, string $poNumber, string $sizeName): void
    {
        $pls = TrcPlanLineSize::whereKey($planLineSizeId)->lockForUpdate()->firstOrFail();

        $existingCount = TrcGarmentUnit::where('plan_line_size_id', $pls->id)->count();
        $target = (int) $pls->order_qty;

        if ($target > $existingCount) {
            $maxSerial = (int) TrcGarmentUnit::where('plan_line_size_id', $pls->id)->max('serial');
            $toCreate = $target - $existingCount;
            $now = now();

            for ($start = 1; $start <= $toCreate; $start += self::CHUNK_SIZE) {
                $rows = [];
                $end = min($start + self::CHUNK_SIZE - 1, $toCreate);
                for ($i = $start; $i <= $end; $i++) {
                    $serial = $maxSerial + $i;
                    $rows[] = [
                        'plan_line_size_id' => $pls->id,
                        'code' => 'G' . $planSeq . $styleSeq . $colorCode . $sizeCode . str_pad((string) $serial, 6, '0', STR_PAD_LEFT),
                        'serial' => $serial,
                        'current_stage' => 'created',
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('trc_garment_units')->insert($rows);

                // Bulk insert can't return the new auto-increment ids, so
                // re-select this chunk by (plan_line_size_id, serial range)
                // — that pair is unique per row we just inserted — to issue
                // matching trc_barcodes rows.
                $inserted = TrcGarmentUnit::where('plan_line_size_id', $pls->id)
                    ->whereBetween('serial', [$maxSerial + $start, $maxSerial + $end])
                    ->get(['id', 'code']);

                $this->barcodes->issueBulk($inserted->map(fn ($unit) => [
                    'code' => $unit->code,
                    'type' => 'garment',
                    'barcodeable_type' => TrcGarmentUnit::class,
                    'barcodeable_id' => $unit->id,
                ])->all());
            }
        } elseif ($target < $existingCount) {
            $excess = $existingCount - $target;
            $removable = TrcGarmentUnit::where('plan_line_size_id', $pls->id)
                ->where('status', 'active')
                ->where('current_stage', 'created')
                ->orderByDesc('serial')
                ->limit($excess)
                ->pluck('id');

            if ($removable->count() < $excess) {
                throw new \RuntimeException("PO {$poNumber} / Size {$sizeName}: cannot reduce quantity — some pieces have already moved past creation.");
            }

            DB::table('trc_barcodes')->where('type', 'garment')->whereIn('barcodeable_id', $removable)->delete();
            TrcGarmentUnit::whereIn('id', $removable)->delete();
        }
    }
}
