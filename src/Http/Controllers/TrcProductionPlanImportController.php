<?php

namespace ME\ProductionTrace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use ME\Merchandising\Models\Buyer;
use ME\Merchandising\Models\Color;
use ME\ProductionTrace\Imports\TrcPlanImport;
use ME\ProductionTrace\Models\TrcFabric;
use ME\ProductionTrace\Models\TrcProduct;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Models\TrcSeason;
use ME\ProductionTrace\Models\TrcSizeGroup;
use ME\ProductionTrace\Services\PlanBuilderService;
use ME\ProductionTrace\Services\PlanNumberService;

class TrcProductionPlanImportController extends Controller
{
    private const SESSION_KEY = 'trc_plan_import_parsed';

    public function create(): View
    {
        $this->authorize('trc_production_plan_import.add');

        return view('production-trace::admin.production-plans.import', [
            'buyersOptions' => Buyer::query()->active()->orderBy('name')->get(),
            'productsOptions' => TrcProduct::query()->active()->orderBy('name')->get(),
            'seasonsOptions' => TrcSeason::query()->active()->orderBy('year', 'desc')->get(),
            'sizeGroupsOptions' => TrcSizeGroup::query()->active()->with('items.size')->orderBy('name')->get(),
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
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
        ]);

        $sizeGroup = TrcSizeGroup::with('items.size')->findOrFail($request->size_group_id);
        $sizeColumns = $sizeGroup->items->mapWithKeys(fn ($item) => [
            Str::slug($item->size->name ?? '', '_') => $item->size_id,
        ]);

        $rows = (new TrcPlanImport())->toCollection($request->file('file'))->first() ?? collect();

        $colorsByName = Color::query()->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtolower($name) => $id]);
        $fabricsByCode = TrcFabric::query()->pluck('id', 'fabric_code')->mapWithKeys(fn ($id, $code) => [strtolower((string) $code) => $id]);

        $dateFields = [
            'sample_send_date', 'pp_meeting_date', 'plan_cut_date', 'plan_cut_close_date', 'sewing_start_date',
            'sewing_close_date', 'finishing_start_date', 'finishing_close_date', 'fri_date', 'shipment_date',
        ];

        $styles = [];
        $errors = [];

        foreach ($rows as $i => $rawRow) {
            $rowNo = $i + 2; // 0-index + heading row
            $row = collect($rawRow)->mapWithKeys(fn ($v, $k) => [strtolower(trim((string) $k)) => is_string($v) ? trim($v) : $v]);

            $styleName = $row->get('style_name');
            $poNumber = $row->get('po_number');
            if (! $styleName || ! $poNumber) {
                $errors[] = "Row {$rowNo}: style_name and po_number are required — skipped.";
                continue;
            }

            $colorName = strtolower((string) $row->get('color_name'));
            $colorId = $colorsByName->get($colorName);
            if (! $colorId) {
                $errors[] = "Row {$rowNo}: color '{$row->get('color_name')}' not found in Colors master — skipped.";
                continue;
            }

            $sizes = [];
            foreach ($sizeColumns as $columnKey => $sizeId) {
                $qty = (int) ($row->get($columnKey) ?? 0);
                if ($qty > 0) {
                    $sizes[$sizeId] = $qty;
                }
            }
            if (empty($sizes)) {
                $errors[] = "Row {$rowNo}: no size quantity given — skipped.";
                continue;
            }

            $styleKey = strtolower($styleName . '|' . ($row->get('style_no') ?? ''));
            $styles[$styleKey] ??= [
                'style_name' => $styleName,
                'style_no' => $row->get('style_no'),
                'styling_confirmed' => 'no',
                'lines' => [],
            ];

            $lineData = [
                'po_number' => $poNumber,
                'color_id' => $colorId,
                'fabric_id' => $fabricsByCode->get(strtolower((string) $row->get('fabric_code'))),
                'fabric_code' => $row->get('fabric_code'),
                'sample_rcv_status' => in_array(strtolower((string) $row->get('sample_rcv_status')), ['yes', 'y', '1'], true) ? 'yes' : 'no',
                'trim_card_rcv_status' => in_array(strtolower((string) $row->get('trim_card_rcv_status')), ['yes', 'y', '1'], true) ? 'yes' : 'no',
                'remarks' => $row->get('remarks'),
                'sizes' => $sizes,
            ];
            foreach ($dateFields as $field) {
                $lineData[$field] = $this->parseDate($row->get($field));
            }

            $styles[$styleKey]['lines'][] = $lineData;
        }

        if (empty($styles) && empty($errors)) {
            $errors[] = 'No rows found in the uploaded file.';
        }

        $header = $request->only(['buyer_id', 'product_id', 'season_id', 'size_group_id', 'up_date', 'order_ref']);
        $parsed = ['header' => $header, 'styles' => array_values($styles), 'errors' => $errors];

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
            return redirect()->route('tracing.production-plans.import.create')->with('error', 'Nothing to import — please upload a file again.');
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

    private function parseDate($val): ?string
    {
        if (! $val) {
            return null;
        }

        try {
            if (is_numeric($val)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val)->format('Y-m-d');
            }

            return \Illuminate\Support\Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
