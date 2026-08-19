<?php

namespace ME\ProductionTrace\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use ME\ProductionTrace\Models\TrcFabricRoll;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Services\BarcodeService;
use Picqer\Barcode\BarcodeGeneratorPNG;

/**
 * DomPDF label rendering for every entity that has real data (garment piece
 * and fabric roll from P2/P4, operator card from P1) — bundle/carton labels
 * arrive with P5/P13, reusing this same barcode/PDF plumbing.
 */
class TrcLabelController extends Controller
{
    private const MAX_GARMENT_LABELS = 500;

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
