<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\SewingOutputService;

/**
 * work/prompt2.md §6 Module 06 Screen B — the operator scans the
 * pre-generated garment piece barcode to register it as sewn.
 */
class TrcSewingOutputController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_sewing_output.add');

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();

        return view('production-trace::admin.sewing-outputs.index', [
            'linesOptions' => $linesOptions,
            'lineId' => $request->query('line_id'),
            'operatorCode' => $request->query('operator_code'),
        ]);
    }

    public function store(Request $request, BarcodeService $barcodes, SewingOutputService $sewingOutputs): RedirectResponse
    {
        $this->authorize('trc_sewing_output.add');

        $request->validate([
            'line_id' => ['required', 'integer', 'exists:trc_lines,id'],
            'operator_code' => ['required', 'string', 'max:64'],
            'garment_code' => ['required', 'string', 'max:64'],
        ]);

        $back = redirect()->route('tracing.sewing-outputs.index', ['line_id' => $request->line_id, 'operator_code' => $request->operator_code]);

        $operatorBarcode = $barcodes->resolve($request->operator_code);
        if (! $operatorBarcode || $operatorBarcode->type !== 'operator' || ! $operatorBarcode->barcodeable) {
            return $back->with('error', "\"{$request->operator_code}\" is not a registered operator card.");
        }

        $garmentBarcode = $barcodes->resolve($request->garment_code);
        if (! $garmentBarcode || $garmentBarcode->type !== 'garment' || ! $garmentBarcode->barcodeable) {
            return $back->with('error', "\"{$request->garment_code}\" is not a registered garment piece code.");
        }

        $line = TrcLine::findOrFail($request->line_id);

        try {
            $sewingOutputs->scanOut($garmentBarcode->barcodeable, $line, $operatorBarcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', "Piece {$garmentBarcode->code} registered as sewn on {$line->name}.");
    }
}
