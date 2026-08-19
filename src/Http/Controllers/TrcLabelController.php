<?php

namespace ME\ProductionTrace\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcFabricRoll;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Services\BarcodeService;
use Picqer\Barcode\BarcodeGeneratorPNG;

/**
 * DomPDF label rendering for every entity that has real data (garment piece,
 * fabric roll, bundle from P2/P4/P5, operator card from P1) — carton labels
 * arrive with P13, reusing this same barcode/PDF plumbing.
 */
class TrcLabelController extends Controller
{
    private const MAX_GARMENT_LABELS = 500;
    private const MAX_BUNDLE_LABELS = 500;

    public function fabricRoll(TrcFabricRoll $roll, BarcodeService $barcodes): Response
    {
        $this->authorize('trc_fabric_receipt.view');

        $roll->load(['receiptItem.fabric', 'planLine.color', 'planLine.planStyle.plan']);

        $barcode = $barcodes->resolve($roll->code);
        if (! $barcode) {
            abort(404, 'This roll has no active barcode — it may have been rejected and voided.');
        }

        $barcodes->reprint($barcode, auth()->user(), 1, 'Fabric roll label print');

        $png = base64_encode((new BarcodeGeneratorPNG())->getBarcode($roll->code, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 60));

        $pdf = Pdf::loadView('production-trace::admin.labels.fabric-roll', [
            'roll' => $roll,
            'barcodePng' => $png,
        ])->setPaper([0, 0, 283.5, 141.7]); // 100x50mm in points

        return $pdf->stream("fabric-roll-{$roll->roll_no}.pdf");
    }

    public function bundle(TrcBundle $bundle, BarcodeService $barcodes): Response
    {
        $this->authorize('trc_cutting.view');

        $bundle->load(['part', 'size', 'color', 'cutting', 'planLine']);

        $barcode = $barcodes->resolve($bundle->code);
        if (! $barcode) {
            abort(404, 'This bundle has no active barcode.');
        }

        $barcodes->reprint($barcode, auth()->user(), 1, 'Bundle label print');

        $png = base64_encode((new BarcodeGeneratorPNG())->getBarcode($bundle->code, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 40));

        $pdf = Pdf::loadView('production-trace::admin.labels.bundle', [
            'bundle' => $bundle,
            'barcodePng' => $png,
        ])->setPaper([0, 0, 141.7, 70.9]); // 50x25mm in points

        return $pdf->stream("bundle-{$bundle->bundle_no}.pdf");
    }

    public function cuttingBundleLabels(TrcCutting $cutting, BarcodeService $barcodes): Response
    {
        $this->authorize('trc_cutting.view');

        $bundles = $cutting->bundles()->with(['part', 'size', 'color', 'planLine'])->orderBy('id')->limit(self::MAX_BUNDLE_LABELS)->get();

        $generator = new BarcodeGeneratorPNG();
        $labels = $bundles->map(function ($bundle) use ($generator, $barcodes) {
            if ($barcode = $barcodes->resolve($bundle->code)) {
                $barcodes->reprint($barcode, auth()->user(), 1, 'Bundle label sheet print');
            }

            return [
                'code' => $bundle->code,
                'part' => $bundle->part->name ?? '-',
                'size' => $bundle->size->name ?? '-',
                'color' => $bundle->color->name ?? '-',
                'qty' => $bundle->bundle_qty,
                'png' => base64_encode($generator->getBarcode($bundle->code, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 40)),
            ];
        });

        $pdf = Pdf::loadView('production-trace::admin.labels.bundle-sheet', [
            'cutting' => $cutting,
            'labels' => $labels,
        ])->setPaper('a4');

        return $pdf->stream("bundle-labels-{$cutting->cut_no}.pdf");
    }

    public function carton(TrcCarton $carton, BarcodeService $barcodes): Response
    {
        $this->authorize('trc_carton.view');

        $carton->load(['packingList.planLine.planStyle', 'packingList.planLine.color', 'packingList.buyer', 'items.size']);

        $barcode = $barcodes->resolve($carton->code);
        if (! $barcode) {
            abort(404, 'This carton has no active barcode.');
        }

        $barcodes->reprint($barcode, auth()->user(), 1, 'Carton label print');

        $png = base64_encode((new BarcodeGeneratorPNG())->getBarcode($carton->code, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 60));

        $pdf = Pdf::loadView('production-trace::admin.labels.carton', [
            'carton' => $carton,
            'barcodePng' => $png,
        ])->setPaper([0, 0, 283.5, 141.7]); // 100x50mm in points

        return $pdf->stream("carton-{$carton->code}.pdf");
    }

    public function operatorCard(TrcOperator $operator, BarcodeService $barcodes): Response
    {
        $this->authorize('trc_operator.view');

        $barcode = $barcodes->resolve('OP-' . $operator->card_no)
            ?? $barcodes->issue($operator, 'OP-' . $operator->card_no, 'operator');

        $barcodes->reprint($barcode, auth()->user(), 1, 'Operator card print');

        $png = base64_encode((new BarcodeGeneratorPNG())->getBarcode($barcode->code, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 60));

        $pdf = Pdf::loadView('production-trace::admin.labels.operator-card', [
            'operator' => $operator,
            'code' => $barcode->code,
            'barcodePng' => $png,
        ])->setPaper([0, 0, 242.6, 153.1]); // 85.6x54mm in points (1mm = 2.8346pt)

        return $pdf->stream("operator-card-{$operator->card_no}.pdf");
    }

    public function garmentLabels(TrcProductionPlan $plan, Request $request, BarcodeService $barcodes): Response
    {
        $this->authorize('trc_production_plan.view');

        $query = TrcGarmentUnit::query()
            ->whereIn('plan_line_size_id', $plan->styles()
                ->join('trc_plan_lines', 'trc_plan_lines.plan_style_id', '=', 'trc_plan_styles.id')
                ->join('trc_plan_line_sizes', 'trc_plan_line_sizes.plan_line_id', '=', 'trc_plan_lines.id')
                ->pluck('trc_plan_line_sizes.id'))
            ->with(['planLineSize.size', 'planLineSize.planLine.color', 'planLineSize.planLine.planStyle']);

        if ($request->filled('plan_line_size_id')) {
            $query->where('plan_line_size_id', $request->plan_line_size_id);
        }

        $total = (clone $query)->count();
        if ($total > self::MAX_GARMENT_LABELS && ! $request->filled('plan_line_size_id')) {
            abort(422, "This plan has {$total} pieces — filter by a specific size line (?plan_line_size_id=) to print in batches of " . self::MAX_GARMENT_LABELS . ' or fewer.');
        }

        $units = $query->orderBy('id')->limit(self::MAX_GARMENT_LABELS)->get();

        $generator = new BarcodeGeneratorPNG();
        $labels = $units->map(function ($unit) use ($generator) {
            return [
                'code' => $unit->code,
                'style' => $unit->planLineSize->planLine->planStyle->style_name ?? '-',
                'color' => $unit->planLineSize->planLine->color->name ?? '-',
                'size' => $unit->planLineSize->size->name ?? '-',
                'png' => base64_encode($generator->getBarcode($unit->code, BarcodeGeneratorPNG::TYPE_CODE_128, 2, 40)),
            ];
        });

        if ($units->isNotEmpty()) {
            $barcodeRows = \ME\ProductionTrace\Models\TrcBarcode::query()
                ->where('type', 'garment')
                ->whereIn('barcodeable_id', $units->pluck('id'))
                ->get()
                ->keyBy('barcodeable_id');

            foreach ($units as $unit) {
                if ($barcode = $barcodeRows->get($unit->id)) {
                    $barcodes->reprint($barcode, auth()->user(), 1, 'Garment label sheet print');
                }
            }
        }

        $pdf = Pdf::loadView('production-trace::admin.labels.garment-labels', [
            'plan' => $plan,
            'labels' => $labels,
        ])->setPaper('a4');

        return $pdf->stream("garment-labels-{$plan->plan_no}.pdf");
    }
}
