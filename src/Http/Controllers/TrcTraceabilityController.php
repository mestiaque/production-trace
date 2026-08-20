<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcBarcode;
use ME\ProductionTrace\Services\TraceabilityService;

/**
 * work/prompt2.md §6 Module 15 — the traceability timeline (piece) and
 * reverse trace (bundle / fabric roll) views reached from the universal
 * scan result page.
 */
class TrcTraceabilityController extends Controller
{
    public function timeline(TrcBarcode $barcode, TraceabilityService $trace): View
    {
        $this->authorize('trc_barcode.view');

        if ($barcode->type !== 'garment' || ! $barcode->barcodeable) {
            abort(404, 'Traceability timeline is only available for garment piece codes.');
        }

        $data = $trace->buildGarmentTimeline($barcode->barcodeable);

        return view('production-trace::admin.scan.timeline', $data + ['barcode' => $barcode]);
    }

    public function reverseTrace(TrcBarcode $barcode, TraceabilityService $trace): View
    {
        $this->authorize('trc_barcode.view');

        $data = match ($barcode->type) {
            'bundle' => $trace->reverseTraceFromBundle($barcode->barcodeable),
            'fabric_roll' => $trace->reverseTraceFromFabricRoll($barcode->barcodeable),
            default => null,
        };

        if (! $data || ! $barcode->barcodeable) {
            abort(404, 'Reverse trace is only available for bundle or fabric roll codes.');
        }

        return view('production-trace::admin.scan.reverse-trace', $data + ['barcode' => $barcode]);
    }
}
