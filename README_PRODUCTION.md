# Production Trace — Garments Production ERP/MES Module

A composer package (`mestiaque/production-trace`) implementing the **barcode-level, phase-by-phase production
lifecycle** for a garments manufacturing ERP — fabric receive through shipment — as specified in
[`src/work/prompt.md`](src/work/prompt.md) (the detailed module spec) and
[`src/work/GARMENTS_ERP_MASTER_PROMPT.md`](src/work/GARMENTS_ERP_MASTER_PROMPT.md) (the overall ERP vision).
It depends on `mestiaque/merchandising-trace` for buyer/style/order/color/size master data and is meant to be
installed into a host Laravel app (this repo has no host app of its own — `src/work/` documents the conventions
it must follow).

## 1. Install

```bash
composer require mestiaque/production-trace
php artisan migrate
php artisan db:seed --class="ME\ProductionTrace\Database\Seeders\TrcMasterSeeder"
```

`ProductionTraceServiceProvider` auto-registers routes (`src/routes/web.php`, `src/routes/api.php`), views
(`production-trace::` namespace), migrations, and merges two things into the host app's existing config at boot:

- `config('sidebar')` — appends this package's menu tree (`src/Config/sidebar.php`) to the host's sidebar array.
- `config('permission')['modules']['PRODUCTION_TRACE']` — appends this package's permission definitions
  (`src/Config/permission.php`) to the host's Roles Setup screen.

Both merges are **additive** — they never touch the host's own config. Nothing in this package renders its own
layout; every view `@extends(adminTheme() . 'layouts.app')`, the host's existing master layout.

Roles are **not created by this package** — they're checkbox-based rows in the host app's own `permissions` table,
configured through its "Roles Setup" screen (or seeded there — see the host app's own `RoleSeeder` for the
Merchandiser / IE Plan / Production role split used against this package's permissions).

## 2. Permission modules (`src/Config/permission.php`)

Every permission string is `<module_key>.<action_key>`, e.g. `trc_cutting.approve`. Modules, grouped by where they
sit in the production flow:

| Group | Modules |
|---|---|
| Masters | `trc_season`, `trc_product`, `trc_size_group`, `trc_fabric`, `trc_trim`, `trc_part`, `trc_style_part`, `trc_line`, `trc_operator`, `trc_department`, `trc_defect_type`, `trc_vendor`, `trc_warehouse`, `trc_location`, `trc_machine`, `trc_workflow_stage`, `trc_style_workflow` |
| Planning | `trc_production_plan`, `trc_production_plan_import`, `trc_capacity_plan` |
| Fabric | `trc_fabric_receipt`, `trc_fabric_inspection`, `trc_fabric_issue` |
| Cutting/Bundling | `trc_cutting`, `trc_bundle_qc`, `trc_replacement_cutting` |
| Embroidery/Print | `trc_part_process` |
| Sewing | `trc_sewing_input`, `trc_sewing_output`, `trc_sewing_board`, `trc_sewing_qc` |
| Wash/Garment Print | `trc_garment_process` |
| Finishing/QC | `trc_finishing`, `trc_internal_final_qc`, `trc_buyer_inspection`, `trc_buyer_approval` |
| Packing/FG/Dispatch | `trc_packing_list`, `trc_carton`, `trc_fg_receipt`, `trc_fg_stock`, `trc_shipment` |
| Scan/Reports | `trc_barcode`, `trc_reports` |

The three roles this rollout ships with (seeded in the host app, not this package):

- **Merchandiser** — everything in `merchandising-trace`'s `MERCHANDISING_TRACE` modules, plus read-only
  visibility into `trc_production_plan`, `trc_buyer_inspection`, `trc_shipment`, `trc_fg_stock`.
- **IE Plan** — `trc_production_plan`(+approve), `trc_production_plan_import`, `trc_capacity_plan`,
  `trc_style_workflow`, `trc_sewing_board`, and the line/operator/machine/workflow-stage masters.
- **Production** — every shop-floor execution module (fabric → cutting → sewing → QC → packing → FG →
  shipment), view-only on the plan/board IE Plan owns.

## 3. Module walkthrough (build phases, `src/work/prompt.md` §16)

| Phase | What it is | Key classes |
|---|---|---|
| P1 | Masters, roles, permissions | `Trc*Controller` for every master in §2 above |
| P2 | Production Plan, garment-unit generation | `PlanBuilderService`, `PlanConfirmService`, `TrcProductionPlanImportController` |
| P3 | Barcode engine, universal resolver | `BarcodeService`, `TrcCodeSequence`, `TrcScanController` |
| P4 | Fabric receive → 4-point QC → issue | `FabricInspectionService`, `FabricIssueService` |
| P5 | Cutting, part labels, bundling | `CuttingService`, `BundleGenerationService` |
| P6 | Bundle QC + replacement cutting | `BundleQcService`, `ReplacementCuttingService`, `BundleStageGateService` |
| P7 | Embroidery/print (conditional) | `PartProcessJobService`, `PartProcessQcService` |
| P8 | Sewing input/output, hourly target | `SewingInputService`, `SewingOutputService`, `OperatorLineAssignmentService` |
| P9 | Sewing QC + DHU | `SewingQcService`, `KpiService::dhuPercent` |
| P10 | Washing/garment print (conditional) | `GarmentProcessJobService`, `GarmentProcessQcService`, `GarmentStageGateService` |
| P11 | Finishing + Internal Final QC (AQL) | `FinishingService`, `InternalFinalQcService`, `AqlLookupService` |
| P12 | Buyer QC + Approval/Release | `BuyerInspectionService`, `BuyerApprovalService`, `BuyerApprovalGateService` |
| P13 | Packing + carton barcode | `PackingListService`, `CartonService`, `PackingGateService` |
| P14 | FG store + dispatch/shipment | `FgReceiptService`, `ShipmentService` |
| P15 | Universal scan + traceability + API | `TrcScanController`, `TrcTraceabilityController`, `TrcScanApiController` |
| P16 | Daily Target/DHU report + dashboards | `KpiService`, `DailyKpiReportService`, `TrcReportController` |

### Dynamic routing (§8 of the master prompt)

`StageGateService` (`src/Services/StageGateService.php`) is the single source of truth for "what stage can this
entity move to next" — it is **not** a hard-coded sequence. Route resolution order:

1. `trc_style_workflows` rows for the specific `style_id` (an override for that style).
2. `trc_style_workflows` rows with `style_id = NULL` (a configured system default).
3. `trc_workflow_stages` directly, ordered by `sequence` — the zero-config fallback every install starts with.

A stage flagged `is_optional` (or `is_required = false` on an override) may be skipped; `canMove()` walks forward
from the current stage, collecting every optional stage plus the first required one, so e.g. Washing and Print
can both be skippable while Finishing stays a mandatory eventual stop. Configure per-style routes from
**Masters → Style Workflow Routes** in the sidebar.

### Capacity planning (§8/§9 of the master prompt)

`IECalculationService` implements `Capacity = Available Minutes × Efficiency ÷ SMV` (expressed per-line as
working-minutes-per-operator × headcount) and its inverse (operators required for a target output), plus the
manpower-shortage table from §9. `CapacityPlanningService` persists one line/day computation via
**IE / Capacity Planning (IE)** in the sidebar — capacity, required operators, and shortage are always
server-computed, never hand-entered.

**Known scope limit:** this is *line-level* capacity (one SMV, one headcount, one line), not full operation
bulletin / line-balancing (multiple operations each with their own SMV and machine/operator requirement,
balanced across a line). That's a materially larger IE feature not yet built.

## 4. Barcode formats (`src/work/prompt.md` §4.2)

| Entity | Format | Example |
|---|---|---|
| Production Plan | `PP-{YY}-{seq5}` | `PP-26-00014` |
| Fabric Roll | `FR-{planNo}-{roll4}` | `FR2600014-0007` |
| Cutting | `CUT-{YY}-{seq5}` | `CUT-26-00231` |
| Bundle | `BDL-{cutSeq}-{partCode}-{sizeCode}-{seq3}` | `BDL00231-FRT-S-001` |
| Garment piece | `G{plan3}{style3}{color2}{size2}{serial6}` | `G014A0102S0000007` |
| Carton | `CTN-{plNo}-{seq4}` | `CTN-2600014-0021` |

Codes are generated server-side only, via `BarcodeService::issue()` + a `code_sequences` row locked with
`lockForUpdate()` — never `max(id)+1`. Reprints are logged (`barcode_print_logs`), never silently re-issued.

## 5. Scan API (`POST /api/production-trace/scan`, Sanctum auth)

```json
{"code": "BDL-...", "stage": "bundle_qc", "action": "pass", "idempotency_key": "..."}
```

Currently-supported `{stage, action}` pairs (see `TrcScanApiController`):

| stage | action | Effect |
|---|---|---|
| `sewing` | `in` | Bundle input scan to a line (P8 Screen A) |
| `sewing` | `out` | Garment piece scan-out / assembly complete (P8 Screen B) |
| `sewing_qc` | `pass` / `rework` / `reject` / `pass_after_rework` | Per-piece sewing QC |
| `bundle_qc` | `pass` / `reject` | Quick-decision bundle QC — whole remaining balance in one tap; a qty split still needs the web form |
| `finishing` | `in` | Finishing input scan (P9) — checklist/output still go through the web form |
| `carton` | `pack` | Scan a garment piece into an already-open carton (P13) — pass `carton_id` |
| `fg` | `receive` | Scan a closed carton into FG store (P14) — pass `receipt_id` and `location_id` |
| `part_process` | `issue` | Scan a bundle into an already-created embroidery/print job (P7) — pass `job_id` |
| `part_process` | `receive` | Quick-decision receive — whole balance received clean (no loss/reject); pass `job_id` |
| `part_process_qc` | `pass` / `reject` | Quick-decision embroidery/print QC — whole remaining balance in one tap; pass `job_id` |

Every response includes `idempotency_key` replay protection (a resent offline-queued scan returns the cached
first response and never double-applies). Adding another stage/action pair is a small `match()` addition in
`TrcScanApiController::scan()`, not a new endpoint — **fabric issue** still only has its web-form flow (it's a
multi-roll batch operation, not a single-code scan).

## 6. KPI formulas (`src/work/prompt.md` §16, `KpiService`)

| KPI | Formula |
|---|---|
| Achievement % | `Achievement ÷ Target × 100` |
| DHU % | `Total Defects Found ÷ Total Pieces Inspected × 100` |
| Rework % | `Rework Qty ÷ Inspected(or Produced) Qty × 100` |
| Reject % | `Reject Qty ÷ Inspected(or Produced) Qty × 100` |
| Buyer Approval % | `Buyer Approved Qty ÷ Buyer Inspected Qty × 100` |
| Overall Production Achievement % | `Overall Final Good Output ÷ Overall Planned Target × 100` |

All return `0.0` on a zero denominator rather than dividing by zero, rounded to 2 decimals.

## 7. Testing

This package itself ships no `tests/` directory (it's installed via a path repository into a host app, not run
standalone). Automated coverage lives in the **host app's** test suite —
`tests/Feature/ProductionTraceTest.php` in this rollout's host (`erp-suhana`), run against the real MySQL schema
wrapped in `DatabaseTransactions` (nothing persists). It covers:

- `KpiService`'s formulas
- `BundleStageGateService` — incomplete-bundle block with exact shortage
- `BuyerApprovalGateService` — the packing gate (no release / over-release-balance)
- `StageGateService` — default route + a style-specific override changing the required next stage
- `IECalculationService` / `CapacityPlanningService` — capacity, required-operators, and shortage formulas
- `TrcScanApiController` — bundle QC scan, bundle input scan, finishing input scan, the full embroidery/print
  issue → receive → QC flow (incl. the unflagged-bundle rejection), and idempotency-key replay, all hit as real
  HTTP requests

Run it from the host app: `php artisan test --filter=ProductionTraceTest`.

## 8. Troubleshooting / known gaps

- **`trc_workflow_stages` seed codes must match runtime `current_stage` values exactly.** `printing`/
  `printing_qc` (not `print_garment`/`print_garment_qc`) — `StageGateService` compares these as plain strings.
  If you seeded an older version of `TrcMasterSeeder` before this was fixed, re-check the `code` column against
  what `GarmentProcessJobService`/`GarmentProcessQcService` actually write to `current_stage`.
- **No automated test suite ships inside this package** — see §7. If you fork this into a standalone package
  repo, add an `orchestra/testbench`-based `tests/` here instead of relying on a host app's suite.
- **Capacity planning is line-level, not operation-level** — see §3's note above.
- **The scan API covers 9 stage/action pairs** across P6-P9, P13-P14, not a fully generic dispatcher for every
  module — fabric receipt/issue (P4) is still web-only (it's a multi-roll batch entry, not a single-code scan) —
  see §5.
- **IE is line-level capacity only** — no operation bulletin, skill matrix, or operation-wise line balancing yet
  (GARMENTS_ERP_MASTER_PROMPT.md §8's fuller IE vision). `IECalculationService`/`CapacityPlanningService` cover
  the core `Capacity = Available Minutes × Efficiency ÷ SMV` formula and manpower shortage at the line level only.
- **The Merchandising module** (`merchandising-trace`, buyer → inquiry → style → BOM → costing → sales contract
  → T&A → production handover, per `src/work/merchent.md`) is a separate package/repo — its own implementation
  status hasn't been audited from here.
- **Soft references to `merchandising-trace`** (`buyer_id`, `style_id`, `color_id`, `size_id` on several tables)
  are plain `unsignedBigInteger` columns, not FK-constrained — this package intentionally doesn't hard-depend on
  that package's exact schema shape, but it also means orphaned references aren't caught by the database.
