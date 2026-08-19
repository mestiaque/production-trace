<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcSewingInput;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\SewingInputService;

/**
 * work/prompt2.md §6 Module 06 Screen A — Bundle Input Scan. The station is
 * bound to one line for the session (selected once, carried across scans
 * via the query string) and the operator card stays "current" the same
 * way until re-scanned.
 */
class TrcSewingInputController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_sewing_input.add');

        $linesOptions = TrcLine::query()->active()->orderBy('name')->get();
        $lineId = $request->query('line_id');

        $todaysInputs = $lineId
            ? TrcSewingInput::with(['bundle.part', 'bundle.size', 'planLine.planStyle'])
                ->where('line_id', $lineId)
                ->whereDate('input_date', now()->toDateString())
                ->latest('id')
                ->limit(30)
                ->get()
            : collect();

        return view('production-trace::admin.sewing-inputs.index', [
            'linesOptions' => $linesOptions,
            'lineId' => $lineId,
            'operatorCode' => $request->query('operator_code'),
            'todaysInputs' => $todaysInputs,
        ]);
    }

    public function store(Request $request, BarcodeService $barcodes, SewingInputService $sewingInputs): RedirectResponse
    {
        $this->authorize('trc_sewing_input.add');

        $request->validate([
            'line_id' => ['required', 'integer', 'exists:trc_lines,id'],
            'operator_code' => ['required', 'string', 'max:64'],
            'bundle_code' => ['required', 'string', 'max:64'],
        ]);

        $back = redirect()->route('tracing.sewing-inputs.index', ['line_id' => $request->line_id, 'operator_code' => $request->operator_code]);

        $operatorBarcode = $barcodes->resolve($request->operator_code);
        if (! $operatorBarcode || $operatorBarcode->type !== 'operator' || ! $operatorBarcode->barcodeable) {
            return $back->with('error', "\"{$request->operator_code}\" is not a registered operator card.");
        }

        $bundleBarcode = $barcodes->resolve($request->bundle_code);
        if (! $bundleBarcode || $bundleBarcode->type !== 'bundle' || ! $bundleBarcode->barcodeable) {
            return $back->with('error', "\"{$request->bundle_code}\" is not a registered bundle code.");
        }

        $line = TrcLine::findOrFail($request->line_id);

        try {
            $sewingInputs->scanIn($bundleBarcode->barcodeable, $line, $operatorBarcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', "Bundle {$bundleBarcode->code} input to sewing on {$line->name}.");
    }
}
