<?php

namespace ME\ProductionTrace\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use ME\MerchandisingTrace\Models\Buyer;
use ME\MerchandisingTrace\Models\Color;
use ME\MerchandisingTrace\Models\Size;
use ME\MerchandisingTrace\Models\Style;
use ME\ProductionTrace\Models\TrcBundle;
use ME\ProductionTrace\Models\TrcDailyTarget;
use ME\ProductionTrace\Models\TrcDefectType;
use ME\ProductionTrace\Models\TrcFabric;
use ME\ProductionTrace\Models\TrcFabricReceipt;
use ME\ProductionTrace\Models\TrcGarmentUnit;
use ME\ProductionTrace\Models\TrcLine;
use ME\ProductionTrace\Models\TrcLocation;
use ME\ProductionTrace\Models\TrcOperator;
use ME\ProductionTrace\Models\TrcPart;
use ME\ProductionTrace\Models\TrcProduct;
use ME\ProductionTrace\Models\TrcProductionPlan;
use ME\ProductionTrace\Models\TrcSeason;
use ME\ProductionTrace\Models\TrcSizeGroup;
use ME\ProductionTrace\Models\TrcSizeGroupItem;
use ME\ProductionTrace\Models\TrcStylePart;
use ME\ProductionTrace\Models\TrcVendor;
use ME\ProductionTrace\Models\TrcWarehouse;
use ME\ProductionTrace\Services\BarcodeService;
use ME\ProductionTrace\Services\BundleGenerationService;
use ME\ProductionTrace\Services\BundleQcService;
use ME\ProductionTrace\Services\BuyerApprovalService;
use ME\ProductionTrace\Services\BuyerInspectionService;
use ME\ProductionTrace\Services\CartonService;
use ME\ProductionTrace\Services\CuttingService;
use ME\ProductionTrace\Services\FabricDocumentNumberService;
use ME\ProductionTrace\Services\FabricInspectionService;
use ME\ProductionTrace\Services\FabricIssueService;
use ME\ProductionTrace\Services\FgReceiptService;
use ME\ProductionTrace\Services\FinishingService;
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
 * A second, independent full-pipeline demo order — 1 shirt style, 3
 * colors, 5 sizes, 2000 pcs total, embroidery on Front (left-chest
 * placement) and print on Back — built for the Bangla user guide's
 * running example. Cutting/bundling/part-processes run at the true
 * 2000-pc order scale (bundle/job counts stay small since bundles are
 * per part+size, not per piece); sewing-output onward is piece-level
 * (SewingOutputService et al. call one garment at a time), so a
 * representative ~300-piece slice is carried all the way through to
 * shipment with every rejection/rework/hold/replace branch exercised,
 * while the remaining pieces are left at earlier WIP stages — an honest
 * snapshot of a large order actively in production, not a fabricated
 * "everything shipped" state.
 */
class TrcDemoShirtOrderSeeder extends Seeder
{
    private User $user;
    private const PIECES_TO_FULL_PIPELINE = 900;

    public function run(): void
    {
        $this->user = User::first();
        if (! $this->user) {
            $this->command?->error('No user found — create at least one admin user before running this seeder.');

            return;
        }

        $this->info('Masters: colors, sizes, size group, fabric, style...');
        $m = $this->seedMasters();

        $this->info('Building & confirming the 2000-pc production plan (3 colors x 5 sizes)...');
        $plan = $this->seedPlan($m);

        $this->info('Fabric receive, 4-point QC, issue to cutting...');
        $fabricIssues = $this->seedFabric($plan, $m);

        $this->info('Cutting & bundling (8 parts: Front, Back, Sleeve L/R, Collar, Collar Band, Cuff, Pocket)...');
        $cuttings = $this->seedCutting($plan, $fabricIssues, $m);

        $this->info('Bundle QC + replacement cutting...');
        $this->seedBundleQc($cuttings, $m);

        $this->info('Embroidery (Front) + Print (Back) part-process jobs...');
        $this->seedPartProcess($plan, $m);

        $this->info('Sewing input (all bundles) + output scan (representative slice)...');
        $this->seedSewing($plan, $m);

        $this->info('Sewing QC (inline + endline, rework, reject)...');
        $this->seedSewingQc($plan, $m);

        $this->info('Finishing (checklist, metal block, rework, reject)...');
        $this->seedFinishing($plan);

        $this->info('Internal Final QC (AQL) per PO...');
        $this->seedInternalFinalQc($plan);

        $this->info('Buyer inspection + approval/release per PO...');
        $this->seedBuyerInspection($plan);

        $this->info('Packing lists + cartons...');
        $cartons = $this->seedPacking($plan, $m);

        $this->info('FG receipt + shipment/dispatch + order closure...');
        $this->seedFgAndShipment($plan, $cartons, $m);

        $this->info('Daily line targets (cutting through packing, last 6 days)...');
        $this->seedDailyTargets($plan, $m);

        $this->info("Demo shirt order seeding complete — plan {$plan->plan_no}.");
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
        $buyer = Buyer::firstOrFail();

        $colors = collect([
            Color::firstOrCreate(['name' => 'Black'], ['code' => 'BLK', 'is_active' => true, 'created_by' => $this->user->id]),
            Color::firstOrCreate(['name' => 'White'], ['code' => 'WHT', 'is_active' => true, 'created_by' => $this->user->id]),
            Color::firstOrCreate(['name' => 'Navy Blue'], ['code' => 'NVY', 'is_active' => true, 'created_by' => $this->user->id]),
        ]);

        $sizeNames = ['S', 'M', 'L', 'XL', 'XXL'];
        $sizes = collect($sizeNames)->map(
            fn ($name, $i) => Size::firstOrCreate(['name' => $name], ['sort_order' => $i + 1, 'is_active' => true, 'created_by' => $this->user->id])
        );

        $sizeGroup = TrcSizeGroup::firstOrCreate(['name' => 'Shirt Size Range (S-XXL)'], ['created_by' => $this->user->id]);
        foreach ($sizes as $i => $size) {
            TrcSizeGroupItem::firstOrCreate(['size_group_id' => $sizeGroup->id, 'size_id' => $size->id], ['sort_order' => $i + 1]);
        }

        $fabric = TrcFabric::firstOrCreate(['fabric_code' => 'FAB-CTN-POPLIN'], [
            'description' => 'Cotton Poplin 100s', 'composition' => '100% Cotton', 'gsm' => 120,
            'width' => 58, 'construction' => 'Poplin', 'uom' => 'yds', 'is_active' => true, 'created_by' => $this->user->id,
        ]);

        $style = Style::firstOrCreate(['style_no' => 'FS-2026-EX1'], [
            'name' => 'Executive Formal Shirt', 'description' => 'Front embroidery, back print',
            'buyer_id' => $buyer->id, 'is_active' => true, 'created_by' => $this->user->id,
        ]);

        $front = TrcPart::where('code', 'FRT')->firstOrFail();
        $back = TrcPart::where('code', 'BCK')->firstOrFail();

        // A shirt's actual part list — front/back plus every other cut
        // component (sleeves, collar + band, cuffs — two per garment,
        // pocket). Only Front/Back carry a part-process flag; the rest
        // are cut and bundle-QC'd like any other part but go straight
        // from cutting to sewing.
        $garmentParts = collect([
            ['part' => $front, 'qty' => 1, 'requires_embroidery' => true, 'requires_print' => false, 'is_critical' => true],
            ['part' => $back, 'qty' => 1, 'requires_embroidery' => false, 'requires_print' => true, 'is_critical' => true],
            ['part' => TrcPart::where('code', 'SLL')->firstOrFail(), 'qty' => 1, 'requires_embroidery' => false, 'requires_print' => false, 'is_critical' => false],
            ['part' => TrcPart::where('code', 'SLR')->firstOrFail(), 'qty' => 1, 'requires_embroidery' => false, 'requires_print' => false, 'is_critical' => false],
            ['part' => TrcPart::where('code', 'COL')->firstOrFail(), 'qty' => 1, 'requires_embroidery' => false, 'requires_print' => false, 'is_critical' => true],
            ['part' => TrcPart::where('code', 'CLB')->firstOrFail(), 'qty' => 1, 'requires_embroidery' => false, 'requires_print' => false, 'is_critical' => false],
            ['part' => TrcPart::where('code', 'CUF')->firstOrFail(), 'qty' => 2, 'requires_embroidery' => false, 'requires_print' => false, 'is_critical' => false],
            ['part' => TrcPart::where('code', 'PKT')->firstOrFail(), 'qty' => 1, 'requires_embroidery' => false, 'requires_print' => false, 'is_critical' => false],
        ]);

        foreach ($garmentParts as $gp) {
            TrcStylePart::updateOrCreate(
                ['style_id' => $style->id, 'part_id' => $gp['part']->id],
                [
                    'qty_per_garment' => $gp['qty'], 'requires_embroidery' => $gp['requires_embroidery'],
                    'requires_print' => $gp['requires_print'], 'is_critical' => $gp['is_critical'], 'created_by' => $this->user->id,
                ]
            );
        }

        $lines = collect(['SHIRT-L1', 'SHIRT-L2', 'SHIRT-L3', 'SHIRT-L4'])->map(
            fn ($code, $i) => TrcLine::firstOrCreate(['code' => $code], [
                'name' => 'Shirt Line ' . ($i + 1), 'floor' => '3rd Floor', 'capacity_per_hour' => 150, 'is_active' => true, 'created_by' => $this->user->id,
            ])
        );

        $operators = collect(range(1, 12))->map(
            fn ($n) => TrcOperator::firstOrCreate(['card_no' => 'SHIRT-OP-' . str_pad($n, 3, '0', STR_PAD_LEFT)], [
                'name' => 'Shirt Line Operator ' . $n, 'line_id' => $lines[$n % $lines->count()]->id, 'designation' => 'Sewing Operator',
                'grade' => 'A', 'joining_date' => now()->subYears(1), 'is_active' => true, 'created_by' => $this->user->id,
            ])
        );

        $embVendor = TrcVendor::firstOrCreate(['code' => 'VEN-EMB-2'], ['name' => 'Chest Embroidery House', 'type' => 'embroidery', 'contact' => '01711111111', 'is_active' => true, 'created_by' => $this->user->id]);
        $printVendor = TrcVendor::firstOrCreate(['code' => 'VEN-PRN'], ['name' => 'Back Panel Print House', 'type' => 'print', 'contact' => '01722222222', 'is_active' => true, 'created_by' => $this->user->id]);

        $fabricWh = TrcWarehouse::firstOrCreate(['code' => 'WH-FAB'], ['name' => 'Fabric Warehouse', 'type' => 'fabric', 'is_active' => true, 'created_by' => $this->user->id]);
        $fgWh = TrcWarehouse::firstOrCreate(['code' => 'WH-FG'], ['name' => 'Finished Goods Warehouse', 'type' => 'fg', 'is_active' => true, 'created_by' => $this->user->id]);
        $fabricLoc = TrcLocation::firstOrCreate(['warehouse_id' => $fabricWh->id, 'code' => 'FAB-B1'], ['name' => 'Fabric Rack B1', 'is_active' => true, 'created_by' => $this->user->id]);
        $fgLoc = TrcLocation::firstOrCreate(['warehouse_id' => $fgWh->id, 'code' => 'FG-B1'], ['name' => 'FG Rack B1', 'is_active' => true, 'created_by' => $this->user->id]);

        return [
            'buyer' => $buyer, 'style' => $style, 'colors' => $colors, 'sizes' => $sizes,
            'season' => TrcSeason::firstOrFail(), 'product' => TrcProduct::firstOrFail(), 'sizeGroup' => $sizeGroup,
            'fabric' => $fabric, 'front' => $front, 'back' => $back,
            'garmentParts' => $garmentParts->pluck('part')->values(),
            'lines' => $lines, 'operators' => $operators,
            'embVendor' => $embVendor, 'printVendor' => $printVendor,
            'fabricLocation' => $fabricLoc, 'fgLocation' => $fgLoc,
            'defectTypes' => TrcDefectType::all()->keyBy('code'),
        ];
    }

    // ------------------------------------------------------------------
    // P2 — Production Plan (2000 pcs: 700 / 650 / 650 across 3 POs)
    // ------------------------------------------------------------------

    private function seedPlan(array $m): TrcProductionPlan
    {
        $plan = TrcProductionPlan::create([
            'plan_no' => app(PlanNumberService::class)->next(),
            'buyer_id' => $m['buyer']->id, 'product_id' => $m['product']->id, 'season_id' => $m['season']->id,
            'size_group_id' => $m['sizeGroup']->id, 'up_date' => now()->toDateString(),
            'order_ref' => 'SHIRT-ORDER-2000', 'status' => 'draft',
            'remarks' => '2000 pcs formal shirt — 3 colors x 5 sizes, embroidery front / print back',
            'created_by' => $this->user->id,
        ]);

        $poTotals = [700, 650, 650];
        $sizeIds = $m['sizes']->pluck('id')->all();

        $styleData = [
            'style_id' => $m['style']->id, 'style_name' => $m['style']->name, 'style_no' => $m['style']->style_no,
            'styling_confirmed' => 'yes', 'lines' => [],
        ];

        foreach ($m['colors'] as $i => $color) {
            $perSize = intdiv($poTotals[$i], count($sizeIds));
            $sizes = [];
            foreach ($sizeIds as $sizeId) {
                $sizes[$sizeId] = $perSize;
            }

            $styleData['lines'][] = [
                'po_number' => 'SHIRT-PO-' . (500001 + $i),
                'color_id' => $color->id, 'fabric_id' => $m['fabric']->id,
                'sample_rcv_status' => 'yes', 'trim_card_rcv_status' => 'yes',
                'plan_cut_date' => now()->subDays(12)->toDateString(),
                'sewing_start_date' => now()->subDays(9)->toDateString(),
                'sewing_close_date' => now()->subDays(1)->toDateString(),
                'finishing_start_date' => now()->subDays(1)->toDateString(),
                'finishing_close_date' => now()->toDateString(),
                'fri_date' => now()->toDateString(),
                'shipment_date' => now()->subDays(1)->toDateString(),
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
                'receipt_no' => $documentNumbers->nextReceiptNo(), 'challan_no' => 'SHIRT-CH-' . $planLine->po_number,
                'supplier' => 'Demo Cotton Mills Ltd.', 'receipt_date' => now()->subDays(16)->toDateString(),
                'remarks' => 'Demo receipt for shirt order', 'created_by' => $this->user->id,
            ]);

            $item = $receipt->items()->create([
                'plan_line_id' => $planLine->id, 'fabric_id' => $m['fabric']->id,
                'lot' => 'LOT-' . $planLine->po_number, 'received_qty' => 900, 'uom' => 'yds',
            ]);

            $rolls = [];
            foreach (range(1, 4) as $n) {
                $code = $documentNumbers->nextRollCode($plan->plan_no);
                $roll = $item->rolls()->create([
                    'plan_line_id' => $planLine->id, 'roll_no' => 'R' . $n, 'code' => $code,
                    'shade' => 'Standard', 'batch_lot' => 'LOT-' . $planLine->po_number, 'qty' => 225, 'uom' => 'yds',
                    'width' => 58, 'gsm' => 120, 'location_id' => $m['fabricLocation']->id,
                    'qc_status' => 'pending', 'balance_qty' => 225, 'status' => 'in_store', 'created_by' => $this->user->id,
                ]);
                $barcodes->issue($roll, $code, 'fabric_roll');
                $rolls[] = $roll;
            }

            foreach ($rolls as $index => $roll) {
                $reject = $index === 3; // last roll of every PO deliberately rejected
                $inspectionService->inspect($roll, [
                    'inspection_date' => now()->subDays(15)->toDateString(), 'inspected_qty' => 225,
                    'shade_result' => $reject ? 'fail' : 'pass', 'width_result' => 'pass',
                    'gsm_result' => 'pass', 'shrinkage_result' => $reject ? 'fail' : 'pass',
                    'result' => $reject ? 'reject' : 'pass',
                    'remarks' => $reject ? 'Demo — rejected for shade + shrinkage' : 'Demo — clean roll',
                    'defects' => $reject ? [['defect_type_id' => $m['defectTypes']['FABRIC-SHADE_VARIATION']->id ?? null, 'point_value' => 4, 'qty' => 3, 'position' => 'Full roll']] : [],
                ], $this->user);
            }

            $passedRolls = array_slice($rolls, 0, 3);
            $issue = $issueService->issue([
                'plan_line_id' => $planLine->id, 'issue_date' => now()->subDays(14)->toDateString(),
                'received_by' => $this->user->id, 'remarks' => 'Demo issue to cutting',
                'items' => collect($passedRolls)->map(fn ($r) => ['fabric_roll_id' => $r->id, 'issued_qty' => 225])->all(),
            ], $this->user, $documentNumbers);

            $issues[$planLine->id] = $issue;
        }

        return $issues;
    }

    // ------------------------------------------------------------------
    // P5 — Cutting, Part Labels & Bundling (all 8 shirt parts)
    // ------------------------------------------------------------------

    private function seedCutting(TrcProductionPlan $plan, array $fabricIssues, array $m): array
    {
        $cuttingService = app(CuttingService::class);
        $bundleGen = app(BundleGenerationService::class);
        $cuttings = [];

        // Cuff is cut two-up per garment (two cuffs per shirt); every other
        // part is one-up.
        $qtyPerGarment = fn ($part) => $part->code === 'CUF' ? 2 : 1;

        foreach ($this->planLines($plan) as $i => $planLine) {
            $orderQtyPerSize = (int) $planLine->sizes->first()->order_qty;
            $items = [];
            foreach ($m['sizes'] as $sizeIndex => $size) {
                foreach ($m['garmentParts'] as $part) {
                    $overCut = ($i === 0 && $sizeIndex === 0 && $part->id === $m['front']->id);
                    $cutQty = $orderQtyPerSize * $qtyPerGarment($part);
                    $items[] = ['part_id' => $part->id, 'size_id' => $size->id, 'cut_qty' => $overCut ? $cutQty + 5 : $cutQty];
                }
            }

            $cutting = $cuttingService->create([
                'plan_line_id' => $planLine->id, 'cut_date' => now()->subDays(11)->toDateString(),
                'table_no' => 'T-' . ($i + 1), 'lay_no' => 'L-' . ($i + 1), 'marker_length' => 14.2, 'layer_qty' => 60,
                'fabric_issue_id' => $fabricIssues[$planLine->id]->id, 'remarks' => 'Demo shirt cutting',
                'items' => $items,
            ], $this->user, canApproveExtra: true);

            $bundleGen->generate($cutting, bundleSize: 100);

            $cuttings[] = $cutting;
        }

        return $cuttings;
    }

    // ------------------------------------------------------------------
    // P6 — Bundle QC + Replacement Cutting
    // ------------------------------------------------------------------

    private function seedBundleQc(array $cuttings, array $m): void
    {
        $bundleQc = app(BundleQcService::class);
        $replacementSvc = app(ReplacementCuttingService::class);

        // Rotated across the shortage bundles so the shortage isn't always
        // pinned to one cause — real floors see miscuts, wrong sizes, and
        // missing notches in a mix.
        $cuttingDefects = ['CUTTING-MISCUT', 'CUTTING-WRONG_SIZE', 'CUTTING-NOTCH_MISSING'];

        $bundles = TrcBundle::whereIn('cutting_id', collect($cuttings)->pluck('id'))->orderBy('id')->get();

        foreach ($bundles as $index => $bundle) {
            if ($index % 8 === 0) {
                // Deliberate shortage — reject qty + defect line item, then
                // a replacement-cutting cycle closes the gap.
                $defectCode = $cuttingDefects[$index % count($cuttingDefects)];
                $shortfall = min(4, max(1, intdiv($bundle->bundle_qty, 10)));
                $passQty = $bundle->bundle_qty - $shortfall - 1;
                $bundleQc->inspect($bundle, [
                    'inspection_date' => now()->subDays(10)->toDateString(),
                    'pass_qty' => $passQty, 'reject_qty' => 1, 'rework_qty' => 0,
                    'remarks' => 'Demo — shortage, needs replacement cutting',
                    'defects' => [['defect_type_id' => $m['defectTypes'][$defectCode]->id ?? null, 'qty' => 1]],
                ], $this->user);

                $bundle->refresh();
                if ($bundle->shortageQty() > 0) {
                    $shortage = $bundle->shortageQty();
                    $request = $bundle->replacementCuttings()->latest('id')->first()
                        ?? $replacementSvc->raiseOrUpdate($bundle, $shortage, $this->user);
                    $replacementSvc->recordCut($request, $shortage, $this->user);
                    $bundleQc->inspect($bundle, [
                        'inspection_date' => now()->subDays(9)->toDateString(),
                        'pass_qty' => $shortage, 'reject_qty' => 0, 'rework_qty' => 0,
                        'remarks' => 'Demo — replacement pieces received & passed', 'defects' => [],
                    ], $this->user);
                }
            } elseif ($index % 17 === 3) {
                // A slice of otherwise-clean bundles still carries a couple
                // of rework-grade pieces (loose thread ends, minor slub) —
                // caught and fixed on the spot, not rejected.
                $reworkQty = min(2, max(1, intdiv($bundle->bundle_qty, 40)));
                $bundleQc->inspect($bundle, [
                    'inspection_date' => now()->subDays(10)->toDateString(),
                    'pass_qty' => $bundle->bundle_qty - $reworkQty, 'reject_qty' => 0, 'rework_qty' => $reworkQty,
                    'remarks' => 'Demo — minor rework on spot',
                    'defects' => [['defect_type_id' => $m['defectTypes']['FABRIC-SLUB']->id ?? null, 'qty' => $reworkQty]],
                ], $this->user);
            } else {
                $bundleQc->inspect($bundle, [
                    'inspection_date' => now()->subDays(10)->toDateString(),
                    'pass_qty' => $bundle->bundle_qty, 'reject_qty' => 0, 'rework_qty' => 0,
                    'remarks' => 'Demo — clean pass', 'defects' => [],
                ], $this->user);
            }
        }
    }

    // ------------------------------------------------------------------
    // P7 — Embroidery (Front) + Print (Back)
    // ------------------------------------------------------------------

    private function seedPartProcess(TrcProductionPlan $plan, array $m): void
    {
        $jobs = app(PartProcessJobService::class);
        $qc = app(PartProcessQcService::class);

        foreach ($this->planLines($plan) as $planLine) {
            foreach ([
                ['type' => 'embroidery', 'partId' => $m['front']->id, 'vendor' => $m['embVendor'], 'defectCode' => 'EMBROIDERY-WRONG_PLACEMENT', 'reworkCode' => 'EMBROIDERY-THREAD_BREAK'],
                ['type' => 'print', 'partId' => $m['back']->id, 'vendor' => $m['printVendor'], 'defectCode' => 'PRINT-OFF_PLACEMENT', 'reworkCode' => 'PRINT-CRACKING'],
            ] as $cfg) {
                $bundles = TrcBundle::where('plan_line_id', $planLine->id)->where('part_id', $cfg['partId'])->where('status', 'complete')->get();
                if ($bundles->isEmpty()) {
                    continue;
                }

                $job = $jobs->createJob([
                    'process_type' => $cfg['type'], 'is_inhouse' => false, 'vendor_id' => $cfg['vendor']->id,
                    'plan_line_id' => $planLine->id, 'issue_date' => now()->subDays(8)->toDateString(),
                    'expected_return_date' => now()->subDays(6)->toDateString(),
                    'remarks' => 'Demo ' . $cfg['type'] . ' job',
                ], $this->user);

                $items = $bundles->map(fn ($b) => $jobs->issueBundle($job, $b, $this->user));
                foreach ($items as $item) {
                    $jobs->receive($item, $item->issue_qty, 0, 0, $this->user);
                }

                foreach ($items as $index => $item) {
                    $item->refresh();
                    if ($index === 0) {
                        $rejectQty = min(1, $item->receive_qty);
                        $qc->inspect($item, [
                            'pass_qty' => $item->receive_qty - $rejectQty, 'reject_qty' => $rejectQty, 'rework_qty' => 0,
                            'remarks' => 'Demo — ' . $cfg['type'] . ' defect',
                            'defects' => [['defect_type_id' => $m['defectTypes'][$cfg['defectCode']]->id ?? null, 'qty' => $rejectQty]],
                        ], $this->user);

                        $bundle = TrcBundle::find($item->bundle_id);
                        if ($bundle && $bundle->shortageQty() > 0) {
                            $shortage = $bundle->shortageQty();
                            $request = $bundle->replacementCuttings()->latest('id')->first();
                            if ($request) {
                                app(ReplacementCuttingService::class)->recordCut($request, $shortage, $this->user);
                                app(BundleQcService::class)->inspect($bundle, [
                                    'inspection_date' => now()->subDays(7)->toDateString(),
                                    'pass_qty' => $shortage, 'reject_qty' => 0, 'rework_qty' => 0,
                                    'remarks' => 'Demo — post-' . $cfg['type'] . '-reject replacement received', 'defects' => [],
                                ], $this->user);
                            }
                        }
                    } elseif ($index === 1 && $item->receive_qty > 2) {
                        // A second, milder issue — caught and sent back for
                        // touch-up rather than scrapped outright.
                        $reworkQty = min(2, $item->receive_qty);
                        $qc->inspect($item, [
                            'pass_qty' => $item->receive_qty - $reworkQty, 'reject_qty' => 0, 'rework_qty' => $reworkQty,
                            'remarks' => 'Demo — ' . $cfg['type'] . ' touch-up needed',
                            'defects' => [['defect_type_id' => $m['defectTypes'][$cfg['reworkCode']]->id ?? null, 'qty' => $reworkQty]],
                        ], $this->user);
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
    }

    // ------------------------------------------------------------------
    // P8 — Sewing Input + Output Scan
    // ------------------------------------------------------------------

    private function seedSewing(TrcProductionPlan $plan, array $m): void
    {
        $sewingInput = app(SewingInputService::class);
        $sewingOutput = app(SewingOutputService::class);
        $assignments = app(OperatorLineAssignmentService::class);

        $piecesPerLine = intdiv(self::PIECES_TO_FULL_PIPELINE, $this->planLines($plan)->count());

        foreach ($this->planLines($plan) as $lineIndex => $planLine) {
            $line = $m['lines'][$lineIndex % $m['lines']->count()];
            $operator = $m['operators'][$lineIndex % $m['operators']->count()];

            // Input every complete bundle for this PO to its assigned
            // line — this is what "unlocks" garment output scanning for
            // the whole PO on that line (see P8's own design notes).
            $bundles = TrcBundle::where('plan_line_id', $planLine->id)->where('status', 'complete')->get();
            foreach ($bundles as $bundle) {
                try {
                    $sewingInput->scanIn($bundle, $line, $operator, $this->user);
                } catch (\RuntimeException $e) {
                    continue;
                }
            }

            $garments = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'created')
                ->orderBy('id')
                ->limit($piecesPerLine)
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
    // P9 — Sewing QC
    // ------------------------------------------------------------------

    private function seedSewingQc(TrcProductionPlan $plan, array $m): void
    {
        $qc = app(SewingQcService::class);

        // A realistic spread of stitch-line defects rather than one code
        // repeated for every reject/rework.
        $defectCodes = ['SEWING-BROKEN_STITCH', 'SEWING-SKIP_STITCH', 'SEWING-OPEN_SEAM', 'SEWING-UNEVEN_HEM', 'SEWING-MEASUREMENT_OUT', 'SEWING-PUCKERING', 'SEWING-WRONG_THREAD'];
        $defectFor = fn ($i) => $m['defectTypes'][$defectCodes[$i % count($defectCodes)]] ?? null;

        $eligible = TrcGarmentUnit::whereHas('planLineSize.planLine', fn ($q) => $q->whereIn('id', $this->planLines($plan)->pluck('id')))
            ->where('current_stage', 'sewing')
            ->orderBy('id')
            ->get();

        // Only ~85% of what's sewn has reached QC by this snapshot — the
        // rest is genuinely still queued at the sewing stage, same as a
        // real floor mid-shift.
        $garments = $eligible->take((int) floor($eligible->count() * 0.85));

        foreach ($garments as $index => $garment) {
            $defect = $defectFor($index);
            if ($index % 15 === 1) {
                $qc->inspectPiece($garment, 'rework', [['defect_type_id' => $defect?->id, 'qty' => 1]], $this->user);
                $garment->refresh();
                $qc->inspectPiece($garment, 'pass_after_rework', [], $this->user);
            } elseif ($index % 15 === 2) {
                $qc->inspectPiece($garment, 'reject', [['defect_type_id' => $defect?->id, 'qty' => 1]], $this->user);
            } else {
                $qc->inspectPiece($garment, 'pass', [], $this->user);
            }
        }

        foreach ($this->planLines($plan) as $lineIndex => $planLine) {
            $line = $m['lines'][$lineIndex % $m['lines']->count()];
            // Two hour-slots per line, with the second slot showing a
            // slightly worse ratio — a believable dip after a machine
            // adjustment or a shift changeover, not a flat repeat.
            $batches = [
                ['hour_slot' => 3, 'inspected_qty' => 42, 'pass_qty' => 37, 'rework_qty' => 4, 'reject_qty' => 1],
                ['hour_slot' => 4, 'inspected_qty' => 38, 'pass_qty' => 30, 'rework_qty' => 5, 'reject_qty' => 3],
            ];
            foreach ($batches as $bi => $batch) {
                $defect = $defectFor($lineIndex + $bi);
                $qc->inspectBatch([
                    'line_id' => $line->id, 'plan_line_id' => $planLine->id, 'size_id' => $m['sizes'][$bi % $m['sizes']->count()]->id,
                    'inspection_date' => now()->subDays($bi)->toDateString(), 'hour_slot' => $batch['hour_slot'],
                    'inspected_qty' => $batch['inspected_qty'], 'pass_qty' => $batch['pass_qty'],
                    'rework_qty' => $batch['rework_qty'], 'reject_qty' => $batch['reject_qty'],
                    'remarks' => 'Demo inline traffic-light batch',
                    'defects' => [['defect_type_id' => $defect?->id, 'qty' => $batch['rework_qty'] + $batch['reject_qty']]],
                ], $this->user);
            }
        }
    }

    // ------------------------------------------------------------------
    // P11 — Finishing + Internal Final QC (AQL)
    // ------------------------------------------------------------------

    private function seedFinishing(TrcProductionPlan $plan): void
    {
        $finishing = app(FinishingService::class);

        $eligible = TrcGarmentUnit::whereHas('planLineSize.planLine', fn ($q) => $q->whereIn('id', $this->planLines($plan)->pluck('id')))
            ->where('current_stage', 'sewing_qc')
            ->orderBy('id')
            ->get();

        // Finishing lags sewing QC by a day or so on a real floor — only
        // ~80% of what cleared sewing QC has been finished so far.
        $garments = $eligible->take((int) floor($eligible->count() * 0.8));

        foreach ($garments as $index => $garment) {
            try {
                $record = $finishing->scanIn($garment, $this->user);
            } catch (\RuntimeException $e) {
                continue;
            }

            if ($index % 20 === 3) {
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
                ->where('current_stage', 'finishing_qc')->count();
            if ($offeredQty < 2) {
                continue;
            }

            $service->inspect([
                'plan_line_id' => $planLine->id, 'inspection_date' => now()->toDateString(),
                'offered_qty' => $offeredQty, 'aql_level' => 2.5,
                'critical_found' => 0, 'major_found' => 0, 'minor_found' => 1,
                'remarks' => 'Demo internal final AQL inspection', 'defects' => [],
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

        foreach ($this->planLines($plan) as $poIndex => $planLine) {
            $availableQty = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'finishing_qc')->count();
            if ($availableQty < 2) {
                continue;
            }

            if ($poIndex === 0) {
                // PO-1 (Black): clean AQL pass on the first inspection — not
                // every shipment needs a corrective-action cycle.
                $inspection = $inspectionSvc->create([
                    'plan_line_id' => $planLine->id, 'buyer_id' => null, 'inspector_name' => 'Demo Buyer QC',
                    'inspection_type' => 'final', 'inspection_date' => now()->toDateString(),
                    'offered_qty' => $availableQty, 'inspected_qty' => $availableQty,
                    'aql_level' => 2.5, 'sample_size' => min(13, $availableQty),
                    'critical_found' => 0, 'major_found' => 0, 'minor_found' => 1,
                    'result' => 'approved', 'report_ref' => 'SHIRT-RPT-1-' . $planLine->po_number,
                    'remarks' => 'Demo — passed first-time AQL', 'defects' => [],
                ], null, $this->user);

                $approvalSvc->approve($inspection, [
                    'approved_qty' => $availableQty, 'hold_qty' => 0, 'rejected_qty' => 0, 'released_qty' => $availableQty,
                    'corrective_action' => null, 're_inspection_required' => false,
                ], $this->user);

                continue;
            }

            // PO-2 (White) / PO-3 (Navy Blue): hold for corrective action,
            // then a re-inspection — PO-3 comes back worse (more majors) and
            // loses more pieces to a hard reject on release.
            $majorFound = $poIndex === 1 ? 2 : 4;
            $minorFound = $poIndex === 1 ? 3 : 5;
            $rejectOnRelease = $poIndex === 1 ? 2 : 5;

            $hold = $inspectionSvc->create([
                'plan_line_id' => $planLine->id, 'buyer_id' => null, 'inspector_name' => 'Demo Buyer QC',
                'inspection_type' => 'final', 'inspection_date' => now()->toDateString(),
                'offered_qty' => $availableQty, 'inspected_qty' => $availableQty,
                'aql_level' => 2.5, 'sample_size' => min(13, $availableQty),
                'critical_found' => 0, 'major_found' => $majorFound, 'minor_found' => $minorFound,
                'result' => 'hold', 'report_ref' => 'SHIRT-RPT-1-' . $planLine->po_number,
                'remarks' => 'Demo — hold for corrective action', 'defects' => [],
            ], null, $this->user);

            $approvalSvc->approve($hold, [
                'approved_qty' => 0, 'hold_qty' => $availableQty, 'rejected_qty' => 0, 'released_qty' => 0,
                'corrective_action' => 'Re-press collar, re-check embroidery/print alignment.',
                're_inspection_required' => true,
            ], $this->user);

            $reInspection = $inspectionSvc->createReInspection($hold, [
                'inspection_type' => 'fri', 'inspection_date' => now()->toDateString(),
                'offered_qty' => $availableQty, 'inspected_qty' => $availableQty,
                'aql_level' => 2.5, 'sample_size' => min(13, $availableQty),
                'critical_found' => 0, 'major_found' => 0, 'minor_found' => 1,
                'result' => 'approved', 'report_ref' => 'SHIRT-RPT-2-' . $planLine->po_number,
                'remarks' => 'Demo — corrective action verified', 'defects' => [],
            ], null, $this->user);

            $releaseQty = max(0, $availableQty - $rejectOnRelease);
            $approvalSvc->approve($reInspection, [
                'approved_qty' => $releaseQty, 'hold_qty' => 0, 'rejected_qty' => $rejectOnRelease, 'released_qty' => $releaseQty,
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
            $qcCleared = TrcGarmentUnit::whereHas('planLineSize', fn ($q) => $q->where('plan_line_id', $planLine->id))
                ->where('current_stage', 'finishing_qc')->orderBy('id')->get();
            if ($qcCleared->isEmpty()) {
                continue;
            }

            // Packing trails buyer/final QC clearance by a day — only
            // ~75% of what's cleared has actually been packed into cartons
            // yet, the rest is genuinely awaiting the packing line.
            $packable = $qcCleared->take((int) floor($qcCleared->count() * 0.75));
            if ($packable->isEmpty()) {
                continue;
            }

            $packingList = $listSvc->create(['plan_line_id' => $planLine->id, 'pack_type' => 'ratio', 'pack_date' => now()->toDateString()], $this->user);
            $listSvc->setRatios($packingList, $m['sizes']->map(fn ($size) => ['size_id' => $size->id, 'color_id' => null, 'ratio_qty' => 10])->all(), $this->user);

            $carton = $cartonSvc->openCarton($packingList, $this->user);
            $packedInCurrent = 0;

            foreach ($packable as $garment) {
                try {
                    $cartonSvc->scanGarmentIntoCarton($carton, $garment, $this->user);
                    $packedInCurrent++;
                } catch (\RuntimeException $e) {
                    if ($packedInCurrent > 0) {
                        $carton = $cartonSvc->closeCarton($carton, ['gross_weight' => 8.5, 'net_weight' => 7.8, 'length' => 50, 'width' => 40, 'height' => 35], $this->user);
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
                $carton = $cartonSvc->closeCarton($carton, ['gross_weight' => 5.0, 'net_weight' => 4.4, 'length' => 45, 'width' => 35, 'height' => 30], $this->user);
                $cartons[] = $carton;
            }

            if (! empty($cartons)) {
                $first = end($cartons)->fresh();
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
                // fine if this PO's lot is thin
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

        // PO-1 (Black): normal dispatch — realistic partial shipment.
        $poCartons = fn ($planLineId) => collect($received)->filter(fn ($c) => $c->packingList->plan_line_id === $planLineId);

        $first = $planLines->get(0);
        if ($first && $poCartons($first->id)->isNotEmpty()) {
            $shipment = $shipSvc->createShipment([
                'plan_line_id' => $first->id, 'buyer_id' => $m['buyer']->id,
                'invoice_no' => 'SHIRT-INV-1', 'lc_no' => 'SHIRT-LC-1', 'bl_no' => 'SHIRT-BL-1',
                'ex_factory_date' => now()->toDateString(), 'shipment_date' => now()->toDateString(),
                'destination' => 'Rotterdam, Netherlands', 'remarks' => 'Demo shirt shipment — Black',
            ], $this->user);
            foreach ($poCartons($first->id) as $c) {
                $shipSvc->addCarton($shipment, $c, $this->user);
            }
            $shipSvc->dispatch($shipment, $this->user);
        }

        // PO-2 (White): manual short-close — buyer accepted the balance short.
        $second = $planLines->get(1);
        if ($second && $second->status !== 'closed') {
            $shipSvc->shortClose($second, 'Demo — buyer accepted short-shipment of the balance qty (White).', $this->user);
        }

        // PO-3 (Navy Blue): deliberately left packed-but-not-shipped, to
        // show an order still awaiting dispatch in the reports/dashboard.
    }

    // ------------------------------------------------------------------
    // P16 — Daily Line Targets (drives the KPI dashboard/report for this order)
    // ------------------------------------------------------------------

    private function seedDailyTargets(TrcProductionPlan $plan, array $m): void
    {
        $planLine = $this->planLines($plan)->first();

        // Plan-level targets, one row per stage — the order-wide achievement
        // % the dashboard shows when nothing more specific is filtered.
        $planStageTargets = [
            'cutting' => 700, 'embroidery' => 260, 'printing' => 260,
            'sewing' => 340, 'finishing' => 300, 'buyer_qc' => 260, 'packing' => 220,
        ];

        // Six days of history, each day's target nudged up/down slightly
        // (holiday-adjacent dip, a strong recovery day) instead of a flat
        // repeated number — the same shape a real planning sheet has.
        $dayFactor = [0 => 1.0, 1 => 0.9, 2 => 0.75, 3 => 1.05, 4 => 0.6, 5 => 1.0];

        foreach ($dayFactor as $daysAgo => $factor) {
            $date = now()->subDays($daysAgo)->toDateString();

            foreach ($planStageTargets as $stage => $target) {
                TrcDailyTarget::firstOrCreate(
                    ['date' => $date, 'stage' => $stage, 'plan_line_id' => $planLine?->id, 'line_id' => null, 'department_id' => null],
                    ['target_qty' => (int) round($target * $factor), 'set_by' => $this->user->id]
                );
            }

            // Per-line sewing targets — each shirt line has its own
            // capacity-driven target, not a uniform split.
            foreach ($m['lines'] as $lineIndex => $line) {
                $baseTarget = [95, 80, 70, 60][$lineIndex % 4];
                TrcDailyTarget::firstOrCreate(
                    ['date' => $date, 'stage' => 'sewing', 'plan_line_id' => null, 'line_id' => $line->id, 'department_id' => null],
                    ['target_qty' => (int) round($baseTarget * $factor), 'set_by' => $this->user->id]
                );
            }
        }
    }
}
