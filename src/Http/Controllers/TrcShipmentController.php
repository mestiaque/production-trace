<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcShipment;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\ShipmentService;

/**
 * work/prompt2.md §6 Module 14 — Dispatch: shipment header + carton
 * scan-out, balance qty vs order qty, partial shipment support, order
 * closure when shipped_qty >= order_qty (or manual short-close).
 */
class TrcShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_shipment.list');

        $shipments = TrcShipment::query()
            ->with(['planLine.planStyle', 'buyer'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.shipments.index', compact('shipments'));
    }

    public function create(): View
    {
        $this->authorize('trc_shipment.add');

        $planLinesOptions = TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get();

        return view('production-trace::admin.shipments.create', compact('planLinesOptions'));
    }

    public function store(Request $request, ShipmentService $service): RedirectResponse
    {
        $this->authorize('trc_shipment.add');

        $data = $request->validate([
            'plan_line_id' => ['required', 'integer', 'exists:trc_plan_lines,id'],
            'buyer_id' => ['nullable', 'integer'],
            'invoice_no' => ['nullable', 'string', 'max:60'],
            'lc_no' => ['nullable', 'string', 'max:60'],
            'bl_no' => ['nullable', 'string', 'max:60'],
            'ex_factory_date' => ['nullable', 'date'],
            'shipment_date' => ['nullable', 'date'],
            'destination' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string'],
        ]);

        $shipment = $service->createShipment($data, $request->user());

        return redirect()->route('tracing.shipments.show', $shipment)->with('success', "Shipment {$shipment->shipment_no} created.");
    }

    public function show(TrcShipment $shipment): View
    {
        $this->authorize('trc_shipment.view');

        $shipment->load(['planLine.planStyle', 'buyer', 'cartons.carton']);
        $balance = max(0, $shipment->planLine->total_order_qty - $shipment->planLine->shipped_qty);

        return view('production-trace::admin.shipments.show', compact('shipment', 'balance'));
    }

    public function addCarton(TrcShipment $shipment, Request $request, BarcodeService $barcodes, ShipmentService $service): RedirectResponse
    {
        $this->authorize('trc_shipment.add');

        $request->validate(['code' => ['required', 'string', 'max:64']]);

        $barcode = $barcodes->resolve($request->code);
        if (! $barcode || $barcode->type !== 'carton' || ! $barcode->barcodeable) {
            return back()->with('error', "\"{$request->code}\" is not a registered carton code.");
        }

        try {
            $service->addCarton($shipment, $barcode->barcodeable, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Carton {$barcode->code} added to shipment {$shipment->shipment_no}.");
    }

    public function dispatch(TrcShipment $shipment, Request $request, ShipmentService $service): RedirectResponse
    {
        $this->authorize('trc_shipment.add');

        try {
            $service->dispatch($shipment, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Shipment {$shipment->shipment_no} dispatched.");
    }

    public function shortClose(TrcPlanLine $planLine, Request $request, ShipmentService $service): RedirectResponse
    {
        $this->authorize('trc_shipment.approve');

        $request->validate(['reason' => ['required', 'string']]);

        $service->shortClose($planLine, $request->reason, $request->user());

        return back()->with('success', "Plan line {$planLine->po_number} short-closed.");
    }
}
