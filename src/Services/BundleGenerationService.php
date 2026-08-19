<?php

namespace ME\ProductionTrace\Services;

use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcStylePart;

/**
 * work/prompt2.md §6 Module 03: splits each cutting_item's cut_qty into
 * bundles of `bundleSize` — floor(qty/bundleSize) full bundles plus one
 * remainder bundle if there's a leftover. Bundles inherit
 * requires_embroidery/requires_print from the style's part mapping.
 */
class BundleGenerationService
{
    public function __construct(
        private readonly CuttingDocumentNumberService $documentNumbers,
        private readonly BarcodeService $barcodes,
    ) {
    }

    public function generate(TrcCutting $cutting, int $bundleSize): int
    {
        return DB::transaction(function () use ($cutting, $bundleSize) {
            $cutting = TrcCutting::with('items', 'planLine.planStyle')->whereKey($cutting->id)->lockForUpdate()->firstOrFail();

            if ($cutting->bundles()->exists()) {
                throw new \RuntimeException('Bundles have already been generated for this cutting.');
            }

            $stylePartsByPartId = $cutting->planLine->planStyle->style_id
                ? TrcStylePart::where('style_id', $cutting->planLine->planStyle->style_id)->get()->keyBy('part_id')
                : collect();

            $created = 0;

            foreach ($cutting->items as $item) {
                if ($item->cut_qty <= 0) {
                    continue;
                }

                $sizeCode = strtoupper(substr($item->size?->name ?? 'XX', 0, 2));
                $partCode = $item->part->code ?? 'XXX';
                $stylePart = $stylePartsByPartId->get($item->part_id);

                $fullBundles = intdiv($item->cut_qty, $bundleSize);
                $remainder = $item->cut_qty % $bundleSize;
                $sizes = array_fill(0, $fullBundles, $bundleSize);
                if ($remainder > 0) {
                    $sizes[] = $remainder;
                }

                foreach ($sizes as $qty) {
                    $code = $this->documentNumbers->nextBundleCode($cutting->cut_no, $partCode, $sizeCode, $item->id);

                    $bundle = \ME\ProductionTrace\Models\TrcBundle::create([
                        'bundle_no' => $code,
                        'code' => $code,
                        'cutting_id' => $cutting->id,
                        'cutting_item_id' => $item->id,
                        'part_id' => $item->part_id,
                        'size_id' => $item->size_id,
                        'color_id' => $cutting->planLine->color_id,
                        'plan_line_id' => $cutting->plan_line_id,
                        'bundle_qty' => $qty,
                        'requires_embroidery' => (bool) ($stylePart?->requires_embroidery),
                        'requires_print' => (bool) ($stylePart?->requires_print),
                        'qc_status' => 'pending',
                        'status' => 'open',
                        'current_stage' => 'cutting',
                        'created_by' => auth()->id(),
                    ]);

                    $this->barcodes->issue($bundle, $code, 'bundle');
                    $created++;
                }
            }

            if ($created > 0) {
                $cutting->update(['status' => 'completed']);
            }

            return $created;
        });
    }
}
