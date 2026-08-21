<?php

namespace ME\ProductionTrace\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use ME\MerchandisingTrace\Models\Buyer;
use ME\MerchandisingTrace\Models\Color;
use ME\MerchandisingTrace\Models\Size;
use ME\MerchandisingTrace\Models\Style;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcBundleQcInspection;
use ME\ProductionTrace\Models\TrcCarton;
use ME\ProductionTrace\Models\TrcCutting;
use ME\ProductionTrace\Models\TrcDailyTarget;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcDepartment;
use ME\ProductionTrace\Models\TrcFabric;
use ME\ProductionTrace\Models\TrcFabricReceipt;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcLocation;
use ME\ProductionTrace\Models\TrcMachine;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcPart;
use ME\ProductionTrace\Models\TrcPlanLine;
use ME\ProductionTrace\Models\TrcProduct;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Models\TrcSeason;
use ME\ProductionTrace\Models\TrcSizeGroup;
use ME\ProductionTrace\Models\TrcStylePart;
use ME\ProductionTrace\Models\TrcTrim;
use ME\ProductionTrace\Models\TrcVendor;
use ME\ProductionTrace\Models\TrcWarehouse;
use ME\ProductionTrace\Services\AqlLookupService;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\BuyerApprovalService;
use ME\ProductionTrace\Services\BuyerInspectionService;
use ME\ProductionTrace\Services\BundleGenerationService;
use ME\ProductionTrace\Services\BundleQcService;
use ME\ProductionTrace\Services\CartonService;
use ME\ProductionTrace\Services\CuttingService;
use ME\ProductionTrace\Services\FabricDocumentNumberService;
use ME\ProductionTrace\Services\FabricInspectionService;
use ME\ProductionTrace\Services\FabricIssueService;
use ME\ProductionTrace\Services\FgReceiptService;
use ME\ProductionTrace\Services\FinishingService;
use ME\ProductionTrace\Services\GarmentProcessJobService;
use ME\ProductionTrace\Services\GarmentProcessQcService;
use ME\ProductionTrace\Services\InternalFinalQcService;
use ME\ProductionTrace\Services\OperatorLineAssignmentService;
use ME\ProductionTrace\Services\PackingListService;
use ME\ProductionTrace\Services\PartProcessJobService;
use ME\ProductionTrace\Services\PartProcessQcService;
use ME\ProductionTrace\Services\PlanBuilderService;
use ME\ProductionTrace\Services\PlanConfirmService;
use ME\ProductionTrace\Services\PlanNumberService;
use ME\ProductionTrace\Services\ReplacementCuttingService;
use ME\ProductionTrace\Services\SewingInputService;
use ME\ProductionTrace\Services\SewingOutputService;
use ME\ProductionTrace\Services\SewingQcService;
use ME\ProductionTrace\Services\ShipmentService;

/**
 * work/prompt2.md §13 SEED DATA — "so the whole flow can be demonstrated
 * end-to-end immediately after migrate --seed". Runs the real services
 * (not raw inserts) through every phase P1-P16 for two PO/color lines,
 * deliberately routing some pieces through every rejection/rework/
 * shortage/hold/short-close branch each module supports, so every table
 * this package owns ends up with at least one row and the demonstrable
 * "bad path" columns (reject_qty, is_metal_blocked, closed_reason, etc.)
 * are non-empty too, not just the happy path.
 *
 * Idempotency: this seeder creates its own plan/masters tagged with a
 * "DEMO" marker and is meant to be run once against a fresh install; it
 * does not attempt to detect or skip a prior run.
 */
class TrcDemoDataSeeder extends Seeder
{
    private User $user;

    public function run(): void
    {
        $this->user = User::first();
        if (! $this->user) {
            $this->command?->error('No user found — create at least one admin user before running this seeder.');

            return;
        }

        $this->info('Seeding masters...');
        $masters = $this->seedMasters();

        $this->info('Building & confirming production plan...');
        $plan = $this->seedPlan($masters);

        $this->info('Fabric receive, 4-point QC, issue to cutting...');
        $fabricIssues = $this->seedFabric($plan, $masters);

        $this->info('Cutting & bundling...');
        $cuttings = $this->seedCutting($plan, $fabricIssues, $masters);

        $this->info('Bundle QC + replacement cutting...');
        $this->seedBundleQc($cuttings);

        $this->info('Embroidery jobs (part-level)...');
        $this->seedPartProcess($plan, $masters);

        $this->info('Sewing input + output scans...');
        $this->seedSewing($plan, $masters);

        $this->info('Sewing QC (inline + endline, rework, reject)...');
        $this->seedSewingQc($plan, $masters);

        $this->info('Washing jobs (garment-level, rewash, reject)...');
        $this->seedWash($plan, $masters);

        $this->info('Finishing (checklist, metal block, rework, reject)...');
        $this->seedFinishing($plan);

        $this->info('Internal Final QC (AQL)...');
        $this->seedInternalFinalQc($plan);

        $this->info('Buyer inspection + approval/release...');
        $this->seedBuyerInspection($plan);

        $this->info('Packing lists + cartons...');
        $cartons = $this->seedPacking($plan, $masters);

        $this->info('FG receipt + shipment/dispatch + order closure...');
        $this->seedFgAndShipment($plan, $cartons, $masters);

        $this->info('Daily targets (historical rows for the KPI report)...');
        $this->seedDailyTargets($plan, $masters);

        $this->info('Demo data seeding complete.');
    }

    private function info(string $message): void
    {
        $this->command?->info($message) ?? fwrite(STDOUT, $message . PHP_EOL);
    }

    // ------------------------------------------------------------------
    // Masters
    // ------------------------------------------------------------------

    private function seedMasters(): array
    {
        $trims = collect([
            ['code' => 'TRM-BTN', 'name' => 'Button', 'type' => 'button', 'uom' => 'pcs'],
            ['code' => 'TRM-ZIP', 'name' => 'Zipper', 'type' => 'zipper', 'uom' => 'pcs'],
            ['code' => 'TRM-LBL', 'name' => 'Main Label', 'type' => 'label', 'uom' => 'pcs'],
        ])->map(fn ($t) => TrcTrim::firstOrCreate(['code' => $t['code']], $t + ['is_active' => true, 'created_by' => $this->user->id]));

        $departments = collect([
            ['code' => 'DEP-CUT', 'name' => 'Cutting'],
            ['code' => 'DEP-SEW', 'name' => 'Sewing'],
            ['code' => 'DEP-FIN', 'name' => 'Finishing'],
            ['code' => 'DEP-QC', 'name' => 'Quality Control'],
            ['code' => 'DEP-STR', 'name' => 'Store'],
        ])->map(fn ($d) => TrcDepartment::firstOrCreate(['code' => $d['code']], $d + ['is_active' => true, 'created_by' => $this->user->id]));

        $lines = collect(['DEMO-L1', 'DEMO-L2', 'DEMO-L3'])->map(
            fn ($code, $i) => TrcLine::firstOrCreate(['code' => $code], [
                'name' => 'Line ' . ($i + 1), 'floor' => '2nd Floor', 'capacity_per_hour' => 120, 'is_active' => true, 'created_by' => $this->user->id,
            ])
        );

        $operators = collect(range(1, 9))->map(
            fn ($n) => TrcOperator::firstOrCreate(['card_no' => 'DEMO-OP-' . str_pad($n, 3, '0', STR_PAD_LEFT)], [
                'name' => 'Operator ' . $n, 'line_id' => $lines[$n % 3]->id, 'designation' => 'Sewing Operator',
                'grade' => 'A', 'joining_date' => now()->subYears(2), 'is_active' => true, 'created_by' => $this->user->id,
            ])
        );

        $vendors = collect([
            ['code' => 'VEN-EMB', 'name' => 'Demo Embroidery House', 'type' => 'embroidery'],
            ['code' => 'VEN-WSH', 'name' => 'Demo Wash Plant', 'type' => 'wash'],
        ])->map(fn ($v) => TrcVendor::firstOrCreate(['code' => $v['code']], $v + ['contact' => '01700000000', 'is_active' => true, 'created_by' => $this->user->id]));

        $fabricWh = TrcWarehouse::firstOrCreate(['code' => 'WH-FAB'], ['name' => 'Fabric Warehouse', 'type' => 'fabric', 'is_active' => true, 'created_by' => $this->user->id]);
        $fgWh = TrcWarehouse::firstOrCreate(['code' => 'WH-FG'], ['name' => 'Finished Goods Warehouse', 'type' => 'fg', 'is_active' => true, 'created_by' => $this->user->id]);
        $fabricLoc = TrcLocation::firstOrCreate(['warehouse_id' => $fabricWh->id, 'code' => 'FAB-A1'], ['name' => 'Fabric Rack A1', 'is_active' => true, 'created_by' => $this->user->id]);
        $fgLoc = TrcLocation::firstOrCreate(['warehouse_id' => $fgWh->id, 'code' => 'FG-A1'], ['name' => 'FG Rack A1', 'is_active' => true, 'created_by' => $this->user->id]);

        TrcMachine::firstOrCreate(['code' => 'MCH-001'], ['name' => 'Single Needle #1', 'type' => 'single_needle', 'line_id' => $lines[0]->id, 'is_active' => true, 'created_by' => $this->user->id]);
        TrcMachine::firstOrCreate(['code' => 'MCH-002'], ['name' => 'Overlock #1', 'type' => 'overlock', 'line_id' => $lines[1]->id, 'is_active' => true, 'created_by' => $this->user->id]);

        return [
            'buyer' => Buyer::firstOrFail(),
            'style' => Style::firstOrFail(),
            'colors' => Color::limit(2)->get(),
            'sizes' => Size::orderBy('id')->limit(3)->get(),
            'season' => TrcSeason::firstOrFail(),
            'product' => TrcProduct::firstOrFail(),
            'sizeGroup' => TrcSizeGroup::firstOrFail(),
            'fabric' => TrcFabric::firstOrFail(),
            'part' => TrcPart::where('code', 'FRT')->first() ?? TrcPart::firstOrFail(),
            'trims' => $trims,
            'departments' => $departments,
            'lines' => $lines,
            'operators' => $operators,
            'vendors' => $vendors,
            'fabricLocation' => $fabricLoc,
            'fgLocation' => $fgLoc,
            'defectTypes' => TrcDefectType::all()->keyBy('code'),
        ];
    }

    // ------------------------------------------------------------------
    // P2 — Production Plan
    // ------------------------------------------------------------------

    private function seedPlan(array $m): TrcProductionPlan
    {
        TrcStylePart::updateOrCreate(
            ['style_id' => $m['style']->id, 'part_id' => $m['part']->id],
            ['qty_per_garment' => 1, 'requires_embroidery' => true, 'requires_print' => false, 'is_critical' => true, 'created_by' => $this->user->id]
        );

        $plan = TrcProductionPlan::create([
            'plan_no' => app(PlanNumberService::class)->next(),
            'buyer_id' => $m['buyer']->id,
            'product_id' => $m['product']->id,
            'season_id' => $m['season']->id,
            'size_group_id' => $m['sizeGroup']->id,
            'up_date' => now()->toDateString(),
            'order_ref' => 'DEMO-ORDER-REF',
            'status' => 'draft',
            'remarks' => 'Full-pipeline demo data (all modules)',
            'created_by' => $this->user->id,
        ]);

        $sizeIds = $m['sizes']->pluck('id')->all();
        $styleData = [
            'style_id' => $m['style']->id,
            'style_name' => $m['style']->name ?? $m['style']->style_name ?? 'Demo Style',
            'style_no' => 'DEMO-STY-01',
            'styling_confirmed' => 'yes',
            'lines' => [],
        ];

        foreach ($m['colors']->take(2) as $i => $color) {
            $sizes = [];
            foreach ($sizeIds as $sizeId) {
                $sizes[$sizeId] = 15; // 15 pcs/size, 3 sizes => 45 pcs/PO
            }
            $styleData['lines'][] = [
                'po_number' => 'DEMO-PO-' . (262717 + $i),
                'color_id' => $color->id,
                'fabric_id' => $m['fabric']->id,
                'sample_rcv_status' => 'yes',
                'trim_card_rcv_status' => 'yes',
                'plan_cut_date' => now()->subDays(10)->toDateString(),
                'sewing_start_date' => now()->subDays(7)->toDateString(),
                'sewing_close_date' => now()->subDays(2)->toDateString(),
                'finishing_start_date' => now()->subDays(2)->toDateString(),
                'finishing_close_date' => now()->toDateString(),
                'fri_date' => now()->toDateString(),
                'shipment_date' => now()->subDays(1)->toDateString(), // already "due" — feeds the "orders at risk" dashboard panel
                'sizes' => $sizes,
            ];
        }

        app(PlanBuilderService::class)->saveStyles($plan, [$styleData]);

        app(PlanConfirmService::class)->confirm($plan->fresh());

        return $plan->fresh(['styles.lines.sizes']);
    }

    private function planLines(TrcProductionPlan $plan): \Illuminate\Support\Collection
    {
        return $plan->styles->first()->lines;
    }

    // ------------------------------------------------------------------
    // P4 — Fabric Receive, 4-Point QC, Issue to Cutting
    // ------------------------------------------------------------------

    private function seedFabric(TrcProductionPlan $plan, array $m): array
    {
        $barcodes = app(BarcodeService::class);
        $documentNumbers = app(FabricDocumentNumberService::class);
        $inspectionService = app(FabricInspectionService::class);
        $issueService = app(FabricIssueService::class);

        $issues = [];

        foreach ($this->planLines($plan) as $planLine) {
            $receipt = TrcFabricReceipt::create([
                'receipt_no' => $documentNumbers->nextReceiptNo(),
                'challan_no' => 'DEMO-CHALLAN-' . $planLine->po_number,
                'supplier' => 'Demo Fabric Mills Ltd.',
                'receipt_date' => now()->subDays(14)->toDateString(),
                'remarks' => 'Demo receipt',
                'created_by' => $this->user->id,
            ]);

            $item = $receipt->items()->create([
                'plan_line_id' => $planLine->id,
                'fabric_id' => $m['fabric']->id,
                'lot' => 'LOT-' . $planLine->po_number,
                'received_qty' => 200,
                'uom' => 'yds',
            ]);

            $rolls = [];
            foreach (range(1, 3) as $n) {
                $code = $documentNumbers->nextRollCode($plan->plan_no);
                $roll = $item->rolls()->create([
                    'plan_line_id' => $planLine->id,
                    'roll_no' => 'R' . $n,
                    'code' => $code,
                    'shade' => 'Standard',
                    'batch_lot' => 'LOT-' . $planLine->po_number,
                    'qty' => 60,
                    'uom' => 'yds',
                    'width' => 58,
                    'gsm' => 180,
                    'location_id' => $m['fabricLocation']->id,
                    'qc_status' => 'pending',
                    'balance_qty' => 60,
                    'status' => 'in_store',
                    'created_by' => $this->user->id,
                ]);
                $barcodes->issue($roll, $code, 'fabric_roll');
                $rolls[] = $roll;
            }

            // Roll 1 & 2 pass 4-point QC; roll 3 is deliberately REJECTED
            // (a real defect-heavy roll) so trc_fabric_inspections /
            // trc_fabric_inspection_defects both carry a "reject" row too.
            $inspectionService->inspect($rolls[0], [
                'inspection_date' => now()->subDays(13)->toDateString(),
                'inspected_qty' => 60, 'shade_result' => 'pass', 'width_result' => 'pass',
                'gsm_result' => 'pass', 'shrinkage_result' => 'pass', 'result' => 'pass',
                'remarks' => 'Demo — clean roll', 'defects' => [],
            ], $this->user);

            $inspectionService->inspect($rolls[1], [
                'inspection_date' => now()->subDays(13)->toDateString(),
                'inspected_qty' => 60, 'shade_result' => 'pass', 'width_result' => 'pass',
                'gsm_result' => 'pass', 'shrinkage_result' => 'pass', 'result' => 'pass',
                'remarks' => 'Demo — clean roll', 'defects' => [],
            ], $this->user);

            $inspectionService->inspect($rolls[2], [
                'inspection_date' => now()->subDays(13)->toDateString(),
                'inspected_qty' => 60, 'shade_result' => 'fail', 'width_result' => 'pass',
                'gsm_result' => 'pass', 'shrinkage_result' => 'fail', 'result' => 'reject',
                'remarks' => 'Demo — rejected for shade variation + shrinkage',
                'defects' => [
                    ['defect_type_id' => $m['defectTypes']['FABRIC-SHADE_VARIATION']->id ?? null, 'point_value' => 4, 'qty' => 3, 'position' => 'Full roll'],
                ],
            ], $this->user);

            $issue = $issueService->issue([
                'plan_line_id' => $planLine->id,
                'issue_date' => now()->subDays(12)->toDateString(),
                'received_by' => $this->user->id,
                'remarks' => 'Demo issue to cutting',
                'items' => [
                    ['fabric_roll_id' => $rolls[0]->id, 'issued_qty' => 60],
                    ['fabric_roll_id' => $rolls[1]->id, 'issued_qty' => 60],
                ],
            ], $this->user, $documentNumbers);

            $issues[$planLine->id] = $issue;
        }

        return $issues;
    }

    // ------------------------------------------------------------------
    // P5 — Cutting, Part Labels & Bundling
    // ------------------------------------------------------------------

    private function seedCutting(TrcProductionPlan $plan, array $fabricIssues, array $m): array
    {
        $cuttingService = app(CuttingService::class);
        $bundleGen = app(BundleGenerationService::class);
        $cuttings = [];

        foreach ($this->planLines($plan) as $i => $planLine) {
            $items = [];
            foreach ($m['sizes'] as $sizeIndex => $size) {
                // First plan line's first size is deliberately OVER-CUT
                // beyond tolerance to exercise the canApproveExtra path.
                $overCut = ($i === 0 && $sizeIndex === 0);
                $items[] = ['part_id' => $m['part']->id, 'size_id' => $size->id, 'cut_qty' => $overCut ? 18 : 15];
            }

            $cutting = $cuttingService->create([
                'plan_line_id' => $planLine->id,
                'cut_date' => now()->subDays(9)->toDateString(),
                'table_no' => 'T-' . ($i + 1),
                'lay_no' => 'L-' . ($i + 1),
                'marker_length' => 12.5,
                'layer_qty' => 40,
                'fabric_issue_id' => $fabricIssues[$planLine->id]->id,
                'remarks' => 'Demo cutting',
                'items' => $items,
            ], $this->user, canApproveExtra: true);

            $bundleGen->generate($cutting, bundleSize: 15);

            $cuttings[] = $cutting;
        }

        return $cuttings;
    }

    // ------------------------------------------------------------------
    // P6 — Bundle QC + Replacement Cutting
    // ------------------------------------------------------------------

    private function seedBundleQc(array $cuttings): void
    {
        $bundleQc = app(BundleQcService::class);
        $replacementSvc = app(ReplacementCuttingService::class);

        $bundles = TrcBundle::whereIn('cutting_id', collect($cuttings)->pluck('id'))->orderBy('id')->get();

        foreach ($bundles as $index => $bundle) {
            if ($index === 0) {
                // Deliberately under-inspect the first bundle: pass 10,
                // reject 2 of its (up to 18) pieces, leaving a real
                // shortage that must go through replacement cutting.
                $passQty = min(10, $bundle->bundle_qty - 2);
                $bundleQc->inspect($bundle, [
                    'inspection_date' => now()->subDays(8)->toDateString(),
                    'pass_qty' => $passQty, 'reject_qty' => 2, 'rework_qty' => 0,
                    'remarks' => 'Demo — shortage, needs replacement cutting',
                    'defects' => [],
                ], $this->user);

                $bundle->refresh();
                if ($bundle->shortageQty() > 0) {
                    $shortage = $bundle->shortageQty();
                    $request = $bundle->replacementCuttings()->latest('id')->first()
                        ?? $replacementSvc->raiseOrUpdate($bundle, $shortage, $this->user);
                    $replacementSvc->recordCut($request, $shortage, $this->user);

                    $bundleQc->inspect($bundle, [
                        'inspection_date' => now()->subDays(7)->toDateString(),
                        'pass_qty' => $shortage, 'reject_qty' => 0, 'rework_qty' => 0,
                        'remarks' => 'Demo — replacement pieces received & passed',
                        'defects' => [],
                    ], $this->user);
                }
            } else {
                $bundleQc->inspect($bundle, [
                    'inspection_date' => now()->subDays(8)->toDateString(),
                    'pass_qty' => $bundle->bundle_qty, 'reject_qty' => 0, 'rework_qty' => 0,
                    'remarks' => 'Demo — clean pass',
                    'defects' => [],
                ], $this->user);
            }
        }
    }

    // ------------------------------------------------------------------
    // P7 — Embroidery & Part Print
    // ------------------------------------------------------------------

    private function seedPartProcess(TrcProductionPlan $plan, array $m): void
    {
        $jobs = app(PartProcessJobService::class);
        $qc = app(PartProcessQcService::class);

        foreach ($this->planLines($plan) as $planLine) {
            $bundles = TrcBundle::where('plan_line_id', $planLine->id)->where('status', 'complete')->get();
            if ($bundles->isEmpty()) {
                continue;
            }

            $job = $jobs->createJob([
                'process_type' => 'embroidery', 'is_inhouse' => false, 'vendor_id' => $m['vendors']->first()->id,
                'plan_line_id' => $planLine->id, 'issue_date' => now()->subDays(7)->toDateString(),
                'expected_return_date' => now()->subDays(5)->toDateString(), 'remarks' => 'Demo embroidery job',
            ], $this->user);

            $items = $bundles->map(fn ($b) => $jobs->issueBundle($job, $b, $this->user));

            foreach ($items as $index => $item) {
                $jobs->receive($item, $item->issue_qty, 0, 0, $this->user);
            }

            foreach ($items as $index => $item) {
                $item->refresh();
                if ($index === 0) {
                    // First bundle in this job gets one embroidery reject —
                    // reopens the bundle and raises a fresh replacement
                    // cutting request via the exact same shortage mechanics
                    // as Module 04.
                    $rejectQty = min(1, $item->receive_qty);
                    $qc->inspect($item, [
                        'pass_qty' => $item->receive_qty - $rejectQty, 'reject_qty' => $rejectQty, 'rework_qty' => 0,
                        'remarks' => 'Demo — embroidery placement defect',
                        'defects' => [['defect_type_id' => $m['defectTypes']['EMBROIDERY-WRONG_PLACEMENT']->id ?? null, 'qty' => $rejectQty]],
                    ], $this->user);

                    $bundle = TrcBundle::find($item->bundle_id);
                    if ($bundle && $bundle->shortageQty() > 0) {
                        $shortage = $bundle->shortageQty();
                        $request = $bundle->replacementCuttings()->latest('id')->first();
                        if ($request) {
                            app(ReplacementCuttingService::class)->recordCut($request, $shortage, $this->user);
                            app(BundleQcService::class)->inspect($bundle, [
                                'inspection_date' => now()->subDays(6)->toDateString(),
                                'pass_qty' => $shortage, 'reject_qty' => 0, 'rework_qty' => 0,
                                'remarks' => 'Demo — post-embroidery-reject replacement received',
                                'defects' => [],
                            ], $this->user);
                        }
                    }
                } else {
                    $qc->inspect($item, [
                        'pass_qty' => $item->receive_qty, 'reject_qty' => 0, 'rework_qty' => 0,
                        'remarks' => 'Demo — clean pass', 'defects' => [],
                    ], $this->user);
                }
            }

            $jobs->closeJob($job, $this->user);
        }
    }

    // ------------------------------------------------------------------
    // P8 — Sewing Input + Output Scan
    // ------------------------------------------------------------------

    private function seedSewing(TrcProductionPlan $plan, array $m): void
    {
        $sewingInput = app(SewingInputService::class);
        $sewingOutput = app(SewingOutputService::class);
        $assignments = app(OperatorLineAssignmentService::class);

        foreach ($this->planLines($plan) as $lineIndex => $planLine) {
            $line = $m['lines'][$lineIndex % $m['lines']->count()];
            $operator = $m['operators'][$lineIndex % $m['operators']->count()];

            $bundles = TrcBundle::where('plan_line_id', $planLine->id)->where('status', 'complete')->get();
            foreach ($bundles as $bundle) {
                try {
                    $sewingInput->scanIn($bundle, $line, $operator, $this->user);
                } catch (\RuntimeException $e) {
                    // A bundle may already be short/consumed from an
                    // earlier demo branch — skip rather than abort seeding.
                    continue;
                }
            }

            $garments = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'created')
                ->orderBy('id')
                ->get();

            foreach ($garments as $index => $garment) {
                $opForPiece = $m['operators'][$index % $m['operators']->count()];
                $assignments->autoAssign($opForPiece, $line, now()->toDateString());
                try {
                    $sewingOutput->scanOut($garment, $line, $opForPiece, $this->user);
                } catch (\RuntimeException $e) {
                    continue;
                }
            }
        }
    }

    // ------------------------------------------------------------------
    // P9 — Sewing QC (inline + endline, DHU, rework loop)
    // ------------------------------------------------------------------

    private function seedSewingQc(TrcProductionPlan $plan, array $m): void
    {
        $qc = app(SewingQcService::class);
        $defect = $m['defectTypes']['SEWING-BROKEN_STITCH'] ?? null;

        $garments = TrcGarmentUnit::whereHas('planLineSize.planLine', fn ($q) => $q->whereIn('id', $this->planLines($plan)->pluck('id')))
            ->where('current_stage', 'sewing')
            ->orderBy('id')
            ->get();

        foreach ($garments as $index => $garment) {
            if ($index % 15 === 1) {
                // Rework loop: sent to rework, then returned & passed.
                $qc->inspectPiece($garment, 'rework', [['defect_type_id' => $defect?->id, 'qty' => 1]], $this->user);
                $garment->refresh();
                $qc->inspectPiece($garment, 'pass_after_rework', [], $this->user);
            } elseif ($index % 15 === 2) {
                // Permanent reject.
                $qc->inspectPiece($garment, 'reject', [['defect_type_id' => $defect?->id, 'qty' => 1]], $this->user);
            } else {
                $qc->inspectPiece($garment, 'pass', [], $this->user);
            }
        }

        // One inline (traffic-light) batch entry per plan line, purely
        // aggregate — no per-piece linkage, matching Module 07's design.
        foreach ($this->planLines($plan) as $lineIndex => $planLine) {
            $line = $m['lines'][$lineIndex % $m['lines']->count()];
            $qc->inspectBatch([
                'line_id' => $line->id, 'plan_line_id' => $planLine->id, 'size_id' => $m['sizes']->first()->id,
                'inspection_date' => now()->toDateString(), 'hour_slot' => 3,
                'inspected_qty' => 20, 'pass_qty' => 17, 'rework_qty' => 2, 'reject_qty' => 1,
                'remarks' => 'Demo inline traffic-light batch',
                'defects' => [['defect_type_id' => $defect?->id, 'qty' => 3]],
            ], $this->user);
        }
    }

    // ------------------------------------------------------------------
    // P10 — Washing & Garment Print
    // ------------------------------------------------------------------

    private function seedWash(TrcProductionPlan $plan, array $m): void
    {
        $jobs = app(GarmentProcessJobService::class);
        $qc = app(GarmentProcessQcService::class);
        $defect = $m['defectTypes']['WASH-SHADE_VARIATION'] ?? null;

        foreach ($this->planLines($plan) as $planLine) {
            $garments = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'sewing_qc')
                ->orderBy('id')
                ->limit(12)
                ->get();
            if ($garments->isEmpty()) {
                continue;
            }

            $job = $jobs->createJob([
                'process_type' => 'wash', 'is_inhouse' => false, 'vendor_id' => $m['vendors']->last()->id,
                'plan_line_id' => $planLine->id, 'issue_date' => now()->subDays(3)->toDateString(),
                'remarks' => 'Demo wash job',
            ], $this->user);

            $items = $garments->map(fn ($g) => $jobs->issueGarment($job, $g, $this->user));
            foreach ($items as $item) {
                $jobs->receive($item, 'received', $this->user);
            }

            foreach ($items as $index => $item) {
                $item->refresh();
                if ($item->status !== 'received') {
                    continue;
                }
                if ($index === 0) {
                    // Rewash loop: item reopens (status back to "issued"),
                    // receive again, then pass.
                    $qc->inspect($item, ['result' => 'rewash', 'shade_result' => 'fail', 'defects' => [['defect_type_id' => $defect?->id, 'qty' => 1]]], $this->user);
                    $item->refresh();
                    $jobs->receive($item, 'received', $this->user);
                    $qc->inspect($item, ['result' => 'pass', 'shade_result' => 'pass'], $this->user);
                } elseif ($index === 1) {
                    $qc->inspect($item, ['result' => 'reject', 'shade_result' => 'fail', 'defects' => [['defect_type_id' => $defect?->id, 'qty' => 1]]], $this->user);
                } else {
                    $qc->inspect($item, ['result' => 'pass', 'shade_result' => 'pass', 'shrinkage_result' => 'pass'], $this->user);
                }
            }

            try {
                $jobs->closeJob($job, $this->user);
            } catch (\RuntimeException $e) {
                // fine if a couple of items are still mid-loop
            }
        }
    }

    // ------------------------------------------------------------------
    // P11 — Finishing + Internal Final QC (AQL)
    // ------------------------------------------------------------------

    private function seedFinishing(TrcProductionPlan $plan): void
    {
        $finishing = app(FinishingService::class);

        $garments = TrcGarmentUnit::whereHas('planLineSize.planLine', fn ($q) => $q->whereIn('id', $this->planLines($plan)->pluck('id')))
            ->whereIn('current_stage', ['sewing_qc', 'washing_qc'])
            ->orderBy('id')
            ->get();

        foreach ($garments as $index => $garment) {
            try {
                $record = $finishing->scanIn($garment, $this->user);
            } catch (\RuntimeException $e) {
                continue;
            }

            if ($index % 20 === 3) {
                // Metal-detection critical block, then cleared.
                $finishing->updateChecklist($record, [
                    'thread_trimmed' => true, 'measured' => true, 'pressed' => true, 'poly_ready' => true,
                    'metal_detection_done' => true, 'metal_detect_result' => 'fail',
                ], $this->user);
                $finishing->clearMetalBlock($record, $this->user);
                $finishing->scanOut($record, ['result' => 'pass'], $this->user);
            } elseif ($index % 20 === 4) {
                $finishing->updateChecklist($record, [
                    'thread_trimmed' => true, 'measured' => true, 'pressed' => true, 'poly_ready' => true,
                    'metal_detection_done' => true, 'metal_detect_result' => 'pass',
                ], $this->user);
                $finishing->scanOut($record, ['result' => 'rework', 'remarks' => 'Demo — redo pressing'], $this->user);
            } elseif ($index % 20 === 5) {
                $finishing->updateChecklist($record, [
                    'thread_trimmed' => true, 'measured' => true, 'pressed' => true, 'poly_ready' => true,
                    'metal_detection_done' => true, 'metal_detect_result' => 'pass',
                ], $this->user);
                $finishing->scanOut($record, ['result' => 'reject', 'remarks' => 'Demo — measurement out'], $this->user);
            } else {
                $finishing->updateChecklist($record, [
                    'thread_trimmed' => true, 'measured' => true, 'pressed' => true, 'poly_ready' => true,
                    'metal_detection_done' => true, 'metal_detect_result' => 'pass',
                ], $this->user);
                $finishing->scanOut($record, ['result' => 'pass'], $this->user);
            }
        }
    }

    private function seedInternalFinalQc(TrcProductionPlan $plan): void
    {
        $service = app(InternalFinalQcService::class);

        foreach ($this->planLines($plan) as $planLine) {
            $offeredQty = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'finishing_qc')
                ->count();
            if ($offeredQty < 2) {
                continue;
            }

            $service->inspect([
                'plan_line_id' => $planLine->id, 'inspection_date' => now()->toDateString(),
                'offered_qty' => $offeredQty, 'aql_level' => 2.5,
                'critical_found' => 0, 'major_found' => 0, 'minor_found' => 1,
                'remarks' => 'Demo internal final AQL inspection',
                'defects' => [],
            ], $this->user);
        }
    }

    // ------------------------------------------------------------------
    // P12 — Buyer Final QC + Approval/Release
    // ------------------------------------------------------------------

    private function seedBuyerInspection(TrcProductionPlan $plan): void
    {
        $inspectionSvc = app(BuyerInspectionService::class);
        $approvalSvc = app(BuyerApprovalService::class);

        foreach ($this->planLines($plan) as $planLine) {
            $availableQty = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'finishing_qc')
                ->count();
            if ($availableQty < 2) {
                continue;
            }

            // First pass: HOLD (buyer wants a corrective action + re-check).
            $hold = $inspectionSvc->create([
                'plan_line_id' => $planLine->id, 'buyer_id' => null, 'inspector_name' => 'Demo Buyer QC',
                'inspection_type' => 'final', 'inspection_date' => now()->toDateString(),
                'offered_qty' => $availableQty, 'inspected_qty' => $availableQty,
                'aql_level' => 2.5, 'sample_size' => min(8, $availableQty),
                'critical_found' => 0, 'major_found' => 2, 'minor_found' => 3,
                'result' => 'hold', 'report_ref' => 'DEMO-RPT-1', 'remarks' => 'Demo — hold for corrective action',
                'defects' => [],
            ], null, $this->user);

            $approvalSvc->approve($hold, [
                'approved_qty' => 0, 'hold_qty' => $availableQty, 'rejected_qty' => 0, 'released_qty' => 0,
                'corrective_action' => 'Re-press collar, re-check button alignment.',
                're_inspection_required' => true,
            ], $this->user);

            // Re-inspection: APPROVED, released for packing.
            $reInspection = $inspectionSvc->createReInspection($hold, [
                'inspection_type' => 'fri', 'inspection_date' => now()->toDateString(),
                'offered_qty' => $availableQty, 'inspected_qty' => $availableQty,
                'aql_level' => 2.5, 'sample_size' => min(8, $availableQty),
                'critical_found' => 0, 'major_found' => 0, 'minor_found' => 1,
                'result' => 'approved', 'report_ref' => 'DEMO-RPT-2', 'remarks' => 'Demo — corrective action verified',
                'defects' => [],
            ], null, $this->user);

            $releaseQty = max(0, $availableQty - 2); // hold back 2 pcs as a realistic small residual
            $approvalSvc->approve($reInspection, [
                'approved_qty' => $releaseQty, 'hold_qty' => 0, 'rejected_qty' => 2, 'released_qty' => $releaseQty,
                'corrective_action' => null, 're_inspection_required' => false,
            ], $this->user);
        }
    }

    // ------------------------------------------------------------------
    // P13 — Packing List, Carton Packing Scan, Carton Label
    // ------------------------------------------------------------------

    private function seedPacking(TrcProductionPlan $plan, array $m): array
    {
        $listSvc = app(PackingListService::class);
        $cartonSvc = app(CartonService::class);
        $cartons = [];

        foreach ($this->planLines($plan) as $planLine) {
            $packable = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'finishing_qc')
                ->orderBy('id')
                ->get();
            if ($packable->isEmpty()) {
                continue;
            }

            $packingList = $listSvc->create(['plan_line_id' => $planLine->id, 'pack_type' => 'ratio', 'pack_date' => now()->toDateString()], $this->user);

            $ratioRows = $m['sizes']->map(fn ($size) => ['size_id' => $size->id, 'color_id' => null, 'ratio_qty' => 6])->all();
            $listSvc->setRatios($packingList, $ratioRows, $this->user);

            $carton = $cartonSvc->openCarton($packingList, $this->user);
            $packedInCurrent = 0;

            foreach ($packable as $garment) {
                try {
                    $cartonSvc->scanGarmentIntoCarton($carton, $garment, $this->user);
                    $packedInCurrent++;
                } catch (\RuntimeException $e) {
                    if ($packedInCurrent > 0) {
                        $carton = $cartonSvc->closeCarton($carton, ['gross_weight' => 5.5, 'net_weight' => 5.0, 'length' => 45, 'width' => 35, 'height' => 30], $this->user);
                        $cartons[] = $carton;
                        $carton = $cartonSvc->openCarton($packingList, $this->user);
                        $packedInCurrent = 0;
                        try {
                            $cartonSvc->scanGarmentIntoCarton($carton, $garment, $this->user);
                            $packedInCurrent++;
                        } catch (\RuntimeException $e2) {
                            continue;
                        }
                    }
                }
            }

            if ($packedInCurrent > 0) {
                $carton = $cartonSvc->closeCarton($carton, ['gross_weight' => 4.0, 'net_weight' => 3.6, 'length' => 40, 'width' => 30, 'height' => 25], $this->user);
                $cartons[] = $carton;
            }

            // Demo the reopen-is-logged path on the first carton, then
            // close it straight back.
            if (! empty($cartons)) {
                $first = $cartons[0]->fresh();
                if ($first->status === 'closed') {
                    $cartonSvc->reopenCarton($first, $this->user);
                    $cartonSvc->closeCarton($first, [
                        'gross_weight' => $first->gross_weight, 'net_weight' => $first->net_weight,
                        'length' => $first->length, 'width' => $first->width, 'height' => $first->height,
                    ], $this->user);
                }
            }

            try {
                $cartonSvc->completePackingList($packingList, $this->user);
            } catch (\RuntimeException $e) {
                // no closed carton yet — fine for a thin demo lot
            }
        }

        return $cartons;
    }

    // ------------------------------------------------------------------
    // P14 — FG Store & Dispatch
    // ------------------------------------------------------------------

    private function seedFgAndShipment(TrcProductionPlan $plan, array $cartons, array $m): void
    {
        if (empty($cartons)) {
            return;
        }

        $fgSvc = app(FgReceiptService::class);
        $shipSvc = app(ShipmentService::class);

        $receipt = $fgSvc->createReceipt($this->user);
        $received = [];
        foreach ($cartons as $carton) {
            try {
                $fgSvc->receiveCarton($receipt, $carton->fresh(), $m['fgLocation']->id, $this->user);
                $received[] = $carton->fresh();
            } catch (\RuntimeException $e) {
                continue;
            }
        }

        $planLines = $this->planLines($plan);

        // PO-1: normal partial shipment (realistic — attrition through QC/
        // rework/reject means shipped_qty won't reach the full order_qty).
        $firstPlanLine = $planLines->first();
        $firstCartons = collect($received)->filter(fn ($c) => $c->packingList->plan_line_id === $firstPlanLine->id);
        if ($firstCartons->isNotEmpty()) {
            $shipment = $shipSvc->createShipment([
                'plan_line_id' => $firstPlanLine->id, 'buyer_id' => $m['buyer']->id,
                'invoice_no' => 'DEMO-INV-1', 'lc_no' => 'DEMO-LC-1', 'bl_no' => 'DEMO-BL-1',
                'ex_factory_date' => now()->toDateString(), 'shipment_date' => now()->toDateString(),
                'destination' => 'Hamburg, Germany', 'remarks' => 'Demo shipment',
            ], $this->user);
            foreach ($firstCartons as $c) {
                $shipSvc->addCarton($shipment, $c, $this->user);
            }
            $shipSvc->dispatch($shipment, $this->user);
        }

        // PO-2: manual short-close with a reason, demonstrating that
        // closure path explicitly regardless of shipped_qty.
        if ($planLines->count() > 1) {
            $secondPlanLine = $planLines->get(1);
            if ($secondPlanLine && $secondPlanLine->status !== 'closed') {
                $shipSvc->shortClose($secondPlanLine, 'Demo — buyer accepted short-shipment of the balance qty.', $this->user);
            }
        }
    }

    // ------------------------------------------------------------------
    // P16 — Daily Targets (historical rows for the KPI report)
    // ------------------------------------------------------------------

    private function seedDailyTargets(TrcProductionPlan $plan, array $m): void
    {
        $stages = ['cutting', 'embroidery', 'washing', 'printing', 'finishing', 'buyer_qc', 'packing'];
        foreach ([now()->toDateString(), now()->subDay()->toDateString()] as $date) {
            foreach ($stages as $stage) {
                TrcDailyTarget::firstOrCreate([
                    'date' => $date, 'stage' => $stage, 'plan_line_id' => null, 'line_id' => null, 'department_id' => null,
                ], ['target_qty' => 40, 'set_by' => $this->user->id]);
            }
        }
    }
}
