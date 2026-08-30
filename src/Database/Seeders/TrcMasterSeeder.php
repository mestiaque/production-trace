<?php

namespace ME\ProductionTrace\Database\Seeders;

use Illuminate\Database\Seeder;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcPart;
use ME\ProductionTrace\Models\TrcWorkflowStage;

/**
 * Seeds the P1 reference data required before any transactional module can
 * be demoed: the 12 garment parts, the canonical workflow stage list, and a
 * starter defect-type set per stage (work/prompt2.md §13).
 */
class TrcMasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedParts();
        $this->seedWorkflowStages();
        $this->seedDefectTypes();
    }

    private function seedParts(): void
    {
        $parts = [
            ['code' => 'FRT', 'name' => 'Front'],
            ['code' => 'BCK', 'name' => 'Back'],
            ['code' => 'SLL', 'name' => 'Sleeve Left'],
            ['code' => 'SLR', 'name' => 'Sleeve Right'],
            ['code' => 'COL', 'name' => 'Collar'],
            ['code' => 'CLB', 'name' => 'Collar Band'],
            ['code' => 'CUF', 'name' => 'Cuff'],
            ['code' => 'YOK', 'name' => 'Yoke'],
            ['code' => 'PLK', 'name' => 'Placket'],
            ['code' => 'PKT', 'name' => 'Pocket'],
            ['code' => 'FAC', 'name' => 'Facing'],
            ['code' => 'INT', 'name' => 'Interlining'],
        ];

        foreach ($parts as $i => $part) {
            TrcPart::query()->firstOrCreate(
                ['code' => $part['code']],
                ['name' => $part['name'], 'sort_order' => $i + 1, 'is_active' => true]
            );
        }
    }

    private function seedWorkflowStages(): void
    {
        $stages = [
            ['code' => 'cutting', 'name' => 'Cutting', 'applies_to' => 'bundle'],
            ['code' => 'cutting_qc', 'name' => 'Cutting QC', 'applies_to' => 'bundle'],
            ['code' => 'embroidery', 'name' => 'Embroidery', 'applies_to' => 'bundle', 'is_optional' => true],
            ['code' => 'embroidery_qc', 'name' => 'Embroidery QC', 'applies_to' => 'bundle', 'is_optional' => true],
            ['code' => 'print_part', 'name' => 'Print — Part Level', 'applies_to' => 'bundle', 'is_optional' => true],
            ['code' => 'print_part_qc', 'name' => 'Print QC — Part Level', 'applies_to' => 'bundle', 'is_optional' => true],
            ['code' => 'sewing', 'name' => 'Sewing / Assembly', 'applies_to' => 'garment'],
            ['code' => 'sewing_qc', 'name' => 'Sewing QC (Inline + Endline)', 'applies_to' => 'garment'],
            ['code' => 'washing', 'name' => 'Washing', 'applies_to' => 'garment', 'is_optional' => true],
            ['code' => 'washing_qc', 'name' => 'Washing QC', 'applies_to' => 'garment', 'is_optional' => true],
            // Codes must match TrcGarmentUnit::current_stage exactly (set by
            // GarmentProcessJobService/GarmentProcessQcService as 'printing'
            // / 'printing_qc') — StageGateService resolves routing by
            // comparing these codes against that live column.
            ['code' => 'printing', 'name' => 'Print — Garment Level', 'applies_to' => 'garment', 'is_optional' => true],
            ['code' => 'printing_qc', 'name' => 'Print QC — Garment Level', 'applies_to' => 'garment', 'is_optional' => true],
            ['code' => 'finishing', 'name' => 'Finishing', 'applies_to' => 'garment'],
            ['code' => 'internal_final_qc', 'name' => 'Internal Final QC (AQL)', 'applies_to' => 'garment'],
            ['code' => 'buyer_qc', 'name' => 'Buyer Final QC / Inspection', 'applies_to' => 'garment'],
            ['code' => 'buyer_approval', 'name' => 'Buyer Final Approval / Release', 'applies_to' => 'garment'],
            ['code' => 'packing', 'name' => 'Packing', 'applies_to' => 'garment'],
            ['code' => 'fg_store', 'name' => 'Finished Goods Store', 'applies_to' => 'garment'],
            ['code' => 'dispatch', 'name' => 'Dispatch / Shipment', 'applies_to' => 'garment'],
        ];

        foreach ($stages as $i => $stage) {
            TrcWorkflowStage::query()->firstOrCreate(
                ['code' => $stage['code']],
                [
                    'name' => $stage['name'],
                    'sequence' => $i + 1,
                    'is_optional' => $stage['is_optional'] ?? false,
                    'applies_to' => $stage['applies_to'],
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedDefectTypes(): void
    {
        $defects = [
            'fabric' => ['Hole', 'Slub', 'Shade Variation', 'Stain'],
            'cutting' => ['Miscut', 'Wrong Size', 'Notch Missing'],
            'embroidery' => ['Wrong Placement', 'Thread Break', 'Puckering'],
            'sewing' => ['Broken Stitch', 'Skip Stitch', 'Open Seam', 'Uneven Hem', 'Measurement Out', 'Puckering', 'Wrong Thread'],
            'wash' => ['Shade Variation', 'Stain', 'Shrinkage Out'],
            'print' => ['Cracking', 'Off Placement', 'Poor Adhesion'],
            'finishing' => ['Thread Out', 'Spot', 'Poor Press', 'Wrong Label'],
            'final' => ['Measurement', 'Workmanship', 'Packing Error'],
        ];

        foreach ($defects as $stage => $names) {
            foreach ($names as $name) {
                $code = strtoupper($stage) . '-' . strtoupper(str_replace(' ', '_', $name));
                TrcDefectType::query()->firstOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'stage' => $stage, 'severity' => 'minor', 'is_active' => true]
                );
            }
        }
    }
}
