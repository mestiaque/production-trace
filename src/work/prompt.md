# MASTER BUILD PROMPT — GARMENTS PRODUCTION ERP (LARAVEL)

> **How to use this file**
> Paste this entire document as a single prompt into Claude Code / Cursor / any coding agent, or hand it to a developer.
> It is written to be **self-sufficient**: schema, business rules, screens, validations, barcode standard, scan engine, QC gates, reports and acceptance criteria are all defined here. Nothing should need to be re-explained.
> Build strictly in the order of **Section 16 – Build Phases**. Do not skip the acceptance criteria at the end of each phase.

---

## 1. PROJECT OVERVIEW

Build a **Garments Production ERP module** inside an existing Laravel application. It covers the complete A-to-Z production lifecycle of an apparel order, with **barcode/label based traceability at three levels** — fabric roll, cut-part bundle, and individual garment piece — plus **QC gates that physically block forward movement** until quantities are complete and passed.

### 1.1 Core flow (mandatory sequence)

```
PRODUCTION PLAN (order → styles → PO/colors → sizes → piece labels generated)
        ↓
FABRIC RECEIVE → FABRIC QC (4-point) → FABRIC ROLL BARCODE
        ↓
FABRIC ISSUE TO CUTTING
        ↓
CUTTING (part-wise output) → PART LABEL/BARCODE + BUNDLE BARCODE
        ↓
BUNDLE QC (scan) ──reject──→ REPLACEMENT CUTTING ──→ bundle refilled
        ↓  (bundle must be 100% complete)
EMBROIDERY (only flagged parts) → QC scan
PRINT – PART LEVEL (only flagged parts) → QC scan
        ↓
SEWING / ASSEMBLY (bundle scan-in, line + operator wise)
        → on assembly complete, the pre-generated GARMENT PIECE barcode is applied
        ↓
SEWING QC – inline + endline (DHU)
        ↓
WASHING (if required) → QC
PRINT – GARMENT LEVEL (if required) → QC
        ↓
FINISHING → INTERNAL FINAL QC (AQL)
        ↓
BUYER FINAL QC / INSPECTION
        ↓
BUYER FINAL APPROVAL / RELEASE   ← packing is blocked without this
        ↓
PACKING LIST → CARTON PACKING → CARTON BARCODE
        ↓
FINISHED GOODS STORE → DISPATCH / SHIPMENT
        ↓
DAILY TARGET / ACHIEVEMENT / DHU REPORT (across every stage)
```

### 1.2 Non-negotiable principles

1. **Every stage follows:** `Input/Issue → WIP → QC → Pass/Hold/Rework/Reject → Output/Receive`.
2. **Only QC-passed quantity moves forward.** Enforce in the service layer, not just the UI.
3. **Nothing is hard-coded.** Sizes, colors, parts, defect types, lines, operators, stages and routing are all master-data driven (dynamic).
4. **Every physical movement is a barcode scan** that writes an immutable row to the scan log.
5. **Quantities must always reconcile.** `issued = received + loss + reject` at every hand-off.
6. **Full traceability:** scanning any code (roll / bundle / garment / carton) must show its complete upstream and downstream history.

---

## 2. TECH STACK & PROJECT CONVENTIONS

| Item | Requirement |
|---|---|
| Framework | Laravel 11 or 12 (match the existing app version — **detect it, do not upgrade**) |
| PHP | 8.2+ |
| DB | MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4_unicode_ci` |
| Frontend | Blade + Bootstrap (whatever the existing theme uses) + jQuery |
| Tables | DataTables **server-side processing** on every list screen |
| Selects | Select2 with AJAX search for buyer / style / color / size / line / operator |
| Alerts | SweetAlert2 for confirms, Toastr for flash |
| Auth/ACL | `spatie/laravel-permission` |
| Barcode | `picqer/php-barcode-generator` (Code128) + `milon/barcode` fallback; QR via `simplesoftwareio/simple-qrcode` |
| PDF / Labels | `barryvdh/laravel-dompdf` |
| Excel | `maatwebsite/excel` (import plan, export reports) |
| Audit | `spatie/laravel-activitylog` |

### 2.1 THEME RULE — READ THIS FIRST

> **Do NOT create a new layout, new CSS framework, or new admin template.**
> 1. First, locate the existing master layout (commonly `resources/views/layouts/master.blade.php`, `resources/views/master.blade.php`, or `resources/views/admin/master.blade.php`). **Detect the real path before writing any view.**
> 2. Every new Blade view must `@extends('<detected-master-path>')`.
> 3. Reuse the existing `@section` names (`content`, `title`, `breadcrumb`) and stack names (`@push('css')`, `@push('scripts')` / `@push('js')`) — **detect the real names from an existing view, don't assume**.
> 4. Add menu items into the existing sidebar partial; do not replace the sidebar.
> 5. Reuse existing card / button / form CSS classes so the new module is visually indistinguishable from the current system.
> 6. Do not touch existing tables, migrations, models or routes except to add the new menu entries and route group.

### 2.2 Code conventions

```
app/
├─ Models/Production/                 // all new Eloquent models
├─ Http/Controllers/Production/       // thin controllers only
├─ Http/Requests/Production/          // ALL validation lives here
├─ Services/Production/               // ALL business logic + DB::transaction
├─ Repositories/Production/           // query objects for DataTables
├─ Enums/Production/                  // PHP 8 backed enums for every status
├─ Observers/Production/              // stock & qty roll-ups
├─ Events + Listeners/Production/     // stage completion side-effects
└─ Support/Barcode/                   // code generator + label renderer
resources/views/production/<module>/  // index, create, edit, show, print
routes/production.php                 // included from web.php
database/migrations/                  // one table per migration file
database/seeders/ProductionSeeder.php
```

Rules:
* Controllers must contain **no business logic** — only `$this->service->handle($request->validated())`.
* Every write operation runs inside `DB::transaction()` with `lockForUpdate()` on quantity rows.
* Every status field uses a **backed enum**, never a magic string.
* Every table has `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at` (SoftDeletes) unless stated otherwise.
* Every list endpoint supports server-side DataTables with filters + export.
* Route names: `production.<module>.<action>`. Permission names: `production.<module>.<action>`.

---

## 3. ROLES & PERMISSIONS

Seed these roles with sensible permission sets:

| Role | Access |
|---|---|
| Super Admin | everything |
| Merchandiser | production plan, styles, buyer comms, reports (read-only production) |
| Planning | production plan, targets, routing, dates |
| Store / Fabric | fabric receive, roll entry, issue to cutting |
| Fabric QC | fabric inspection (4-point) |
| Cutting In-charge | cutting entry, bundle creation, label print, replacement cutting |
| Cutting QC | bundle QC scan |
| Embroidery / Print | issue, receive, QC of part-level processes |
| Sewing Supervisor | line input/output, operator assignment, hourly target |
| Sewing QC | inline + endline inspection, DHU entry |
| Washing | wash issue/receive/QC |
| Finishing | finishing input/output, rework |
| Final QC | internal AQL inspection |
| Buyer QC / Inspector | buyer inspection entry + approval/release |
| Packing | packing list, carton packing, carton scan |
| FG Store | FG receipt, location, stock |
| Commercial | dispatch, shipment, documents |
| Management | dashboards + all reports (read-only) |

Permission granularity per module: `view, create, edit, delete, approve, print, scan, export`.

---

## 4. BARCODE & NUMBERING STANDARD

### 4.1 Universal code resolver

Create one table `barcodes` so a **single scan endpoint** can resolve any code:

| Column | Type | Note |
|---|---|---|
| id | bigint PK | |
| code | varchar(64) UNIQUE | the printed value |
| type | enum | `fabric_roll, bundle, garment, carton, operator, line` |
| barcodeable_type / barcodeable_id | morph | target record |
| printed_count | int | how many times reprinted |
| is_active | bool | |

Every barcode-bearing model uses `morphOne(Barcode::class)` and is created through `BarcodeService::issue($model, $type)`.

### 4.2 Code formats

| Entity | Format | Example |
|---|---|---|
| Production Plan | `PP-{YY}-{seq5}` | `PP-26-00014` |
| Fabric Roll | `FR-{planNo}-{roll4}` | `FR2600014-0007` |
| Cutting | `CUT-{YY}-{seq5}` | `CUT-26-00231` |
| Bundle | `BDL-{cutSeq}-{partCode}-{sizeCode}-{seq3}` | `BDL00231-FRT-S-001` |
| Garment piece | `G{plan3}{style3}{color2}{size2}{serial6}` (fixed length, numeric-safe Code128) | `G014A0102S0000007` |
| Carton | `CTN-{plNo}-{seq4}` | `CTN-2600014-0021` |
| Operator card | `OP-{cardNo}` | `OP-10245` |

Rules:
* Codes are generated **server-side only**, inside a transaction, with a dedicated `code_sequences` table (`key`, `year`, `last_no`) locked via `lockForUpdate()` — never `max(id)+1`.
* Codes are immutable once printed.
* Reprint is allowed but must be logged (`printed_count`, `barcode_print_logs` with user + reason).

### 4.3 Label templates (DomPDF, print-ready)

| Label | Size | Contents |
|---|---|---|
| Fabric roll | 100×50 mm | Code128, roll no, fabric code, color, shade, batch, qty, PO |
| Part / bundle | 50×25 mm | Code128, bundle no, style, color, size, part name, qty, cut no |
| Garment piece | 40×20 mm | Code128, garment code, style, color, size |
| Carton | 150×100 mm | Code128 + QR, carton no, PO, style, color, size ratio, qty, gross/net wt, dims, buyer marks |

Each label screen supports: single print, range print, **bulk print by filter**, sheet layout (n-up), and a preview.

---

## 5. COMPLETE DATABASE SCHEMA

> Notation: `PK` primary key, `FK` foreign key, `U` unique, `IDX` index. All FKs are `restrictOnDelete` unless noted. Add composite indexes on every `(parent_id, status)` pair used in lists.

### 5.1 Master data

**buyers** — `id, code U, name, short_name, country, contact_person, email, phone, address, aql_default, is_active`

**seasons** — `id, name, code U, year, is_active`

**products** — `id, code U, name` (Shirt, Pant, T-Shirt, Jacket…)

**styles** — `id, buyer_id FK, product_id FK, style_no U, style_name, description, image, sample_ref, pattern_ref, is_active`
*(A style is master data. The plan references it.)*

**colors** — `id, code U, name, hex, is_active`

**sizes** — `id, code U, name, sort_order, is_active` (XS, S, M, L, XL, 2XL, 3XL — extensible)

**size_groups** / **size_group_items** — reusable size sets per buyer/product.

**fabrics** — `id, fabric_code U, description, composition, gsm, width, construction, supplier_id, uom, is_active`

**trims** — `id, code U, name, type, uom, is_active`

**parts** — `id, code U, name, sort_order, is_active`
Seed: Front (FRT), Back (BCK), Sleeve Left (SLL), Sleeve Right (SLR), Collar (COL), Collar Band (CLB), Cuff (CUF), Yoke (YOK), Placket (PLK), Pocket (PKT), Facing (FAC), Interlining (INT).

**style_parts** — `id, style_id FK, part_id FK, qty_per_garment (default 1), requires_embroidery bool, requires_print bool, is_critical bool, U(style_id, part_id)`
> ⚠️ This table drives the "checkmark after cutting" requirement: only parts flagged here go to embroidery / print.

**lines** — `id, code U, name, floor, capacity_per_hour, supervisor_id FK users, is_active`

**operators** — `id, card_no U, name, line_id FK nullable, designation, grade, barcode, joining_date, is_active`

**departments** — `id, code U, name`

**defect_types** — `id, code U, name, stage enum(fabric,cutting,embroidery,print,sewing,wash,finishing,final), category, severity enum(critical,major,minor), is_active`

**vendors** — `id, code U, name, type enum(embroidery,print,wash,other), contact, is_active`

**warehouses** / **locations** — `id, code U, name, type enum(fabric,wip,fg), parent_id`

**machines** *(optional)* — `id, code U, name, type, line_id`

### 5.2 Production plan (input screen = the uploaded sheet)

**production_plans** *(header — Buyer / Product / Season / Up Date)*
`id, plan_no U, buyer_id FK, product_id FK, season_id FK, up_date date, order_ref, status enum(draft,confirmed,in_production,closed,cancelled), remarks, created_by, updated_by, timestamps, softdeletes`

**plan_styles** *(one row per Style Name group)*
`id, production_plan_id FK, style_id FK nullable, style_name, style_no, styling_confirmed enum(yes,no,partial), styling_note text` *(holds "Similar Styling, collar cut & measurement same pattern use")*`, sort_order`

**plan_lines** *(THE SPREADSHEET ROW: one PO + one color)*
```
id
plan_style_id            FK
sl_no                    int
po_number                varchar U(with plan_style_id)
color_id                 FK
fabric_id                FK nullable
fabric_code              varchar          -- e.g. C24-0148
sample_rcv_status        enum(yes,no)
trim_card_rcv_status     enum(yes,no)
total_order_qty          int              -- auto = sum of plan_line_sizes.qty
-- SEWING PLAN DATE BLOCK --
sample_send_date         date             -- P.P & Size set Sample Send Date
pp_meeting_date          date
plan_cut_date            date             -- PCD
plan_cut_close_date      date
sewing_start_date        date
sewing_close_date        date
finishing_start_date     date
finishing_close_date     date
fri_date                 date             -- Final Random Inspection
shipment_date            date
remarks                  text
status                   enum(pending,in_cutting,in_sewing,in_finishing,inspected,packed,shipped,closed)
```

**plan_line_sizes** *(size breakdown + live progress roll-up)*
```
id, plan_line_id FK, size_id FK, order_qty int,
cut_qty, sewn_qty, finished_qty, passed_qty, approved_qty, packed_qty, shipped_qty, reject_qty  (all int default 0)
U(plan_line_id, size_id)
```
> All progress columns are maintained **only** by observers/services — never edited by hand.

**garment_units** *(one row per piece — the "10 pcs = 10 labels" requirement)*
```
id
plan_line_size_id  FK
code               varchar(40) U      -- printed barcode
serial             int                -- 1..n within the size line
current_stage      enum(created,sewing,sewing_qc,washing,printing,finishing,final_qc,buyer_qc,approved,packed,fg,shipped,rejected)
status             enum(active,rework,rejected,lost)
line_id            FK nullable        -- set at sewing scan
operator_id        FK nullable        -- set at sewing scan
bundle_id          FK nullable        -- source bundle
carton_id          FK nullable
sewn_at, qc_at, finished_at, approved_at, packed_at, shipped_at   timestamps nullable
```
Generated in bulk (chunked insert, 5 000/chunk) when the plan is **confirmed**.

### 5.3 Fabric

**fabric_receipts** / **fabric_receipt_items** — `plan_line_id, fabric_id, challan_no, supplier, lot, received_qty, uom, date`

**fabric_rolls**
`id, fabric_receipt_item_id FK, plan_line_id FK, roll_no, code U (barcode), shade, batch_lot, qty, uom, width, gsm, location_id, qc_status enum(pending,pass,hold,reject), balance_qty, status enum(in_store,issued,consumed,returned)`

**fabric_inspections** *(4-point system)*
`id, fabric_roll_id FK, inspection_date, inspected_qty, defect_points int, points_per_100sqyd decimal, shade_result, width_result, gsm_result, shrinkage_result, result enum(pass,hold,reject), inspector_id, remarks`

**fabric_inspection_defects** — `fabric_inspection_id, defect_type_id, point_value, qty, position`

**fabric_issues** / **fabric_issue_items** — `issue_no U, plan_line_id, cutting_id nullable, fabric_roll_id, issued_qty, issue_date, issued_by, received_by`
> Gate: a roll with `qc_status != pass` **cannot** be issued.

### 5.4 Cutting & bundles

**cuttings**
`id, cut_no U, plan_line_id FK, cut_date, table_no, lay_no, marker_length, layer_qty, fabric_issue_id, cut_by, status enum(open,completed,closed), remarks`

**cutting_items** *(part × size output)*
`id, cutting_id FK, part_id FK, size_id FK, required_qty, cut_qty, extra_qty, rejected_qty, replaced_qty, U(cutting_id, part_id, size_id)`
> `required_qty` = `plan_line_sizes.order_qty × style_parts.qty_per_garment`.

**bundles**
```
id
bundle_no      varchar U
code           varchar U          -- barcode
cutting_id     FK
part_id        FK
size_id        FK
color_id       FK
plan_line_id   FK
bundle_qty     int                -- e.g. 10 fronts = 1 bundle
ok_qty         int default 0
reject_qty     int default 0
replaced_qty   int default 0
requires_embroidery bool          -- copied from style_parts
requires_print      bool
qc_status      enum(pending,passed,partial,failed)
status         enum(open,qc_pending,incomplete,complete,issued_embroidery,issued_print,issued_sewing,consumed)
current_stage  enum(cutting,cutting_qc,embroidery,embroidery_qc,print,print_qc,sewing,consumed)
```
Bundle size is configurable per style/part (`settings.default_bundle_qty`, default 10, overridable at cutting entry).

**bundle_qc_inspections** — `bundle_id, inspection_date, inspected_qty, pass_qty, reject_qty, rework_qty, inspector_id, result enum(pass,partial,fail), remarks`

**bundle_qc_defects** — `bundle_qc_inspection_id, defect_type_id, qty, remarks`

**replacement_cuttings**
`id, ref_no U, bundle_id FK, requested_qty, cut_qty, received_qty, status enum(requested,cut,received,closed), requested_by, cut_by, requested_at, closed_at, remarks`
> Gate: `bundles.status` may become `complete` only when `ok_qty + replaced_qty >= bundle_qty`. Until then the bundle **cannot** be issued to any next stage. Show a red "INCOMPLETE – shortage X pcs" banner on scan.

### 5.5 Part-level processes (embroidery / print)

**part_process_jobs** — `id, job_no U, process_type enum(embroidery,print), vendor_id nullable, is_inhouse bool, plan_line_id, issue_date, expected_return_date, receive_date, status enum(issued,partial_received,received,closed)`

**part_process_job_items** — `job_id, bundle_id, issue_qty, receive_qty, loss_qty, reject_qty, status`

**part_process_qc** — `job_item_id, bundle_id, inspected_qty, pass_qty, reject_qty, rework_qty, inspector_id, result, remarks` + **part_process_qc_defects**

> Gates:
> * Only bundles whose `requires_embroidery` / `requires_print` = true may be issued here.
> * A bundle cannot be issued to embroidery unless `status = complete` and `qc_status = passed`.
> * A bundle cannot go to sewing until every flagged process is received **and** QC-passed.

### 5.6 Sewing / assembly

**sewing_inputs** — `id, bundle_id FK, line_id FK, plan_line_id, input_date, input_qty, scanned_by, scanned_at, U(bundle_id, line_id)`

**sewing_outputs** — `id, line_id, plan_line_id, size_id, operator_id nullable, output_date, hour_slot tinyint(1-12), output_qty, entered_by`

**sewing_hourly_targets** — `line_id, plan_line_id, date, hour_slot, target_qty, achieved_qty` (`U(line_id,date,hour_slot)`)

**operator_line_assignments** — `operator_id, line_id, date, operation, from_time, to_time`
> Requirement: *"je operator scan korbe seta tar line e assign hobe"* — on scan, resolve the operator from their card scan / logged-in device profile and **auto-assign** the piece to that operator's line. If the operator has no active assignment for the date, create it automatically and flag it.

**sewing_qc_inspections** — `id, type enum(inline,endline), line_id, plan_line_id, size_id, inspection_date, hour_slot, inspected_qty, pass_qty, defect_qty, rework_qty, reject_qty, dhu decimal(6,2), inspector_id, result, remarks`

**sewing_qc_defects** — `sewing_qc_inspection_id, defect_type_id, garment_unit_id nullable, operator_id nullable, qty, action enum(rework,reject,pass_after_rework)`

**rework_logs** — `garment_unit_id nullable, stage, defect_type_id, qty, sent_at, returned_at, status enum(pending,returned,rejected), by_user`

### 5.7 Washing / garment print

**wash_issues** / **wash_issue_items** — `issue_no, plan_line_id, vendor_id, is_inhouse, issue_date, size_id, issue_qty, garment scan list`
**wash_receives** / **wash_receive_items** — `receive_qty, loss_qty, reject_qty`
**wash_qc** — `inspected_qty, pass_qty, rewash_qty, reject_qty, shade_result, hand_feel, shrinkage_result, measurement_result, result` + defects
**garment_print_jobs** / items / qc — same shape as wash.

### 5.8 Finishing & final QC

**finishing_records** — `plan_line_id, size_id, date, input_qty, output_qty, wip_qty, defect_qty, rework_qty, reject_qty, entered_by`
Sub-steps flags: `thread_trimmed, measured, pressed, metal_detected, poly_ready`.

**internal_final_inspections**
`id, inspection_no U, plan_line_id, inspection_date, offered_qty, aql_level (2.5/4.0), sample_size, critical_found, major_found, minor_found, accept_limit, reject_limit, result enum(pass,fail), released_qty, inspector_id, remarks` + **internal_final_defects**

### 5.9 Buyer QC & approval

**buyer_inspections**
`id, inspection_no U, plan_line_id, buyer_id, inspector_name, inspection_type enum(inline,midline,final,fri), inspection_date, offered_qty, inspected_qty, aql_level, sample_size, critical/major/minor found, result enum(approved,hold,rejected), report_ref, report_file, remarks` + **buyer_inspection_defects**

**buyer_approvals**
`id, buyer_inspection_id FK, approved_qty, hold_qty, rejected_qty, released_qty, released_by, released_at, corrective_action text, re_inspection_required bool, status enum(released,pending,re_inspection)`

> **HARD GATE:** `PackingService` must throw if `released_qty` for the plan line is `0` or if `packed_qty + new_qty > released_qty`. Add a DB-level check via service validation + a unit test proving packing is impossible without approval.

### 5.10 Packing / FG / dispatch

**packing_lists** — `id, pl_no U, plan_line_id (or plan_id for multi-line), buyer_id, pack_type enum(solid,ratio,assorted), pack_date, total_cartons, total_qty, status enum(draft,packing,completed,shipped)`

**packing_ratios** — `packing_list_id, size_id, color_id, ratio_qty` (for ratio/assorted packs)

**cartons** — `id, packing_list_id FK, carton_no, code U (barcode), color_id nullable, total_qty, gross_weight, net_weight, length, width, height, cbm, status enum(open,closed,fg_received,shipped)`

**carton_items** — `carton_id, size_id, color_id, qty`

**carton_garment_units** — `carton_id, garment_unit_id U` *(piece scanned into carton)*

**fg_receipts** / **fg_receipt_items** — `receipt_no, carton_id, location_id, receive_date, received_by`

**fg_stock** — `plan_line_id, size_id, color_id, carton_qty, piece_qty, location_id`

**shipments** — `id, shipment_no U, plan_id, buyer_id, invoice_no, lc_no, bl_no, ex_factory_date, shipment_date, destination, total_cartons, total_qty, status enum(draft,dispatched,delivered)`

**shipment_cartons** — `shipment_id, carton_id U`

### 5.11 Cross-cutting

**stage_scans** *(the universal, immutable scan log — the heart of traceability)*
```
id
barcode_code       varchar IDX
scannable_type/id  morph            -- FabricRoll | Bundle | GarmentUnit | Carton
stage              enum(...all stages...)
action             enum(in,out,qc_pass,qc_fail,rework,reject,pack,ship)
line_id, operator_id, location_id, plan_line_id, size_id   FK nullable
qty                int default 1
scanned_by         FK users
scanned_at         datetime
device             varchar
remarks            text
IDX(stage, scanned_at), IDX(plan_line_id, stage)
```
No updates, no deletes — corrections are new reversing rows.

**workflow_stages** — `id, code U, name, sequence, is_optional, applies_to enum(bundle,garment), is_active`
**style_workflows** — `style_id, workflow_stage_id, sequence, is_required` *(dynamic routing per style)*

**daily_targets** — `date, plan_line_id nullable, line_id nullable, department_id, stage, target_qty, set_by`

**code_sequences** — `key, year, last_no` *(locked generator)*
**barcode_print_logs** — `barcode_id, printed_by, printed_at, copies, reason`
**settings** — `key U, value` (default bundle qty, AQL default, label sizes, company info, logo)
**activity_log** — spatie default.

---

## 6. MODULE SPECS

Each module below defines: **screens → fields → validations → business rules → acceptance criteria.**

---

### MODULE 01 — PRODUCTION PLAN (data entry mirrors the uploaded sheet)

**Screens**
1. `index` — DataTable of plans: Plan No, Buyer, Product, Season, Up Date, Total Qty, Styles, Status, progress bar, actions.
2. `create/edit` — **three-level dynamic form:**
   * **Header:** Buyer, Product, Season, Up Date, Order Ref, Remarks.
   * **Style block** (repeatable, "+ Add Style"): Style Name, Style No, Styling Confirmed (Yes/No/Partial), Styling Note.
   * **PO/Color rows inside each style** (repeatable grid, "+ Add Row"): SL, PO Number, Color, Fabric Code, Sample RCV (Y/N), Trim Card RCV (Y/N), **size columns rendered dynamically from the selected size group** (XS…3XL), Total Qty (auto-sum, read-only), then the date block: Sample Send, PP Meeting, PCD, Plan Cut Close, Sewing Start, Sewing Close, Finishing Start, Finishing Close, FRI, Shipment, Remarks.
   * **Style-parts mapping panel:** checkbox grid of parts for the style with `qty/garment`, **Embroidery ✔**, **Print ✔** per part. This is what drives routing later.
3. `show` — full plan with live progress per size (order / cut / sewn / finished / approved / packed / shipped).
4. `confirm` — locks the plan and generates garment unit barcodes.
5. `import` — Excel import in exactly the uploaded sheet's column order, with a preview + error report before commit.

**Validations**
* `plan_no` unique; `po_number` unique within a plan style.
* At least one size qty > 0 per line; all size qty ≥ 0 integers.
* `total_order_qty` must equal the sum of size quantities (server-recomputed, ignore client value).
* Date chain must be non-decreasing: `sample_send ≤ pp_meeting ≤ pcd ≤ plan_cut_close ≤ sewing_start ≤ sewing_close ≤ finishing_start ≤ finishing_close ≤ fri ≤ shipment`. Warn (don't block) on violation, but flag the row red.
* Cannot edit/delete a plan once `status != draft` (except remarks and dates, which are versioned in activity log).

**Business rules**
* On **Confirm**: status → `confirmed`, and `GarmentUnitGenerator` creates `order_qty` rows in `garment_units` per size line with sequential serials and codes (chunked, queued job if total > 20 000, with progress notification).
* Re-confirm after a qty increase only creates the **delta**; never re-numbers existing pieces.
* Qty decrease after confirm requires `approve` permission and only removes pieces still in `created` stage.

**Acceptance criteria**
- [ ] The uploaded sheet can be reproduced 1:1 on screen and re-exported to Excel identically.
- [ ] A plan with style ABC001, size S = 10 pcs generates exactly 10 unique garment barcodes on confirm.
- [ ] Parts flagged for embroidery/print on the style appear as flagged on every bundle created later.

---

### MODULE 02 — FABRIC RECEIVE, QC & ROLL LABEL

**Screens:** Fabric Receipt entry → Roll list (auto or manual roll splitting) → 4-Point Inspection form → Roll label print → Issue to Cutting.

**4-point inspection form:** inspected qty (yds), defect entry grid (defect type, size band 3″/6″/9″/>9″ → auto points 1/2/3/4), auto `points per 100 sq yd = (total points × 3600) ÷ (inspected yards × width in inches)`, plus shade/width/GSM/shrinkage results, then Pass / Hold / Reject.

**Business rules**
* Pass threshold configurable (default: ≤ 20 points per 100 sq yd → pass).
* `qc_status = pass` is **mandatory** before a roll can be issued. Blocked rolls show a red badge and are excluded from the issue Select2.
* Roll barcode is printed only after a pass/hold decision; a rejected roll's label is voided.
* Issue reduces `balance_qty`; issuing more than balance is rejected server-side.

**Acceptance criteria**
- [ ] Issuing a non-passed roll fails with a clear message.
- [ ] Points-per-100-sq-yd calculation is verified by a unit test with three known cases.

---

### MODULE 03 — CUTTING, PART LABELS & BUNDLING

**Screen: Cutting Entry**
Header: Cut No (auto), Plan Line (Buyer→Style→PO→Color cascade), Cut Date, Table, Lay No, Marker Length, Layers, Fabric Issue ref.
Grid: rows = **parts of the style** (auto-loaded from `style_parts`), columns = **sizes** (auto-loaded from the plan line). Each cell = cut qty. Shows `required_qty` under each cell and highlights over/short cutting.

**Screen: Bundle Generation**
* Input: bundle size (default from settings, editable per part/size).
* System splits each part×size cut qty into bundles: `floor(qty/bundleSize)` full bundles + one remainder bundle.
* Each bundle gets `bundle_no` + barcode + a printable label.
* Bundles inherit `requires_embroidery` / `requires_print` from `style_parts`.
* Bulk label print: by cutting, by part, by size, by bundle range, n-up sheet.

**Business rules**
* Cutting cannot be entered before fabric is issued against the plan line (configurable strict mode).
* `cut_qty` cannot exceed `required_qty × (1 + allowed_extra_%)` (default 3 %) without `approve` permission.
* On save: `plan_line_sizes.cut_qty` roll-up updates (observer), `stage_scans` gets a `cutting/out` row per bundle.
* A cutting can be re-opened only while no bundle has left the cutting stage.

**Acceptance criteria**
- [ ] 10 pcs S-size shirt with parts Front/Back/Collar/Sleeve×2 produces the correct part-wise quantities and one bundle per part at bundle size 10.
- [ ] Every generated bundle has a unique scannable barcode and a printable 50×25 mm label.

---

### MODULE 04 — BUNDLE QC (SCAN) & REPLACEMENT CUTTING

**Screen: Bundle QC Scan Station**
1. Autofocused scan input (keyboard-wedge, fires on Enter, 300 ms debounce, ignores repeated identical scans within 2 s).
2. On scan, the panel shows: bundle no, style, PO, color, size, part, expected qty, image of part, and its QC history.
3. Inspector enters `pass_qty` and `reject_qty` with defect lines (defect type + qty).
4. Save →
   * `ok_qty += pass_qty`, `reject_qty += reject_qty`.
   * If `ok_qty + replaced_qty >= bundle_qty` → `status = complete`, `qc_status = passed`, green screen.
   * Else → `status = incomplete`, and the system **auto-creates a `replacement_cuttings` request** for the shortage, red screen with the shortage count.
5. Replacement Cutting screen: list of open requests → cutting dept cuts the shortage → enters `cut_qty` → the bundle is re-scanned and QC'd → `replaced_qty` increases → bundle becomes complete.

**Business rules (hard gates)**
* Any attempt to issue an `incomplete` bundle to embroidery / print / sewing throws `BundleIncompleteException` and is logged.
* A bundle cannot be over-filled: `ok_qty + replaced_qty ≤ bundle_qty`.
* Rejected parts are recorded per defect type and feed the cutting DHU.

**Acceptance criteria**
- [ ] Scanning an incomplete bundle at the sewing station is refused with the exact shortage quantity shown.
- [ ] Closing a replacement cutting automatically flips the bundle to `complete` once the shortage is covered.

---

### MODULE 05 — EMBROIDERY & PART PRINT (conditional)

**Screens:** Issue (scan bundles → job) → Receive (scan bundles back, enter loss/reject) → QC scan → Job close.

**Business rules**
* Only bundles with the matching flag appear in the issue scanner; scanning an unflagged bundle shows "This part does not require embroidery/print".
* `receive_qty + loss_qty + reject_qty` must equal `issue_qty` before the job can close.
* QC-failed pieces route to rework or trigger a replacement cutting request.
* Vendor-wise pending report + ageing (days out).

**Acceptance criteria**
- [ ] Only flagged parts can enter these stages.
- [ ] A job cannot close while quantities don't reconcile.

---

### MODULE 06 — SEWING / ASSEMBLY (line + operator wise)

**Screen A: Bundle Input Scan (line station)**
* Device/session is bound to a **line**; operator scans their `OP-` card, then scans bundles.
* Validations on scan: bundle complete ✔, all required part processes done ✔, not already input to another line ✔, belongs to a plan line whose sewing has started ✔.
* Creates `sewing_inputs` + `stage_scans(sewing,in)` and sets `bundles.status = consumed` when fully consumed.

**Screen B: Assembly Output / Garment Barcode Application**
* After assembly, the operator scans the **pre-generated garment piece barcode** (from Module 01) to register the piece as sewn.
* On scan the system: assigns `line_id` + `operator_id` (from the operator card scanned at session start), sets `current_stage = sewing`, `sewn_at = now`, writes `stage_scans`, and increments `plan_line_sizes.sewn_qty`.
* Guards: piece must belong to the plan line currently running on that line; a piece cannot be scanned twice at the same stage (unique on `garment_unit_id + stage + action`); scanning a piece whose size line has no remaining balance is refused.

**Screen C: Hourly Target vs Output board**
Grid of hour slots × lines showing target, output, cumulative, efficiency %, with a live refresh. Big-screen (TV) mode.

**Business rules**
* Line efficiency = `(output × SMV) ÷ (operators × working minutes) × 100` (SMV per style, optional field on `styles`).
* Output can never exceed total input to that line for that plan line.

**Acceptance criteria**
- [ ] Every sewn piece carries the line and operator who scanned it, queryable in the piece history.
- [ ] Duplicate scan of the same piece at the same stage is rejected.

---

### MODULE 07 — SEWING QC (INLINE + ENDLINE, DHU)

**Screen:** QC station — scan piece (or enter qty for traffic-light inline), select defect types with qty, action = pass / rework / reject.
* `DHU % = total defects found ÷ total pieces inspected × 100` — computed and stored per inspection and rolled up per line/day/style.
* Rework pieces go to `rework_logs` and must be re-scanned to return; a piece in `rework` cannot pass to finishing.
* Pareto chart of top defects by line, operator, style, date range.

**Acceptance criteria**
- [ ] DHU on the dashboard matches a manual calculation from raw defect rows (unit test).
- [ ] A piece marked rework cannot be scanned at finishing until returned.

---

### MODULE 08 — WASHING & GARMENT PRINT (conditional)

Issue → Receive (with loss/reject reconciliation) → QC (shade, hand feel, shrinkage, measurement, stain) → Pass / Hold / Rewash / Reject.
Gate: only sewing-QC-passed pieces can be issued; only wash-QC-passed pieces move to finishing.

---

### MODULE 09 — FINISHING

Input scan → sub-step checklist (thread trim, measurement, press, metal detection, poly) → output scan → defect/rework/reject capture.
Metal detection failure is a **critical** flag that blocks the piece completely until cleared by an authorised user.

---

### MODULE 10 — INTERNAL FINAL QC (AQL)

Form: offered qty → AQL level → **auto sample size and accept/reject limits from the ANSI/ASQ Z1.4 General Inspection Level II table** (seed the table into a `aql_tables` reference table, don't hard-code) → defect entry by severity → result.
Only the `released_qty` from a passed internal inspection can be offered to the buyer.

---

### MODULE 11 — BUYER FINAL QC / INSPECTION

Form: inspection no, buyer, inspector name, type (Inline / Midline / Final / FRI), date, offered qty, inspected qty, AQL, sample size, critical/major/minor found, result (Approved / Hold / Rejected), report reference + file upload, remarks, defect lines.
Rejected/hold → corrective action note + re-inspection flag; a re-inspection creates a linked child inspection record.

---

### MODULE 12 — BUYER FINAL APPROVAL / RELEASE

Form: approved qty, hold qty, rejected qty, released qty, released by, corrective action, re-inspection required.
> **This is the packing gate.** `released_qty` is the only quantity packing may consume. Show a prominent banner on the packing screen: *"Released for packing: X pcs — Packed: Y — Balance: Z"*.

**Acceptance criteria**
- [ ] Attempting to create a carton without an approval record fails with `PackingNotAuthorizedException`.
- [ ] Packing more than `released_qty` is impossible even via direct service call (covered by test).

---

### MODULE 13 — PACKING & CARTON BARCODE

**Screens**
1. Packing List create: PL No, plan line(s), pack type (Solid size / Solid color / Ratio / Assorted), ratio builder (size × color × qty per carton), carton count calculator.
2. Carton Packing Station: select/auto-create carton → scan garment pieces into it → live counter (`packed / carton capacity`), size-ratio validation on every scan (refuse a piece whose size is already full in this carton) → close carton → print carton label.
3. Carton list with weights, dims, CBM auto-calc.
4. Packing List print (buyer format: PO, style, color, size ratio, carton range, qty, weights) + Excel export.

**Business rules**
* A piece can belong to exactly one open carton (`carton_garment_units` unique on `garment_unit_id`).
* A closed carton is immutable without `approve` permission (reopen is logged).
* Piece stage → `packed`; `plan_line_sizes.packed_qty` rolls up.

---

### MODULE 14 — FINISHED GOODS STORE & DISPATCH

* FG Receipt by **carton scan** into a location/bin; only closed cartons from approved packing lists are accepted.
* FG stock report: plan / style / color / size / carton / piece / location.
* Dispatch: shipment header + carton scan-out, balance qty vs order qty, partial shipment support, order closure when `shipped_qty >= order_qty` (or manual short-close with reason).

---

### MODULE 15 — UNIVERSAL SCAN & TRACEABILITY

**`/production/scan`** — one page, one input.
* Paste/scan any code → resolve via `barcodes` → render the correct context panel and allowed actions for the current user + current stage.
* **Traceability view for a garment piece:** plan → PO → color → size → source bundles → cutting no → fabric roll(s) → embroidery/print jobs → sewing line + operator + time → QC results + defects → wash/print → finishing → internal QC → buyer inspection + approval → carton → shipment. Rendered as a vertical timeline with timestamps and users, printable to PDF.
* **Reverse trace:** from a fabric roll or bundle, list every downstream piece and carton.

**API for handheld/PWA:** `POST /api/production/scan` with `{code, stage, action, line_id, operator_id}` → JSON `{ok, message, data, next_action}` + audio/vibration cue codes. Sanctum token auth. Offline queue with idempotency key so a re-sent scan never double-counts.

---

### MODULE 16 — DAILY TARGET / ACHIEVEMENT / DHU REPORT

Exactly the report table from the workflow PDF:

| Date | Line/Dept | Process | Target (pcs) | Achievement (pcs) | Achievement % | Defect (pcs) | DHU % | Rework (pcs) | Reject (pcs) | QC Status | Remarks |

Process rows: Cutting, Embroidery*, Sewing, Washing*, Printing*, Finishing, Buyer Final QC, Packing, **OVERALL**. (* = shown only when applicable to the style.)

**Formulas (implement exactly, put each in a tested method on `KpiService`):**

| KPI | Formula |
|---|---|
| Achievement % | `Achievement ÷ Target × 100` |
| DHU % | `Total Defects Found ÷ Total Pieces Inspected × 100` |
| Overall DHU % | `Total Defects from all applicable QC checks ÷ Total Pieces Inspected × 100` |
| Rework % | `Rework Qty ÷ Inspected(or Produced) Qty × 100` |
| Reject % | `Reject Qty ÷ Inspected(or Produced) Qty × 100` |
| Buyer Approval % | `Buyer Approved Qty ÷ Buyer Inspected Qty × 100` |
| Overall Production Achievement % | `Overall Final Good Output ÷ Overall Planned Target × 100` |

Filters: date range, buyer, style, PO, color, line, department, process. Export: Excel + PDF. Auto-refresh dashboard mode.

**Other required reports**
1. Order/PO status: order qty vs cut / sewn / finished / approved / packed / shipped / balance, per size.
2. WIP report by stage (where is everything right now).
3. Cutting report: lay, consumption, wastage %, extra cutting.
4. Bundle tracking & pending bundles by stage with ageing.
5. Line efficiency & hourly production.
6. Defect Pareto + DHU trend by line/operator/style.
7. Operator productivity.
8. Rework & rejection analysis with cost impact.
9. Buyer inspection history and approval rate.
10. Packing & carton list, shipment tracking.
11. Delay report: plan dates vs actual dates per stage (PCD, sewing start/close, FRI, shipment) with days late.
12. Fabric consumption & roll balance.

---

## 7. DASHBOARDS

* **Management:** today's target vs achievement (all lines), overall DHU gauge, WIP funnel by stage, orders at risk (shipment date vs progress), top 5 defects, buyer approval rate, monthly shipment trend.
* **Production floor (TV mode):** line-wise hourly target vs output, efficiency, live DHU, auto-refresh 60 s.
* **QC:** DHU by stage, pending inspections, rework queue ageing.

Use Chart.js (or the theme's existing chart library — **detect it first**).

---

## 8. WORKFLOW ENGINE (dynamic routing)

* `workflow_stages` holds the canonical stage list with sequence and `is_optional`.
* `style_workflows` overrides the route per style (e.g. Style A: cutting → embroidery → sewing → wash → finishing; Style B: cutting → sewing → finishing).
* `StageGateService::canMove($entity, $toStage)` is the **single source of truth** and must check, in order:
  1. The target stage exists in this style's workflow and is the next required stage.
  2. The entity's current status is `complete` / `passed`.
  3. All mandatory QC for the previous stage exists and passed.
  4. Quantity balance is available.
  5. The user has permission for that stage.
* Every controller and API scan endpoint calls this service. No stage transition may bypass it.

---

## 9. VALIDATION & DATA-INTEGRITY RULES (global)

1. All quantities are non-negative integers; qty inputs use `integer|min:0`.
2. No forward quantity may exceed its upstream quantity — enforced with `lockForUpdate()` inside the transaction.
3. Unique constraints: `(garment_unit_id, stage, action)` on scans; `(bundle_id, line_id)` on sewing input; `garment_unit_id` on carton items.
4. Every destructive action requires a typed confirmation and is soft-deleted + logged.
5. Deleting a master record referenced anywhere is blocked with a clear message listing the references.
6. Backdating entries beyond N days (setting, default 3) requires `approve` permission.
7. All money/decimal fields `decimal(15,4)`; percentages `decimal(6,2)`.
8. Timezone: `Asia/Dhaka`. Store UTC, display local.

---

## 10. UI/UX REQUIREMENTS

* Cascading Select2 everywhere: Buyer → Style → PO → Color → Size.
* Scan pages: large autofocused input, giant PASS/FAIL colour feedback (green/red full-panel), sound cue, last-10-scans list, offline indicator, never lose focus.
* All grids are keyboard-navigable (Tab/Enter moves cell to cell) for fast data entry.
* Every list has: date-range filter, buyer/style/PO filter, status filter, column visibility, Excel/PDF/print export.
* Mobile-responsive scan screens (floor staff use phones/handhelds).
* Bengali/English label support via Laravel localisation files (`resources/lang/en`, `resources/lang/bn`) — no hard-coded strings in Blade.

---

## 11. PERFORMANCE

* Garment unit generation, label PDF generation and heavy exports run through **queued jobs** with progress feedback.
* Chunked inserts (5 000 rows) for piece generation.
* All DataTables server-side with proper indexes; no `whereHas` in list queries — use joins.
* Cache master data (sizes, colors, parts, defect types) with tag-based invalidation on save.
* Add DB indexes on every FK plus `(plan_line_id, size_id)`, `(stage, scanned_at)`, `(code)`.

---

## 12. SECURITY & AUDIT

* All routes behind `auth` + `permission:` middleware.
* Scan API uses Sanctum tokens tied to a device/line profile.
* `spatie/laravel-activitylog` on every production model; an "Audit Trail" screen filterable by user/date/model.
* Approval actions (buyer release, carton reopen, qty reduction, backdating) require a re-entered reason, stored.

---

## 13. SEED DATA (must ship with the build)

* Sizes: XS, S, M, L, XL, 2XL, 3XL, 4XL.
* Parts: the 12 listed in §5.1.
* Workflow stages: the full stage list with sequences.
* Defect types: a starter set per stage (fabric: hole, slub, shade variation, stain; cutting: miscut, wrong size, notch missing; embroidery: wrong placement, thread break, puckering; sewing: broken stitch, skip stitch, open seam, uneven hem, measurement out, puckering, wrong thread; wash: shade variation, stain, shrinkage out; print: cracking, off-placement, poor adhesion; finishing: thread out, spot, poor press, wrong label; final: measurement, workmanship, packing error).
* AQL Z1.4 General Level II table (2.5 and 4.0).
* One demo plan reproducing the uploaded sheet: Buyer **ILLIYEEN**, Product **SHIRT**, Season **EID 2026**, style **LUXURY BUSINESS SHIRT**, styles `KX-MSL-22-25` … `KX-MSL-27-25`, POs 262717–262728, colors White / Lt Sky / Dusty Green / Lt Navy / Dark Green / Olive Green / Deep Paste / Mid Night Navy / Lt Grey / Navy / Black / Maroon, with the size splits and dates shown in the sheet — so the whole flow can be demonstrated end-to-end immediately after `migrate --seed`.
* Demo lines (Line-1…Line-6), 30 operators, and a demo user per role (password `password`).

---

## 14. TESTING (required, not optional)

Feature/unit tests that must pass:
1. Plan confirm generates exactly `order_qty` garment units with unique codes.
2. Non-QC-passed fabric roll cannot be issued.
3. Cutting over-cut beyond tolerance is blocked without approval.
4. Incomplete bundle cannot move to embroidery / print / sewing.
5. Replacement cutting completion flips the bundle to complete.
6. Unflagged part cannot enter embroidery/print.
7. Duplicate scan at the same stage is rejected.
8. Sewing output cannot exceed input.
9. DHU / Achievement % / Rework % / Reject % / Buyer Approval % formulas return exact expected values.
10. Packing without buyer approval throws.
11. Packing beyond `released_qty` throws.
12. A piece appears in exactly one carton.
13. Shipment cannot exceed packed qty.
14. Full traceability query returns the complete chain for a seeded piece.

---

## 15. DELIVERABLES

1. All migrations, models (with relations + casts + enums), services, repositories, form requests, controllers, policies.
2. All Blade views extending the **existing** master layout.
3. `routes/production.php` + sidebar menu integration.
4. Seeders (masters + demo plan).
5. Label & report PDF templates.
6. Scan API + Postman collection.
7. Test suite (§14) passing.
8. `README_PRODUCTION.md`: install steps, permission list, module walkthrough, barcode formats, KPI formulas, troubleshooting.
9. An ERD image or `.dbml` file of the final schema.

---

## 16. BUILD PHASES (follow this order)

| Phase | Scope | Done when |
|---|---|---|
| **P1** | Detect theme/layout, set up folder structure, permissions, roles, master data CRUD (buyers, styles, colors, sizes, fabrics, parts, style-parts, lines, operators, defect types, vendors, workflow stages) | All masters CRUD + seeded, menu visible in the existing theme |
| **P2** | Production Plan (3-level form, Excel import/export, confirm, garment unit generation, piece label print) | The uploaded sheet is reproducible and 10 pcs → 10 labels works |
| **P3** | Barcode engine, `barcodes` table, code sequences, all four label templates, universal scan resolver skeleton | Any code scans and resolves |
| **P4** | Fabric receive → 4-point QC → roll label → issue to cutting | Gate #2 test passes |
| **P5** | Cutting entry, part-wise output, bundle generation, part/bundle labels | Gate #3 test passes |
| **P6** | Bundle QC scan + replacement cutting + completeness gate | Gates #4, #5 pass |
| **P7** | Embroidery & part print (conditional routing, issue/receive/QC) | Gate #6 passes |
| **P8** | Sewing input scan, assembly piece scan (line + operator), hourly target board | Gates #7, #8 pass |
| **P9** | Sewing QC + DHU + rework loop | Gate #9 passes |
| **P10** | Washing + garment print (conditional) | Reconciliation enforced |
| **P11** | Finishing + internal final QC (AQL) | AQL table drives sample size |
| **P12** | Buyer final QC + approval/release | Gates #10, #11 pass |
| **P13** | Packing list, carton packing scan, carton label, packing list print | Gate #12 passes |
| **P14** | FG store + dispatch/shipment + order closure | Gate #13 passes |
| **P15** | Universal scan page + full traceability timeline + scan API | Gate #14 passes |
| **P16** | Daily Target/Achievement/DHU report + all 12 reports + dashboards | Formulas match §16 exactly |
| **P17** | Tests, README, ERD, performance tuning, final polish | Full suite green |

---

## 17. DEFINITION OF DONE — FINAL CHECKLIST

- [ ] Every screen extends the existing theme master layout; no new template introduced.
- [ ] One order → many styles → many POs/colors → many sizes works end-to-end.
- [ ] `N` pcs of a size produce exactly `N` unique piece barcodes.
- [ ] Fabric QC gate blocks unapproved rolls.
- [ ] Cutting produces part-wise quantities with part labels and bundles.
- [ ] Bundle QC by scan; shortages auto-raise replacement cutting; incomplete bundles are physically unable to advance.
- [ ] Embroidery/print run only on parts flagged at style level, with scans at every step.
- [ ] Sewing assembly applies the pre-generated piece barcode; every scan carries line + operator.
- [ ] DHU is captured at every QC stage and rolls up to an overall KPI.
- [ ] Buyer Final QC and Approval are mandatory before packing — enforced in the service layer and proven by tests.
- [ ] Packing produces cartons with barcodes and a buyer-format packing list.
- [ ] FG receipt and dispatch by carton scan; order closes on completion.
- [ ] Scanning any code returns the complete A-to-Z history of that item.
- [ ] The Daily Target / Achievement / DHU report matches the PDF layout and formulas exactly.
- [ ] Everything is master-data driven — no hard-coded sizes, parts, stages or defects anywhere in the code.
- [ ] Full test suite passes; seeded demo data allows an end-to-end walkthrough in under 15 minutes.

---

### APPENDIX A — Enum reference (create as PHP backed enums)

```
PlanStatus:       draft, confirmed, in_production, closed, cancelled
LineStatus:       pending, in_cutting, in_sewing, in_finishing, inspected, packed, shipped, closed
QcResult:         pass, hold, rework, reject, partial
BundleStatus:     open, qc_pending, incomplete, complete, issued_embroidery, issued_print, issued_sewing, consumed
GarmentStage:     created, sewing, sewing_qc, washing, printing, finishing, final_qc, buyer_qc, approved, packed, fg, shipped, rejected
ScanAction:       in, out, qc_pass, qc_fail, rework, reject, pack, ship
ProcessType:      cutting, embroidery, print_part, sewing, wash, print_garment, finishing, final_qc, buyer_qc, packing
BuyerQcResult:    approved, hold, rejected
PackType:         solid, ratio, assorted
```

### APPENDIX B — Sample service skeleton (follow this pattern everywhere)

```php
final class BundleQcService
{
    public function __construct(
        private StageGateService $gate,
        private ScanLogger $scanLog,
    ) {}

    public function inspect(Bundle $bundle, BundleQcData $data, User $user): BundleQcInspection
    {
        return DB::transaction(function () use ($bundle, $data, $user) {
            $bundle = Bundle::whereKey($bundle->id)->lockForUpdate()->firstOrFail();

            $this->gate->assertCanInspect($bundle, ProcessType::Cutting);

            throw_if(
                $data->passQty + $data->rejectQty > $bundle->bundle_qty - $bundle->ok_qty,
                new QuantityExceededException("Inspected qty exceeds bundle balance.")
            );

            $inspection = $bundle->qcInspections()->create([...]);
            $inspection->defects()->createMany($data->defects);

            $bundle->increment('ok_qty', $data->passQty);
            $bundle->increment('reject_qty', $data->rejectQty);

            if ($bundle->fresh()->ok_qty + $bundle->replaced_qty >= $bundle->bundle_qty) {
                $bundle->update(['status' => BundleStatus::Complete, 'qc_status' => QcResult::Pass]);
            } else {
                $bundle->update(['status' => BundleStatus::Incomplete]);
                ReplacementCuttingService::raise($bundle, $bundle->shortageQty(), $user);
            }

            $this->scanLog->log($bundle, ProcessType::Cutting, ScanAction::QcPass, $user);

            return $inspection;
        });
    }
}
```

---

**END OF MASTER BUILD PROMPT.**
Build exactly what is written here. If any detail is ambiguous, choose the option that preserves traceability and blocks unverified quantity from moving forward.