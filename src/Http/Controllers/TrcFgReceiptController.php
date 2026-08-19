<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcFgReceipt;
use ME\ProductionTrace\Models\TrcLocation;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\FgReceiptService;

/**
 * work/prompt2.md §6 Module 14 — FG Receipt by carton scan into a
 * location/bin.
 */
class TrcFgReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fg_receipt.list');

        $receipts = TrcFgReceipt::query()
            ->withCount('items')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.fg-receipts.index', compact('receipts'));
    }

    public function create(Request $request, FgReceiptService $service): RedirectResponse
    {
        $this->authorize('trc_fg_receipt.add');

        $receipt = $service->createReceipt($request->user());

        return redirect()->route('tracing.fg-receipts.show', $receipt);
    }

    public function show(TrcFgReceipt $receipt): View
    {
        $this->authorize('trc_fg_receipt.view');

        $receipt->load(['items.carton.packingList.planLine.planStyle', 'items.location']);
        $locationsOptions = TrcLocation::query()->orderBy('name')->get();

        return view('production-trace::admin.fg-receipts.show', compact('receipt', 'locationsOptions'));
    }

    public function scan(TrcFgReceipt $receipt, Request $request, BarcodeService $barcodes, FgReceiptService $service): RedirectResponse
    {
        $this->authorize('trc_fg_receipt.add');

        $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'location_id' => ['required', 'integer', 'exists:trc_locations,id'],
        ]);

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'carton' || ! $barcode->barcodeable) {
            return back()->with('error', "\"{$request->code}\" is not a registered carton code.");
        }

        try {
            $service->receiveCarton($receipt, $barcode->barcodeable, (int) $request->location_id, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Carton {$barcode->code} received into FG store.");
    }
}
