<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\CartonService;

/**
 * work/prompt2.md §6 Module 13 Screen 2 — Carton Packing Station.
 */
class TrcCartonController extends Controller
{
    public function show(TrcCarton $carton): View
    {
        $this->authorize('trc_carton.view');

        $carton->load(['packingList.planLine.planStyle', 'items.size', 'garmentUnits.garmentUnit.planLineSize.size']);

        return view('production-trace::admin.cartons.show', compact('carton'));
    }

    public function scan(TrcCarton $carton, Request $request, BarcodeService $barcodes, CartonService $cartons): RedirectResponse
    {
        $this->authorize('trc_carton.add');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'garment' || ! $barcode->barcodeable) {
            return back()->with('error', "\"{$request->code}\" is not a registered garment piece code.");
        }

        try {
            $cartons->scanGarmentIntoCarton($carton, $barcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Piece {$barcode->code} packed into {$carton->code}.");
    }

    public function close(TrcCarton $carton, Request $request, CartonService $cartons): RedirectResponse
    {
        $this->authorize('trc_carton.add');

        $request->validate([
            'gross_weight' => ['nullable', 'numeric', 'min:0'],
            'net_weight' => ['nullable', 'numeric', 'min:0'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $cartons->closeCarton($carton, $request->only(['gross_weight', 'net_weight', 'length', 'width', 'height']), $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('tracing.packing-lists.show', $carton->packing_list_id)->with('success', "Carton {$carton->code} closed.");
    }

    public function reopen(TrcCarton $carton, Request $request, CartonService $cartons): RedirectResponse
    {
        $this->authorize('trc_carton.approve');

        try {
            $cartons->reopenCarton($carton, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Carton {$carton->code} reopened (logged).");
    }
}
