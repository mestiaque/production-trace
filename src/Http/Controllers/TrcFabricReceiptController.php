<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ME\ProductionTrace\Http\Requests\TrcFabricReceiptRequest;
use ME\ProductionTrace\Models\TrcFabric;
use ME\ProductionTrace\Models\TrcFabricReceipt;
use ME\ProductionTrace\Models\TrcLocation;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\FabricDocumentNumberService;

class TrcFabricReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('trc_fabric_receipt.list');

        $receipts = TrcFabricReceipt::query()
            ->withCount('items')
            ->when($request->filled('search'), fn ($q) => $q->where('receipt_no', 'like', '%' . $request->search . '%')->orWhere('challan_no', 'like', '%' . $request->search . '%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('production-trace::admin.fabric-receipts.index', compact('receipts'));
    }

    public function create(): View
    {
        $this->authorize('trc_fabric_receipt.add');

        return view('production-trace::admin.fabric-receipts.create', $this->formOptions());
    }

    public function store(TrcFabricReceiptRequest $request, FabricDocumentNumberService $documentNumbers, BarcodeService $barcodes): RedirectResponse
    {
        $data = $request->validated();

        $receipt = DB::transaction(function () use ($data, $documentNumbers, $barcodes) {
            $receipt = TrcFabricReceipt::create([
                'receipt_no' => $documentNumbers->nextReceiptNo(),
                'challan_no' => $data['challan_no'] ?? null,
                'supplier' => $data['supplier'] ?? null,
                'receipt_date' => $data['receipt_date'],
                'remarks' => $data['remarks'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $itemData) {
                $planLine = TrcPlanLine::with('planStyle.plan')->findOrFail($itemData['plan_line_id']);
                $planNo = $planLine->planStyle->plan->plan_no;

                $item = $receipt->items()->create([
                    'plan_line_id' => $itemData['plan_line_id'],
                    'fabric_id' => $itemData['fabric_id'],
                    'lot' => $itemData['lot'] ?? null,
                    'received_qty' => $itemData['received_qty'],
                    'uom' => $itemData['uom'] ?? 'yds',
                    'remarks' => $itemData['remarks'] ?? null,
                ]);

                foreach ($itemData['rolls'] as $rollData) {
                    $code = $documentNumbers->nextRollCode($planNo);

                    $roll = $item->rolls()->create([
                        'plan_line_id' => $itemData['plan_line_id'],
                        'roll_no' => $rollData['roll_no'],
                        'code' => $code,
                        'shade' => $rollData['shade'] ?? null,
                        'batch_lot' => $rollData['batch_lot'] ?? null,
                        'qty' => $rollData['qty'],
                        'uom' => $rollData['uom'] ?? 'yds',
                        'width' => $rollData['width'] ?? null,
                        'gsm' => $rollData['gsm'] ?? null,
                        'location_id' => $rollData['location_id'] ?? null,
                        'qc_status' => 'pending',
                        'balance_qty' => $rollData['qty'],
                        'status' => 'in_store',
                        'created_by' => auth()->id(),
                    ]);

                    $barcodes->issue($roll, $code, 'fabric_roll');
                }
            }

            return $receipt;
        });

        return redirect()->route('tracing.fabric-receipts.show', $receipt)->with('success', "Fabric receipt {$receipt->receipt_no} created successfully.");
    }

    public function show(TrcFabricReceipt $receipt): View
    {
        $this->authorize('trc_fabric_receipt.view');

        $receipt->load(['items.planLine.color', 'items.fabric', 'items.rolls.location', 'items.rolls.inspections']);

        return view('production-trace::admin.fabric-receipts.show', compact('receipt'));
    }

    public function destroy(TrcFabricReceipt $receipt): RedirectResponse
    {
        $this->authorize('trc_fabric_receipt.delete');

        $hasActivity = $receipt->items()
            ->whereHas('rolls', fn ($q) => $q->where('qc_status', '!=', 'pending')->orWhere('status', '!=', 'in_store'))
            ->exists();

        if ($hasActivity) {
            return back()->with('error', 'This receipt has rolls already inspected or issued and cannot be deleted.');
        }

        $receipt->delete();

        return redirect()->route('tracing.fabric-receipts.index')->with('success', 'Fabric receipt deleted successfully.');
    }

    private function formOptions(): array
    {
        return [
            'planLinesOptions' => TrcPlanLine::query()->with('planStyle', 'color')->orderByDesc('id')->limit(200)->get(),
            'fabricsOptions' => TrcFabric::query()->active()->orderBy('fabric_code')->get(),
            'locationsOptions' => TrcLocation::query()->active()->with('warehouse')->orderBy('name')->get(),
        ];
    }
}
