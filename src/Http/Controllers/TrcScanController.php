<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcBarcode;
use ME\ProductionTrace\Services\BarcodeService;

/**
 * Universal scan resolver skeleton (work/prompt2.md Module 15 / P3's slice
 * of it) — resolves any code to its owning record and shows basic info +
 * reprint. Stage-transition actions and the full upstream/downstream
 * traceability timeline are P15 scope, layered on top of this later.
 */
class TrcScanController extends Controller
{
    public function index(): View
    {
        $this->authorize('trc_barcode.view');

        return view('production-trace::admin.scan.index');
    }

    public function resolve(Request $request, BarcodeService $barcodes): View
    {
        $this->authorize('trc_barcode.view');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);

        return view('production-trace::admin.scan.result', [
            'searchedCode' => $request->code,
            'barcode' => $barcode,
            'details' => $barcode ? $this->describe($barcode) : [],
        ]);
    }

    public function reprint(TrcBarcode $barcode, Request $request, BarcodeService $barcodes): RedirectResponse
    {
        $this->authorize('trc_barcode.reprint');

        $request->validate([
            'copies' => ['required', 'integer', 'min:1', 'max:100'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $barcodes->reprint($barcode, $request->user(), (int) $request->copies, $request->reason);

        return back()->with('success', "Logged reprint of {$request->copies} cop" . ($request->copies == 1 ? 'y' : 'ies') . " for {$barcode->code}.");
    }

    /**
     * Per-type key-field summary shown on the resolved-code panel. Kept as
     * a plain array (not a polymorphic describe() method on every future
     * model) since only `garment`, `operator`, and `line` have real data
     * right now — fabric_roll/bundle/carton branches are added here once
     * their owning phases exist.
     */
    private function describe(TrcBarcode $barcode): array
    {
        $model = $barcode->barcodeable;
        if (! $model) {
            return [];
        }

        return match ($barcode->type) {
            'garment' => [
                'Plan' => $model->planLineSize?->planLine?->planStyle?->plan?->plan_no,
                'Style' => $model->planLineSize?->planLine?->planStyle?->style_name,
                'PO Number' => $model->planLineSize?->planLine?->po_number,
                'Color' => $model->planLineSize?->planLine?->color?->name,
                'Size' => $model->planLineSize?->size?->name,
                'Current Stage' => ucfirst(str_replace('_', ' ', $model->current_stage)),
                'Status' => ucfirst($model->status),
            ],
            'operator' => [
                'Name' => $model->name,
                'Card No' => $model->card_no,
                'Line' => $model->line?->name,
                'Designation' => $model->designation,
            ],
            'line' => [
                'Name' => $model->name,
                'Floor' => $model->floor,
                'Capacity/Hr' => $model->capacity_per_hour,
            ],
            'bundle' => [
                'Cutting' => $model->cutting?->cut_no,
                'Part' => $model->part?->name,
                'Size' => $model->size?->name,
                'Bundle Qty' => $model->bundle_qty,
                'OK Qty' => $model->ok_qty,
                'Reject Qty' => $model->reject_qty,
                'Shortage' => $model->shortageQty(),
                'QC Status' => ucfirst($model->qc_status),
                'Status' => ucfirst($model->status),
            ],
            'carton' => [
                'Packing List' => $model->packingList?->pl_no,
                'Style/PO' => trim(($model->packingList?->planLine?->planStyle?->style_name ?? '') . ' / ' . ($model->packingList?->planLine?->po_number ?? '')),
                'Total Qty' => $model->total_qty,
                'Status' => ucfirst($model->status),
            ],
            default => [],
        };
    }
}
