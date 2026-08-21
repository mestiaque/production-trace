<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ME\MerchandisingTrace\Models\Buyer;
use ME\MerchandisingTrace\Models\Order;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcProduct;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Models\TrcSeason;
use ME\ProductionTrace\Models\TrcSizeGroup;
use ME\ProductionTrace\Services\PlanBuilderService;
use ME\ProductionTrace\Services\PlanNumberService;

class TrcProductionPlanImportController extends Controller
{
    private const SESSION_KEY = 'trc_plan_import_parsed';

    public function create(Request $request): View
    {
        $this->authorize('trc_production_plan_import.add');

        $ordersOptions = collect();
        if ($request->filled('buyer_id')) {
            $alreadyImported = TrcPlanLine::query()->whereNotNull('merch_order_id')->pluck('merch_order_id');

            $ordersOptions = Order::query()
                ->with(['style', 'items.color', 'items.size'])
                ->where('buyer_id', $request->integer('buyer_id'))
                ->whereNotIn('id', $alreadyImported)
                ->orderByDesc('id')
                ->get();
        }

        return view('production-trace::admin.production-plans.import', [
            'buyersOptions' => Buyer::query()->active()->orderBy('name')->get(),
            'productsOptions' => TrcProduct::query()->active()->orderBy('name')->get(),
            'seasonsOptions' => TrcSeason::query()->active()->orderBy('year', 'desc')->get(),
            'sizeGroupsOptions' => TrcSizeGroup::query()->active()->orderBy('name')->get(),
            'ordersOptions' => $ordersOptions,
            'selectedBuyerId' => $request->integer('buyer_id') ?: null,
        ]);
    }

    public function preview(Request $request): View
    {
        $this->authorize('trc_production_plan_import.add');

        $request->validate([
            'buyer_id' => ['required', 'integer', 'exists:mer_buyers,id'],
            'product_id' => ['required', 'integer', 'exists:trc_products,id'],
            'season_id' => ['nullable', 'integer', 'exists:trc_seasons,id'],
            'size_group_id' => ['required', 'integer', 'exists:trc_size_groups,id'],
            'up_date' => ['required', 'date'],
            'order_ref' => ['nullable', 'string', 'max:150'],
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'exists:mer_orders,id'],
        ]);

        $orders = Order::query()
            ->with(['style', 'items.color', 'items.size'])
            ->whereIn('id', $request->input('order_ids'))
            ->get();

        $styles = [];
        $errors = [];

        foreach ($orders as $order) {
            if ($order->items->isEmpty()) {
                $errors[] = "PO {$order->po_number}: has no color/size breakdown in Merchandising — skipped.";
                continue;
            }

            $styleKey = $order->style_id ?? ('desc:' . strtolower((string) $order->description));
            $styles[$styleKey] ??= [
                'style_id' => $order->style_id,
                'style_name' => $order->style->name ?? $order->description ?? "PO {$order->po_number}",
                'style_no' => $order->style->style_no ?? null,
                'styling_confirmed' => 'no',
                'lines' => [],
            ];

            $itemsByColor = $order->items->groupBy('color_id');
            foreach ($itemsByColor as $colorId => $items) {
                if (! $colorId) {
                    $errors[] = "PO {$order->po_number}: some size lines have no color set in Merchandising — skipped.";
                    continue;
                }

                $sizes = [];
                foreach ($items as $item) {
                    if ($item->size_id && $item->qty > 0) {
                        $sizes[$item->size_id] = ($sizes[$item->size_id] ?? 0) + $item->qty;
                    }
                }
                if (empty($sizes)) {
                    continue;
                }

                $styles[$styleKey]['lines'][] = [
                    'po_number' => $order->po_number,
                    'merch_order_id' => $order->id,
                    'color_id' => $colorId,
                    'fabric_id' => null,
                    'fabric_code' => null,
                    'sample_rcv_status' => 'no',
                    'trim_card_rcv_status' => 'no',
                    'remarks' => $order->remarks,
                    'shipment_date' => $order->delivery_date?->format('Y-m-d'),
                    'sizes' => $sizes,
                ];
            }
        }

        // Drop styles left with no lines (all their POs/colors were skipped above).
        $styles = array_values(array_filter($styles, fn ($s) => ! empty($s['lines'])));

        if (empty($styles) && empty($errors)) {
            $errors[] = 'No orders found to import.';
        }

        $header = $request->only(['buyer_id', 'product_id', 'season_id', 'size_group_id', 'up_date', 'order_ref']);
        $parsed = ['header' => $header, 'styles' => $styles, 'errors' => $errors];

        session([self::SESSION_KEY => $parsed]);

        return view('production-trace::admin.production-plans.import-preview', [
            'parsed' => $parsed,
            'buyerName' => Buyer::find($header['buyer_id'])?->name,
            'productName' => TrcProduct::find($header['product_id'])?->name,
        ]);
    }

    public function commit(PlanNumberService $planNumbers, PlanBuilderService $planBuilder): RedirectResponse
    {
        $this->authorize('trc_production_plan_import.add');

        $parsed = session(self::SESSION_KEY);
        if (! $parsed || empty($parsed['styles'])) {
            return redirect()->route('tracing.production-plans.import.create')->with('error', 'Nothing to import — please select POs again.');
        }

        $plan = DB::transaction(function () use ($parsed, $planNumbers, $planBuilder) {
            $plan = TrcProductionPlan::create([
                'plan_no' => $planNumbers->next(),
                'buyer_id' => $parsed['header']['buyer_id'],
                'product_id' => $parsed['header']['product_id'],
                'season_id' => $parsed['header']['season_id'] ?? null,
                'size_group_id' => $parsed['header']['size_group_id'],
                'up_date' => $parsed['header']['up_date'],
                'order_ref' => $parsed['header']['order_ref'] ?? null,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            $planBuilder->saveStyles($plan, $parsed['styles']);

            return $plan;
        });

        session()->forget(self::SESSION_KEY);

        return redirect()->route('tracing.production-plans.show', $plan)->with('success', "Plan {$plan->plan_no} imported successfully.");
    }
}
