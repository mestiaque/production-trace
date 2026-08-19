<?php

namespace ME\ProductionTrace\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcPlanLineSize;
use ME\ProductionTrace\Models\TrcStylePart;

/**
 * work/prompt2.md §6 Module 03 business rules:
 * - Cutting cannot be entered before fabric is issued against the plan line
 *   (configurable strict mode — production-trace.cutting_requires_fabric_issue).
 * - cut_qty cannot exceed required_qty x (1 + tolerance%) without approve
 *   permission (production-trace.cutting_extra_tolerance_percent, default 3%).
 * - required_qty = plan_line_sizes.order_qty x style_parts.qty_per_garment.
 */
class CuttingService
{
    public function __construct(
        private readonly CuttingDocumentNumberService $documentNumbers,
    ) {
    }

    /**
     * @param array $data ['plan_line_id','cut_date','table_no','lay_no','marker_length',
     *   'layer_qty','fabric_issue_id','remarks', 'items' => [['part_id','size_id','cut_qty'], ...]]
     */
    public function create(array $data, User $user, bool $canApproveExtra): TrcCutting
    {
        return DB::transaction(function () use ($data, $user, $canApproveExtra) {
            $planLine = TrcPlanLine::with('planStyle')->findOrFail($data['plan_line_id']);

            if (config('production-trace.cutting_requires_fabric_issue', true) && empty($data['fabric_issue_id'])) {
                throw new \RuntimeException('Fabric must be issued to this plan line before cutting can be entered — see Fabric → Issue to Cutting.');
            }

            $cutting = TrcCutting::create([
                'cut_no' => $this->documentNumbers->nextCutNo(),
                'plan_line_id' => $planLine->id,
                'cut_date' => $data['cut_date'],
                'table_no' => $data['table_no'] ?? null,
                'lay_no' => $data['lay_no'] ?? null,
                'marker_length' => $data['marker_length'] ?? null,
                'layer_qty' => $data['layer_qty'] ?? null,
                'fabric_issue_id' => $data['fabric_issue_id'] ?? null,
                'cut_by' => $user->id,
                'status' => 'open',
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $user->id,
            ]);

            $tolerance = ((float) config('production-trace.cutting_extra_tolerance_percent', 3)) / 100;

            foreach ($data['items'] as $itemData) {
                $cutQty = (int) ($itemData['cut_qty'] ?? 0);
                if ($cutQty <= 0) {
                    continue;
                }

                $requiredQty = $this->requiredQty($planLine, (int) $itemData['part_id'], (int) $itemData['size_id']);

                if ($requiredQty > 0 && $cutQty > $requiredQty * (1 + $tolerance) && ! $canApproveExtra) {
                    throw new \RuntimeException("Part/size over-cut beyond the " . config('production-trace.cutting_extra_tolerance_percent', 3) . "% tolerance (required {$requiredQty}, cut {$cutQty}) — needs approve permission.");
                }

                $cutting->items()->create([
                    'part_id' => $itemData['part_id'],
                    'size_id' => $itemData['size_id'],
                    'required_qty' => $requiredQty,
                    'cut_qty' => $cutQty,
                    'extra_qty' => max(0, $cutQty - $requiredQty),
                ]);
            }

            return $cutting;
        });
    }

    public function requiredQty(TrcPlanLine $planLine, int $partId, int $sizeId): int
    {
        $orderQty = (int) TrcPlanLineSize::where('plan_line_id', $planLine->id)->where('size_id', $sizeId)->value('order_qty');

        $qtyPerGarment = $planLine->planStyle->style_id
            ? (int) TrcStylePart::where('style_id', $planLine->planStyle->style_id)->where('part_id', $partId)->value('qty_per_garment')
            : 0;
        $qtyPerGarment = $qtyPerGarment ?: 1;

        return $orderQty * $qtyPerGarment;
    }
}
