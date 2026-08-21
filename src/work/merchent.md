# MASTER BUILD PROMPT — MERCHANDISING MODULE (LARAVEL)
### Phase-2 of the Garments ERP — feeds the already-built Production module

> **How to use this file**
> Paste this entire document into Claude Code / Cursor, or hand it to a developer.
> The **Production module already exists** (Production Plan → Cutting → Bundle QC → Sewing → Finishing → Buyer QC → Packing → Shipment, with barcode traceability).
> This document builds everything **upstream** of it: Merchandising.
> Build in the order of **§16 Build Phases**. Do not skip acceptance criteria.

---

## 1. CONTEXT & SCOPE

### 1.1 What already exists (do not rebuild — extend and reuse)

The Production module has these tables: `production_plans`, `plan_styles`, `plan_lines`, `plan_line_sizes`, `garment_units`, `style_parts`, `cuttings`, `bundles`, `part_process_jobs`, `sewing_*`, `buyer_inspections`, `buyer_approvals`, `packing_lists`, `cartons`, `shipments`, `stage_scans`, `barcodes`.

**Problem being solved:** Production currently has no order entry, so buyer / style / color / size / fabric master data has no owner. Merchandising becomes that owner. Production Plan must stop being a manual entry screen and instead be **generated from a confirmed order + a passed T&A**.

### 1.2 Ownership rule (critical architecture decision)

| Data | Owner after this build |
|---|---|
| Buyers, Seasons, Product Types, Colors, Sizes, Wash Types, Ship Modes, Suppliers/Mills/Vendors, Factories/Units | **Merchandising** (masters live here, Production reads them) |
| Styles, tech pack, measurement chart, part list, embellishment flags | **Merchandising** (Style Development) |
| Order / Buyer PO / size-colour breakdown | **Merchandising** (Sales Contract) |
| BOM, consumption, costing | **Merchandising** |
| All milestone dates (PCD, sewing, shipment) | **Merchandising** (T&A) |
| Production Plan & everything downstream | **Production** (generated from Merchandising, read-only origin fields) |

> **Do NOT create duplicate buyer/style/color/size tables.** Reuse the existing production master tables and extend them with new migrations (`ALTER TABLE` style — `add_merchandising_fields_to_buyers_table`, etc.). If a master table does not exist yet in the current codebase, create it here and point Production's foreign keys at it.

### 1.3 End-to-end flow after this build

```
INQUIRY  →  STYLE DEVELOPMENT  →  SAMPLE (Proto/Fit/Size-set/PP/TOP)
                     ↓
              BOM + CONSUMPTION  →  COSTING (cost sheet, versions, approval)
                     ↓
              ORDER CONFIRMATION / SALES CONTRACT (Buyer PO + size-colour breakdown)
                     ↓
              T&A PLAN (auto-generated from template, buyer/product wise)
                     ↓
     MATERIAL BOOKING (Fabric PI → LC → X-mill → consignments | Trims PO)  ←→ T&A tasks auto-update
                     ↓
              PCD GATE  →  Pass / Fail (+ reason, responsible dept, responsible person)
                     ↓  (PASS only)
      ►►►  PUSH TO PRODUCTION  →  creates production_plans / plan_styles / plan_lines / plan_line_sizes / style_parts
                     ↓
              PRODUCTION (existing module) — progress flows back to Merchandising dashboards
                     ↓
      SHIPMENT PLAN  →  DOCUMENTATION (PI, LC, Invoice, PL, BL, CO)  →  ORDER CLOSURE
```

---

## 2. TECH STACK & CONVENTIONS

Identical to the Production module — **match the existing codebase exactly**.

* Laravel 11/12 (detect version, do not upgrade), PHP 8.2+, MySQL 8, InnoDB, `utf8mb4_unicode_ci`.
* Blade + the **existing theme master layout**. Detect the real path (`resources/views/layouts/master.blade.php` or similar) and `@extends` it in every view. Detect the real `@section` / `@push` names from an existing view. **Never create a new template, sidebar or CSS framework.**
* DataTables server-side on every list; Select2 AJAX for buyer/style/PO/color; SweetAlert2 + Toastr; Chart.js (or the theme's existing chart lib).
* `spatie/laravel-permission`, `spatie/laravel-activitylog`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `spatie/laravel-medialibrary` (or the existing file-upload approach) for tech packs, artwork and approval attachments.

**Folder layout**

```
app/Models/Merchandising/
app/Http/Controllers/Merchandising/
app/Http/Requests/Merchandising/
app/Services/Merchandising/
app/Services/Bridge/ProductionHandoverService.php     ← the merch→production bridge
app/Repositories/Merchandising/
app/Enums/Merchandising/
resources/views/merchandising/<module>/
routes/merchandising.php
database/migrations/
database/seeders/MerchandisingSeeder.php
```

Rules: controllers thin (`$this->service->handle($request->validated())`), all logic in services inside `DB::transaction()`, all statuses as PHP backed enums, all validation in Form Requests, `created_by`/`updated_by`/SoftDeletes on every table, route names `merch.<module>.<action>`, permissions `merch.<module>.<action>`.

---

## 3. ROLES & PERMISSIONS (add to the existing role set)

| Role | Access |
|---|---|
| Merchandising Manager | everything in Merchandising + approvals |
| Senior Merchandiser | own + team orders, full T&A, costing (submit) |
| Merchandiser | own assigned orders only (row-level scope by `merchandiser_id`) |
| Sample In-charge | sample module, sample status updates |
| CAD / Technical | style development, measurement chart, consumption |
| Costing / Commercial | costing approval, PI/LC, documentation |
| Store / Fabric & Trims | material booking receive status |
| Planning | reads T&A, receives production handover |
| Management | all dashboards + reports, read-only |

**Row-level scope:** a `Merchandiser` sees only records where `merchandiser_id = auth()->id()`; managers see all. Implement as a global Eloquent scope `ScopedToMerchandiser` that managers bypass via permission `merch.view_all`.

---

## 4. COMPLETE DATABASE SCHEMA

### 4.1 Masters (create if missing, else extend)

**buyers** *(extend)* — add: `merchandiser_id FK users, region, agent_name, payment_term, delivery_term(FOB/CIF/CMT/DDP), default_aql, tna_template_id FK, doc_checklist_template_id FK, logo, is_active`

**buyer_contacts** — `buyer_id, name, designation, email, phone, is_primary`

**seasons** — `code U, name, year, start_date, end_date`

**product_types** — `code U, name, category (Woven/Knit/Denim/Sweater), default_smv`

**colors** / **sizes** / **size_groups** / **size_group_items** — as in Production.

**wash_types** — `code U, name` (Enzyme, Stone, Rinse, Garment Dye, Bleach, No Wash…)

**ship_modes** — `code U, name` (SEA, AIR, SEA-AIR, TRUCK, COURIER)

**factories** *(Allocated Fty)* — `code U, name, address, unit_type, capacity_per_month, is_own bool`

**suppliers** — `code U, name, type enum(fabric_mill,trims,accessories,wash,print,embroidery,other), country, contact, lead_time_days, payment_term, rating, is_active`

**currencies** / **exchange_rates** — `code, name, symbol` / `currency_id, rate, effective_date`

**item_categories** & **items** *(BOM library — fabric + trims + accessories)*
`items: code U, name, category_id, type enum(fabric,trim,accessory,packing), uom, default_supplier_id, default_price, consumption_uom, is_active`
Seed trims from the T&A sheet: Thread, Zipper, Main Label, Size Label, Care Label, Elastics, Buttons, Velcro, Price Tag, Price Sticker, Cords, Poly Bag, Carton, Others.

**uoms** — `code U, name, decimal_places`

**departments** *(for Responsible Dept)* — Merchandiser, Fabric, Trims, Sample, Wash, Production, Commercial, Buyer.

### 4.2 Inquiry

**inquiries** — `id, inquiry_no U, inquiry_given_date, buyer_id, season_id, merchandiser_id, factory_id (allocated fty), order_confirmation_due_date, product_type_id, description, target_qty, target_price, target_ship_date, status enum(open,quoted,confirmed,lost,cancelled), lost_reason, remarks`

**inquiry_items** — `inquiry_id, style_ref, product_type_id, color_ref, qty, target_price, remarks`

### 4.3 Style development

**styles** *(extend)* — add: `inquiry_id, season_id, merchandiser_id, wash_type_id, product_type_id, smv decimal(8,2), cost_smv, target_cm, fabric_description, tech_pack_file, artwork_file, size_chart_file, development_status enum(new,in_development,sample_stage,approved,in_production,closed), is_repeat bool, parent_style_id`

**style_images** — `style_id, path, type enum(front,back,detail,embellishment,artwork), caption`

**style_measurements** — `style_id, pom_code, pom_name, tolerance_plus, tolerance_minus` + **style_measurement_sizes** (`style_measurement_id, size_id, value`)

**style_parts** *(existing production table — extend)* — add `embellishment_type enum(none,print,embroidery,applique,studs_stones,heat_seal), placement, artwork_file`
> This is what drives production routing. Merchandising fills it; production consumes it.

**style_operations** *(optional SMV breakdown)* — `style_id, operation_name, machine_type, smv, sequence`

### 4.4 Sample management

**sample_types** — `code U, name, sequence` — seed: Proto, Fit, 2nd Fit, Size Set, SMS, Salesman, PP (Pre-Production), 1st PP, TOP, Shipment, Photo Shoot, Wash Standard, Shade Band.

**samples**
```
id, sample_no U, style_id, buyer_id, season_id, sample_type_id, merchandiser_id
request_date, required_date, qty, size_ref, color_ref
submit_date, courier_name, tracking_no
approval_date, status enum(requested,in_progress,submitted,approved,rejected,resubmit,cancelled)
comments, buyer_comments, attachment
revision_no int default 1, parent_sample_id (for 2nd/3rd submission)
```
**sample_comments** — `sample_id, comment, commented_by, comment_date, attachment, is_buyer_comment bool`

> The T&A sample columns (Fit Request / Fit Submission / Fit Approval / 2nd Fit submission / 2nd Fit Approval / 1st PP request / 1st PP submit / 1st PP Approval / Wash Standard Approval / Shade band submission / Shade band Approval) are **auto-synced** from this table into T&A tasks. Never double-entered.

### 4.5 BOM & consumption

**boms** — `id, bom_no U, style_id, version int, status enum(draft,submitted,approved,revised), approved_by, approved_at, remarks, U(style_id, version)`

**bom_items**
```
bom_id, item_id, item_type enum(fabric,trim,accessory,packing)
color_id nullable, size_id nullable, part_id nullable
consumption decimal(12,4), uom_id, wastage_percent decimal(5,2)
net_consumption (computed = consumption × (1+wastage/100))
rate decimal(12,4), currency_id, supplier_id, lead_time_days
required_qty (computed = net_consumption × order qty)
remarks
```
**fabric_consumptions** — `style_id, color_id, fabric_id, yy decimal(8,4) (Fabric YY), marker_efficiency, gsm, width, calculated_by, method enum(marker,manual,cad)`
> `Fabric Requirement` in T&A = `YY × PO Qty × (1 + wastage%)` — computed, never typed.

### 4.6 Costing

**cost_sheets**
```
id, cost_sheet_no U, style_id, buyer_id, version int, currency_id, exchange_rate
order_qty, smv, cm_minute_rate, efficiency_percent
fabric_cost, trims_cost, accessories_cost, print_emb_cost, wash_cost
cm_cost, commercial_cost, freight_cost, testing_cost, overhead_cost
total_cost, profit_percent, profit_amount
offer_price, buyer_target_price, final_price, price_type enum(FOB,CM,CMT,CIF,DDP,FOC)
status enum(draft,submitted,approved,rejected,revised)
prepared_by, approved_by, approved_at, remarks
U(style_id, version)
```
**cost_sheet_items** — `cost_sheet_id, group enum(fabric,trims,accessories,process,commercial), item_id nullable, description, consumption, uom_id, rate, amount, remarks`

Rules: cost sheet is version-controlled; only an **approved** cost sheet can be attached to a sales contract; changing an approved sheet forces a new version.

### 4.7 Sales contract / order confirmation

**sales_contracts** *(the confirmed order header)*
```
id, contract_no U, buyer_id, season_id, merchandiser_id, factory_id, inquiry_id nullable
buyer_order_ref, contract_date, currency_id, exchange_rate
delivery_term, payment_term, lc_no, lc_date, lc_value, lc_expiry
total_qty, total_value
status enum(draft,confirmed,in_production,shipped,closed,cancelled)
remarks, attachment
```

**sales_contract_pos** *(= ONE T&A ROW: one PO + one style + one color)*
```
id, sales_contract_id, style_id, product_type_id, color_id, wash_type_id
po_no, po_due_date
po_qty, po_qty_revised_1, po_qty_revised_2, effective_qty (computed: last non-null revision)
unit_price, total_value, price_type
cost_smv, cm, fob_foc
pcd_date, fty_possible_pcd, pcd_revised_1, pcd_revised_2, effective_pcd
shipment_date, fty_committed_delivery, shipment_revised_1, shipment_revised_2, effective_shipment
ship_mode_id
-- embellishment flags (drive production routing) --
print_emb enum(yes,no,na), emb_applique_ih enum(yes,no,na), studs_stones_ih enum(yes,no,na), heat_seal_ih enum(yes,no,na)
status enum(pending,tna_created,pcd_passed,pcd_failed,in_production,shipped,closed)
production_plan_line_id FK nullable   ← set after handover
remarks
U(sales_contract_id, po_no, style_id, color_id)
```

**sales_contract_po_sizes** — `sales_contract_po_id, size_id, qty, U(po_id, size_id)`
> This is what becomes `plan_line_sizes` in Production.

### 4.8 T&A ENGINE

**tna_templates** — `id, code U, name, buyer_id nullable, product_type_id nullable, anchor enum(shipment,pcd,order_confirm), is_default bool, is_active`

**tna_template_tasks**
```
id, tna_template_id
group_name        varchar    -- 'Order status','Style Detail','Embellishment','Sample Status','Wash Status','Pilot Status','Fabric Status','Sewing trims Status','Finishing Trims','PCD Pass or Fail'
task_code         varchar    -- fit_request, fit_submission, bulk_fabric_lc, thread, cartons ...
task_name         varchar    -- exactly the Excel column caption
value_type        enum(date,text,number,status,yesno)
sequence          int
offset_days       int        -- negative = days before anchor
anchor_field      enum(shipment,pcd,order_confirm,po_due)
responsible_dept_id
is_mandatory      bool
blocks_pcd        bool       -- if not completed by PCD → PCD FAIL
auto_source       enum(none,sample,material_booking,production)   -- auto-fill source
auto_source_ref   varchar    -- e.g. sample_type_code = 'PP', item_code = 'ZIPPER'
```

**tna_plans** *(one per `sales_contract_pos` row)*
```
id, tna_no U, sales_contract_po_id U, tna_template_id
inquiry_given_date, merchandiser_id, order_confirmation_due_date, factory_id
updated_date
pcd_result enum(pending,pass,fail), pcd_fail_reason, responsible_dept_id, responsible_person_id
overall_status enum(on_track,at_risk,delayed,completed)
completion_percent decimal(5,2)
remarks
```

**tna_tasks** *(the dynamic columns — this is what reproduces the Excel grid)*
```
id, tna_plan_id, tna_template_task_id
group_name, task_code, task_name, value_type, sequence     -- snapshot at creation
plan_date        date
revised_date     date
actual_date      date
value_text       varchar      -- for text/status columns (APP, N/A, OK, YES)
value_number     decimal(14,4)-- for Fabric YY, Requirement, Qty
status           enum(pending,in_progress,done,approved,na,delayed)
days_late        int (computed = actual - plan)
responsible_dept_id, responsible_person_id
remarks, attachment
is_auto bool     -- filled by sample/booking sync
U(tna_plan_id, task_code)
```

**tna_task_logs** — `tna_task_id, field, old_value, new_value, changed_by, changed_at, reason` *(every date revision is logged — buyers ask "when did this slip?")*

**tna_alerts** — `tna_task_id, alert_type enum(due_soon,overdue,blocked_pcd), alert_date, notified_to, is_read`

#### 4.8.1 SUB-T&A (Embroidery / Print / After-wash works) — the 3 extra sheets

**tna_sub_plans**
```
id, sub_no U, sales_contract_po_id, process_type enum(embroidery,print,after_wash)
emb_print_type varchar          -- 'EMB type' column
required_psd date               -- Process Start Date
required_pfd date               -- Process Finish Date
required_qty_per_day int
plant_name / vendor_id
po_qty int (from PO)
status enum(open,running,completed,closed)
```
**tna_sub_daily_logs**
```
tna_sub_plan_id, log_date, sending_qty, receiving_qty, remarks
sending_cum, receiving_cum   -- computed running totals, never typed
balance_qty                  -- computed = po_qty - receiving_cum
U(tna_sub_plan_id, log_date)
```
> Link: when Production creates a `part_process_jobs` record (embroidery/print), it must write back into `tna_sub_daily_logs` so the merchandiser's daily send/receive chart is fed automatically from the shop floor.

### 4.9 Material booking

**material_bookings** *(header — fabric PI or trims PO)*
```
id, booking_no U, type enum(fabric,trims,accessory,packing)
sales_contract_id, sales_contract_po_id nullable, style_id
supplier_id, mill_country, booking_date (Bulk Fabric PI date)
pi_no, pi_date, pi_value, currency_id
lc_no, lc_date, lc_value, lc_type enum(LC,TT,FOC,Consignment)
x_mill_date (Bulk Fabric X mill), expected_inhouse_date
status enum(draft,booked,pi_issued,lc_opened,in_transit,partial_received,received,closed,cancelled)
remarks, attachment
```
**material_booking_items** — `booking_id, item_id, color_id, description, booked_qty, uom_id, rate, amount, received_qty, balance_qty (computed)`

**material_consignments** *(Bulk Fabric 1st/2nd/3rd/4th consignment)*
```
booking_id, consignment_no int (1..n), planned_date, actual_date
planned_qty, received_qty, challan_no, invoice_no, status enum(pending,shipped,received,short)
remarks
```
**material_receipts** — `booking_id, consignment_id, receive_date, item_id, qty, store_ref, received_by, remarks`
> On receipt, the linked T&A task (`bulk_fabric_1st_consignment`, `thread`, `main_label`, …) auto-flips to `done` with `actual_date = receive_date`. This is the `auto_source = material_booking` mechanism.

**material_inhouse_status** *(computed view/materialised)* — per PO: fabric in-house %, sewing trims in-house %, finishing trims in-house %, all-clear flag for PCD.

### 4.10 Documentation

**document_checklist_templates** / **document_checklist_template_items** — `buyer_id nullable, doc_name, stage enum(order,pre_shipment,shipment,post_shipment), offset_days, anchor, is_mandatory`

**order_documents** — `sales_contract_id, sales_contract_po_id nullable, doc_type, doc_no, doc_date, due_date, submitted_date, status enum(pending,prepared,submitted,accepted,rejected), file, remarks`
Doc types: PI, LC, Sales Contract, Commercial Invoice, Packing List, B/L or AWB, Certificate of Origin, GSP, Inspection Certificate, Test Report, Beneficiary Certificate, EXP Form, Bill of Exchange.

### 4.11 Shipment plan

**shipment_plans** — `id, plan_no U, sales_contract_id, buyer_id, planned_ship_date, revised_ship_date, actual_ship_date, ship_mode_id, destination_port, forwarder, booking_no, container_no, status enum(planned,booked,ex_factory,shipped,delivered,short_shipped,cancelled)`
**shipment_plan_items** — `shipment_plan_id, sales_contract_po_id, planned_qty, shipped_qty, balance_qty (computed), production_shipment_id FK nullable (link to the production module's shipments table)`

### 4.12 Communication & handover

**buyer_communications** — `sales_contract_po_id nullable, style_id nullable, buyer_id, subject, body, direction enum(in,out), comm_date, channel enum(email,call,meeting,portal), attachment, follow_up_date, status`

**production_handovers** *(the bridge audit record)*
```
id, sales_contract_po_id U, production_plan_id, plan_line_id
handover_date, handed_over_by, received_by
pcd_status, checklist_snapshot json     -- proof of what passed at handover time
status enum(pending,handed_over,rejected,rolled_back)
rollback_reason
```

---

## 5. MODULE SPECS

### M01 — MASTER DATA
CRUD for every table in §4.1 with DataTables, active/inactive toggle, Excel import/export, and dependency-safe delete (block with a list of references).
**AC:** Production module's existing screens continue to work using these masters with zero breakage.

---

### M02 — INQUIRY MANAGEMENT
Screens: list (with ageing badge), create/edit, convert-to-style, convert-to-order, lost-reason capture.
Fields: Inquiry Given Date, Merchant Name (merchandiser), Buyer, Season, Allocated Fty, Order Confirmation Due Date, Product Type, target qty/price/ship date.
Rules: converting an inquiry auto-creates the Style (development status = `new`) and carries buyer/season/merchandiser/factory forward. Inquiry ageing alert when `today > order_confirmation_due_date` and status is still `open`.
**AC:** An inquiry converts to a style and later to a sales contract without any re-typing.

---

### M03 — STYLE DEVELOPMENT
Screens: style list (card view with image), create/edit with tabs — **Basic | Images | Measurement Chart | Parts & Embellishment | Operations/SMV | Files**.
* **Parts & Embellishment tab** is mandatory: pick parts (Front, Back, Sleeve, Collar, Cuff, Pocket…), set qty per garment, and tick **Print / Embroidery / Applique / Studs-Stones / Heat-seal** per part with placement + artwork upload.
* Measurement chart: POM rows × size columns with tolerances, Excel import/export, revision history.
* Repeat style: clone from a parent style (copies parts, BOM, measurements, cost sheet as a new version).
**AC:** The part/embellishment ticks made here appear automatically on every bundle created in Production — no re-configuration on the floor.

---

### M04 — SAMPLE MANAGEMENT
Screens: sample board (Kanban by status), sample list, request form, submit form (with courier + tracking), approval form (with buyer comment + attachment), revision chain view.
Rules: submission after `required_date` flags red; rejection auto-creates the next revision request; approval writes back to the matching T&A task (`auto_source = sample`).
Dashboard: pending samples by type, ageing, buyer-wise approval turnaround (avg days request→approval).
**AC:** Approving a "1st PP" sample instantly marks the T&A task `1st PP Approval` as done with the correct actual date.

---

### M05 — BOM & CONSUMPTION
Screens: BOM builder (grouped fabric / trims / accessories / packing), consumption calculator, version compare, approve.
* Fabric: enter YY per colour → system computes `Fabric Requirement = YY × PO qty × (1+wastage%)` and pushes it into the T&A `Fabric YY` and `Fabric Requirement` columns.
* Trims: consumption per garment × qty → required qty → feeds the booking module directly ("Create Booking from BOM" button).
* Shortage view: required vs booked vs received vs balance, per item, per PO.
**AC:** One click turns an approved BOM into draft material bookings covering every item, with no manual qty entry.

---

### M06 — COSTING
Screens: cost sheet builder (fabric / trims / process / CM / commercial groups), what-if panel (change SMV, efficiency, rate → live FOB), version compare side-by-side, submit → approve workflow, PDF export in buyer format.
Formulas:
```
CM = (SMV ÷ efficiency%) × minute rate
Fabric cost      = Σ (consumption × rate)
Total cost       = fabric + trims + accessories + print/emb + wash + CM + commercial + freight + testing + overhead
Offer price      = total cost ÷ (1 − profit%)
Margin %         = (final price − total cost) ÷ final price × 100
```
Rules: only an approved cost sheet can be linked to a sales contract; `cost_smv`, `cm` and `fob_foc` on the PO line are copied from it (read-only, matching the T&A columns).
**AC:** Cost SMV / CM / FOB shown in T&A always equal the approved cost sheet values.

---

### M07 — SALES CONTRACT / ORDER CONFIRMATION
Screens: contract list, create/edit with a **PO grid**: one row per PO + style + colour, each expandable into a size-qty breakdown; totals auto-computed; Excel import.
Fields per row: Style, Product Type, Color, Wash Type, Cost SMV, CM, FOB/FOC, PO due date, PO No., PO Qty (+ revised 1, revised 2), PCD (+ Fty possible PCD, revised 1, 2), Shipment Date (+ Fty committed, revised 1, 2), Ship Mode, and the four embellishment flags.
Rules:
* `effective_qty` / `effective_pcd` / `effective_shipment` always resolve to the **latest non-null revision** — every downstream module reads the effective value only.
* Every qty or date revision requires a reason and is written to `tna_task_logs`.
* Confirming a contract **auto-generates the T&A plan** for every PO row from the buyer/product template.
**AC:** Confirming a contract with 3 POs × 2 colours creates 6 T&A plans, each fully populated with template tasks and back-calculated plan dates.

---

### M08 — T&A (THE CORE MODULE)

#### 8.1 Template builder
Screen to define groups + tasks + offsets, clone a template per buyer/product. Ship with a **default template that reproduces the uploaded Excel exactly** (see §14 column map).

#### 8.2 Plan generation
On contract confirm (or manual "Generate T&A"): for each PO row, create `tna_plans` + `tna_tasks` from the template, back-calculating `plan_date = anchor_date + offset_days` (anchor = Shipment / PCD / Order Confirm / PO Due, per task). Skip non-working days if `settings.tna_skip_holidays` is on (holiday calendar table).

#### 8.3 The T&A Grid (the main screen — must look like the Excel)
* Horizontal scrolling grid, **frozen first columns** (Merchant, Buyer, Style, PO, Color, PO Qty), grouped two-row header exactly like the sheet: group band on top, task caption below.
* **Inline editable cells** — click a cell → date picker / text / number by `value_type` → AJAX save → `tna_task_logs` entry.
* **Colour coding:** green = done on/before plan, amber = due within N days (setting, default 3), red = overdue, grey = N/A, blue = auto-filled from another module (read-only).
* Row-level: completion %, overall status, days-to-ship countdown, PCD result badge.
* Filters: buyer, merchandiser, season, style, PO, factory, ship-date range, PCD result, status, "my orders only", "at risk only".
* Views: **PCD view** (default, all groups), **Sample view**, **Fabric view**, **Trims view**, **Delay view**.
* Export to Excel in exactly the uploaded layout; import to bulk-update actual dates.

#### 8.4 Auto-sync rules (no double entry — enforce these)
| T&A task group | Auto source |
|---|---|
| Sample Status (Fit / PP / Size set), Wash Standard, Shade band | `samples` approvals |
| Fabric Status (PI, LC, X-mill, consignments 1-4) | `material_bookings` + `material_consignments` |
| Sewing & Finishing Trims (Thread, Zipper, Labels, Buttons, Poly, Cartons…) | `material_receipts` per item |
| Pilot Status (File handover, Size-set pullout, Pilot stitching/wash/review, PP Meeting) | manual + production feedback |
| Order/Style detail, Embellishment | `sales_contracts` / `sales_contract_pos` (read-only mirror) |

Auto-filled cells are read-only in the grid; hovering shows the source record with a link.

#### 8.5 PCD GATE (auto Pass/Fail — columns 76-80)
Nightly job + on-demand evaluation, run per PO on its `effective_pcd`:
```
if every task with blocks_pcd = true has status in (done, approved, na)  →  pcd_result = PASS
else → pcd_result = FAIL
       pcd_fail_reason      = concatenated names of incomplete blocking tasks
       responsible_dept_id  = dept of the earliest incomplete blocking task
       responsible_person_id= that task's responsible person
```
Default blocking tasks: 1st PP Approval, Wash Standard Approval, Size-set pullout, PP Meeting, Bulk Fabric 1st consignment, all Sewing Trims, File Hand-over.
Manual override allowed with `merch.tna.override_pcd` permission + mandatory reason, logged.

#### 8.6 Alerts
Daily job creating `tna_alerts` for: due in N days, overdue, PCD-blocking task incomplete within 7 days of PCD, sample overdue, consignment overdue, shipment at risk. Delivered via in-app bell + email digest to the merchandiser, cc manager.

**AC:**
- [ ] The grid visually reproduces the uploaded Excel and round-trips through export/import.
- [ ] Approving a sample or receiving a trim updates the T&A without anyone touching the grid.
- [ ] PCD Pass/Fail, reason, responsible dept and person are computed, never typed.

---

### M09 — SUB-T&A: EMBROIDERY / PRINT / AFTER-WASH
Screens: sub-plan header (Style#, PO#, Color, PO Qty, EMB/Print type, Required PSD, Required PFD, Required Qty/day, Plant/Vendor) + a **daily log grid** (Date, Sending Qty, Sending Cum, Receiving Qty, Receiving Cum, Balance, Remarks) with a cumulative line chart of plan vs actual.
Rules: cumulative columns are computed; sending cannot exceed PO qty; receiving cannot exceed sending cum; a shortfall vs `required_qty_per_day` raises an alert. Production's `part_process_jobs` issue/receive events write into this log automatically.
**AC:** A merchandiser sees today's embroidery send/receive without asking the floor.

---

### M10 — MATERIAL BOOKING
Screens: booking list (fabric / trims tabs), create booking (or generate from BOM), PI entry, LC entry, consignment schedule builder (1st–4th), receive entry, in-house status board (per PO: fabric %, sewing trims %, finishing trims %, with a traffic light).
Rules: booked qty must cover BOM required qty (warn on shortfall, block PCD if flagged); `received + balance = booked`; every receipt fires the T&A auto-sync.
**AC:** The T&A Fabric and Trims groups are 100% driven by this module.

---

### M11 — PRODUCTION COORDINATION (**THE BRIDGE**)

**Screen: "Handover to Production"** — list of POs ready to hand over, with a live pre-flight checklist:

| Check | Condition |
|---|---|
| Order confirmed | `sales_contracts.status = confirmed` |
| Cost sheet approved | approved version exists |
| BOM approved | approved version exists |
| PP sample approved | sample type PP status = approved |
| PCD result | `pcd_result = pass` (or overridden with reason) |
| Fabric in-house | ≥ threshold % (setting, default 100 for 1st consignment) |
| Sewing trims in-house | all mandatory items received |
| Size breakdown complete | Σ size qty = effective_qty |
| Style parts defined | at least one part row exists for the style |

**Action:** `ProductionHandoverService::push(SalesContractPo $po)` — inside one transaction:

```
1. Find or create production_plans  (buyer_id, product_id, season_id, up_date = today, plan_no auto)
2. Find or create plan_styles       (style_id, style_name, style_no, styling_confirmed = 'yes')
3. Create plan_lines:
      po_number             ← po_no
      color_id              ← color_id
      fabric_id/fabric_code ← BOM main fabric
      sample_rcv_status     ← PP sample approved ? yes : no
      trim_card_rcv_status  ← trims in-house ? yes : no
      total_order_qty       ← effective_qty
      sample_send_date      ← T&A task '1st PP submit'
      pp_meeting_date       ← T&A task 'PP Meeting'
      plan_cut_date         ← effective_pcd
      plan_cut_close_date   ← T&A / template offset
      sewing_start_date     ← template offset from PCD
      sewing_close_date     ← template offset
      finishing_start_date  ← template offset
      finishing_close_date  ← template offset
      fri_date              ← T&A FRI task
      shipment_date         ← effective_shipment
4. Create plan_line_sizes from sales_contract_po_sizes
5. Sync style_parts: requires_embroidery / requires_print from the style's part flags
   AND from the PO-level flags (print_emb, emb_applique_ih, studs_stones_ih, heat_seal_ih)
6. Set sales_contract_pos.production_plan_line_id and status = 'in_production'
7. Write production_handovers with a JSON snapshot of the checklist
8. Fire ProductionHandedOver event → notify Planning
```

Then the Production module's existing **Confirm Plan** action generates the garment piece barcodes exactly as before.

**Guards**
* Handover is blocked if any mandatory check fails (override needs `merch.handover.override` + reason).
* Re-handover of the same PO is blocked; a qty increase creates a **delta** on the existing plan line, never a duplicate.
* Rollback allowed only while `plan_lines.status = pending` and no cutting exists.

**Reverse feed (production → merchandising):** a scheduled job (or model events) mirrors `plan_line_sizes` progress into a `po_production_progress` read-model so merchandisers see cut / sewn / finished / packed / shipped %, WIP and DHU per PO without querying production tables directly.

**AC:**
- [ ] Zero manual entry in Production Plan — every field arrives from Merchandising.
- [ ] A PO that fails PCD cannot reach production without a logged override.
- [ ] Merchandiser dashboard shows live production progress per PO.

---

### M12 — SHIPMENT PLAN
Screens: shipment plan calendar (month view by ship date), plan vs actual board, booking/forwarder details, short-shipment capture with reason.
Rules: `shipped_qty` is pulled from the production module's `shipments`; balance and short-ship % computed; a slip in the shipment date requires a reason and cascades a warning through the T&A (all downstream plan dates recalculated on demand, with a preview before applying).
**AC:** Ex-factory and shipment dates reconcile with production dispatch records automatically.

---

### M13 — DOCUMENTATION
Screens: per-order document checklist auto-created from the buyer's template with due dates, upload + status, overdue badges, bulk ZIP download, document register report.
**AC:** No order can be marked `closed` while a mandatory document is missing.

---

### M14 — BUYER COMMUNICATION
Thread-style log per style/PO: date, direction, channel, subject, body, attachments, follow-up date with reminder. Searchable across all orders.

---

### M15 — REPORTS & DASHBOARDS

**Merchandiser dashboard:** my orders by status, T&A tasks due today/this week/overdue, PCD risk list, samples pending approval, materials not booked, production progress of my POs, shipments this month.

**Management dashboard:** order book value by buyer/season, on-time PCD %, on-time shipment %, average sample approval turnaround, order-to-ship lead time, delay reasons Pareto, department-wise responsibility for PCD failures, capacity vs booked qty by month/factory.

**Reports (all with date/buyer/merchandiser/style/PO filters, Excel + PDF export):**
1. T&A status report (the Excel replica)
2. PCD Pass/Fail analysis with responsible dept & person
3. Sample status & approval turnaround
4. BOM vs booking vs receiving shortage report
5. Fabric & trims in-house status by PO
6. Costing summary & margin analysis by buyer/style
7. Order book & value report
8. Delay analysis: plan vs actual per milestone, days late
9. Sub-T&A (emb/print/after-wash) daily send-receive & balance
10. Shipment plan vs actual, short shipment
11. Buyer-wise performance scorecard
12. Merchandiser workload & performance
13. Order profitability (planned cost vs actual)
14. Document compliance register

---

## 6. GLOBAL RULES & DATA INTEGRITY

1. **Effective value rule:** anywhere qty/PCD/shipment is used, resolve the latest non-null revision. Never read the base column directly.
2. Every revision (qty or date) requires a reason and writes to `tna_task_logs`.
3. Auto-synced T&A cells are read-only in the UI and cannot be edited via the API either.
4. Σ `sales_contract_po_sizes.qty` must equal `effective_qty` before handover.
5. All money `decimal(15,4)`, percentages `decimal(6,2)`, qty integers.
6. Soft delete everywhere; blocked if referenced downstream.
7. Timezone `Asia/Dhaka`; store UTC, display local.
8. Row-level merchandiser scoping enforced in repositories, not only in the UI.
9. Every list ≥ 500 rows must be server-side paginated; the T&A grid must remain usable at 20 000+ rows (the sample file has 575 rows × 81 columns — design for 50× that).

---

## 7. TESTING (must pass)

1. Inquiry → style → contract conversion carries all fields with no re-entry.
2. Contract confirm generates one T&A plan per PO row with correct back-calculated plan dates.
3. Sample approval auto-updates the matching T&A task.
4. Material receipt auto-updates the matching trims/fabric T&A task.
5. PCD evaluation returns FAIL with the correct reason + responsible dept when a blocking task is incomplete.
6. PCD FAIL blocks handover; override requires permission + reason and is logged.
7. Handover creates exactly one plan line with a correct size breakdown and correct date mapping.
8. Re-handover of the same PO is rejected; a qty increase creates a delta only.
9. Embellishment flags propagate into `style_parts` and then to bundles in Production.
10. Sub-T&A cumulative columns compute correctly and receiving cannot exceed sending.
11. Costing formulas (CM, total cost, offer price, margin %) return exact expected values.
12. Fabric requirement = YY × qty × (1+wastage%) exactly.
13. Effective qty/PCD/shipment resolution picks the correct revision in all 3 cases.
14. A merchandiser cannot see another merchandiser's orders.
15. T&A Excel export → import round-trip preserves every value.

---

## 8. DELIVERABLES

1. Migrations, models with relations/casts/enums, services, repositories, form requests, policies, controllers.
2. Blade views extending the **existing** master layout; sidebar entries added to the existing menu.
3. `routes/merchandising.php` + the bridge service.
4. Seeders: masters, default T&A template (§14 map), demo data (§13).
5. Excel import/export templates for T&A, sales contract, BOM, measurement chart.
6. Scheduled jobs: PCD evaluation, alert generation, production progress mirror, email digest.
7. Test suite (§7) passing.
8. `README_MERCHANDISING.md`: install, permissions, module walkthrough, T&A template configuration, bridge behaviour, troubleshooting.
9. Updated ERD covering Merchandising + Production with the bridge relations highlighted.

---

## 9. BUILD PHASES

| Phase | Scope | Done when |
|---|---|---|
| **P1** | Masters (§4.1), roles/permissions, merchandiser scoping, menu integration | Production keeps working on the shared masters |
| **P2** | Inquiry + Style Development (incl. parts & embellishment, measurement chart) | Inquiry → style conversion works |
| **P3** | Sample management + board + approval workflow | Test #3 passes |
| **P4** | BOM & consumption + shortage view | Test #12 passes |
| **P5** | Costing with versions + approval + PDF | Test #11 passes |
| **P6** | Sales Contract / order confirmation + size breakdown + import | Test #1, #13 pass |
| **P7** | T&A template builder + default template reproducing the Excel | Template seeds all 81 columns |
| **P8** | T&A plan generation + the grid (frozen cols, inline edit, colour coding, export/import) | Tests #2, #15 pass |
| **P9** | T&A auto-sync engine (sample + booking + production sources) | Tests #3, #4 pass |
| **P10** | PCD gate + alerts + scheduled jobs | Tests #5, #6 pass |
| **P11** | Sub-T&A (emb/print/after-wash) + daily logs + chart | Test #10 passes |
| **P12** | Material booking, PI/LC, consignments, receipts, in-house board | Test #4 passes |
| **P13** | **Production handover bridge** + reverse progress feed | Tests #7, #8, #9 pass |
| **P14** | Shipment plan + documentation + buyer communication | Docs block order closure |
| **P15** | Dashboards + all 14 reports | Numbers reconcile with production data |
| **P16** | Tests, README, ERD, performance tuning on the T&A grid | Full suite green |

---

## 10. DEFINITION OF DONE

- [ ] Production Plan is never entered by hand again — it is created only by the handover bridge.
- [ ] Buyer / style / colour / size / fabric masters have a single owner and no duplicates exist.
- [ ] The T&A grid reproduces the uploaded Excel layout, group headers included, and round-trips via Excel.
- [ ] Sample approvals and material receipts update the T&A automatically; those cells are read-only.
- [ ] PCD Pass/Fail + reason + responsible dept + responsible person are computed by the system.
- [ ] A failed PCD physically blocks handover to production without a logged override.
- [ ] Sub-T&A daily send/receive for embroidery, print and after-wash works is fed by the production floor.
- [ ] Merchandisers see live production progress (cut/sewn/finished/packed/shipped) per PO.
- [ ] Every date and quantity revision is logged with a reason and an audit trail.
- [ ] Row-level scoping works: a merchandiser sees only their own orders.
- [ ] Full test suite passes; seeded demo data lets someone walk inquiry → shipment in under 20 minutes.

---

## 11. APPENDIX A — ENUM REFERENCE

```
InquiryStatus:     open, quoted, confirmed, lost, cancelled
DevelopmentStatus: new, in_development, sample_stage, approved, in_production, closed
SampleStatus:      requested, in_progress, submitted, approved, rejected, resubmit, cancelled
BomStatus:         draft, submitted, approved, revised
CostSheetStatus:   draft, submitted, approved, rejected, revised
ContractStatus:    draft, confirmed, in_production, shipped, closed, cancelled
PoStatus:          pending, tna_created, pcd_passed, pcd_failed, in_production, shipped, closed
TnaTaskStatus:     pending, in_progress, done, approved, na, delayed
PcdResult:         pending, pass, fail
BookingStatus:     draft, booked, pi_issued, lc_opened, in_transit, partial_received, received, closed, cancelled
SubProcessType:    embroidery, print, after_wash
HandoverStatus:    pending, handed_over, rejected, rolled_back
PriceType:         FOB, CM, CMT, CIF, DDP, FOC
```

---

## 12. APPENDIX B — DEFAULT T&A TEMPLATE (seed exactly this — mirrors the uploaded file)

**Group: Order status** *(header fields on `tna_plans`)*
`Inquiry Given date` · `Merchant Name` · `Order confirmation due date` · `Allocated Fty`

**Group: Style Detail** *(mirrored from `sales_contract_pos`, read-only in the grid)*
`Buyer` · `Season` · `Style Name / Number` · `Product Type` · `Color` · `Wash type` · `Cost SMV` · `CM` · `FOB/FOC` · `PO due date` · `PO No.` · `PO Qty` · `PO Qty revised 1` · `PO Qty revised 2` · `PCD` · `Fty Possible PCD` · `PCD revised 1` · `PCD revised 2` · `Shipment Date` · `Fty Committed Delivery` · `Shipment revised 1` · `Shipment revised 2` · `Ship Mode`

**Group: Embellishment** *(yesno/na — drives production routing)*
`Print / Emb` · `EMB Applique IH` · `Studs/ Stones IH` · `Heat seal IH`

**Group: Sample Status** *(auto_source = sample)*
`Fit Request date` · `Fit Submission` · `Fit Approval` · `2nd Fit submission` · `2nd Fit Approval` · `1st PP request` · `1st PP submit` · `1st PP Approval` ← *blocks_pcd*

**Group: Wash Status** *(auto_source = sample)*
`Wash Standard Approval` ← *blocks_pcd* · `Shade band submission` · `Shade band Approval`

**Group: Pilot Status** *(manual + production)*
`File Hand over Date` ← *blocks_pcd* · `Size set Fabric & Trims (Pullout)` ← *blocks_pcd* · `Pilot Stitching` · `Pilot Wash` · `Pilot Review` · `PP Meeting` ← *blocks_pcd* · `Remarks`

**Group: Fabric Status** *(auto_source = material_booking)*
`Fabric YY` (number, from BOM) · `Fabric Requirement` (number, computed) · `Bulk Fabric PI (Booking date)` · `Bulk Fabric LC` · `Fabric Mill Country` (text) · `Bulk Fabric X mill` · `Bulk Fabric 1st consignment` ← *blocks_pcd* · `Bulk Fabric 2nd consignment` · `Bulk Fabric 3rd consignment` · `Bulk Fabric 4th consignment` · `Remarks`

**Group: Sewing trims Status** *(auto_source = material_booking, item-wise; all blocks_pcd)*
`Thread` · `Zipper` · `Main Label` · `Size Label` · `Care Label` · `Elastics` · `Buttons` · `Velcro` · `Remarks`

**Group: Finishing Trims** *(auto_source = material_booking, item-wise)*
`Price tag` · `Price Stickers` · `Buttons` · `Cords` · `Poly Bags` · `Others` · `Cartons`

**Group: PCD Pass or Fail** *(computed by the PCD gate — never typed)*
`PCD Pass or Fail` · `Reason` · `Responsible Dpt` · `Responsible Person` · `Remarks`

**Sub-T&A sheets** (Embroidery / Print / After-wash works): header = `Style #`, `PO #`, `Color`, `PO Qty`, `EMB type`, `Required PSD`, `Required PFD`, `Required Qty /day`, `Plant Name`; daily grid = `Date`, `Sending qty`, `Sending Cum`, `Receiving Qty`, `Recving Cum`, `Remarks`.

---

## 13. APPENDIX C — SEED / DEMO DATA

* Buyers: TCP, TAHARI, ZARA, Splash, Baby Shop, Terranova, Lee, Bonobo, CORVEX, PDS, Tomadex.
* Merchandisers: Mr. Mizan, Mostaque, Shohag, Saddam Hossain, Nurul Kobir, Sunny.
* Factories: DGL, DAL/DGL.
* Product types: Unisex Jacket, Mens Pant, Kids Pant, Baggy, Skirtall, Stretch Chino, Denim Jacket, Jogger Jean, Fleece.
* Wash types: Enzyme Wash, Stone Wash, Rinse, Garment Dye, No Wash.
* Ship modes: SEA, AIR, SEA-AIR, TRUCK.
* Trims: the full list from the T&A groups.
* Sample types: Proto, Fit, 2nd Fit, Size Set, SMS, 1st PP, PP, TOP, Shipment, Wash Standard, Shade Band.
* Default T&A template with every task in §12 and sensible offsets (e.g. PP Approval = PCD − 20 d, Bulk Fabric 1st consignment = PCD − 15 d, Sewing trims = PCD − 10 d, PP Meeting = PCD − 2 d, Sewing start = PCD + 2 d, Shipment = PCD + 30 d).
* One demo order reproducing a row from the uploaded file: Buyer **CORVEX**, Merchant **Mr. Mizan**, Fty **DAL/DGL**, Style **RUE1 – Unisex Jacket – Black**, PO `4500396948`, Qty 10 000, Cost SMV 58.84, CM 3.00, FOB 4.82, Fabric YY 2.52, Fabric Requirement 25 200, mill country China, wash YES, heat-seal YES, PCD result **Fail** with reason *"Due to bulk fabric not received"*, responsible dept **Merchandiser** — so the PCD-fail path is demonstrable out of the box.
* A second demo order that passes PCD, so the handover-to-production path can be demonstrated end-to-end into the existing Production module.

---

## 14. APPENDIX D — BRIDGE FIELD MAP (Merchandising → Production)

| Production field | Source |
|---|---|
| `production_plans.buyer_id / product_id / season_id` | `sales_contracts` + PO row |
| `production_plans.up_date` | handover date |
| `plan_styles.style_no / style_name` | `styles` |
| `plan_styles.styling_confirmed` | PP sample approved ? `yes` : `no` |
| `plan_lines.po_number` | `sales_contract_pos.po_no` |
| `plan_lines.color_id` | `sales_contract_pos.color_id` |
| `plan_lines.fabric_code` | BOM main fabric item code |
| `plan_lines.sample_rcv_status` | PP sample status |
| `plan_lines.trim_card_rcv_status` | trims in-house status |
| `plan_lines.total_order_qty` | `effective_qty` |
| `plan_lines.sample_send_date` | T&A `1st PP submit` |
| `plan_lines.pp_meeting_date` | T&A `PP Meeting` |
| `plan_lines.plan_cut_date` | `effective_pcd` |
| `plan_lines.plan_cut_close_date` | template offset from PCD |
| `plan_lines.sewing_start_date / sewing_close_date` | template offsets |
| `plan_lines.finishing_start_date / finishing_close_date` | template offsets |
| `plan_lines.fri_date` | T&A FRI task |
| `plan_lines.shipment_date` | `effective_shipment` |
| `plan_line_sizes.*` | `sales_contract_po_sizes` |
| `style_parts.requires_embroidery` | style part flag OR `emb_applique_ih = yes` |
| `style_parts.requires_print` | style part flag OR `print_emb = yes` / `heat_seal_ih = yes` |

---

**END OF MASTER BUILD PROMPT.**
Build exactly what is written here. Where anything is ambiguous, choose the option that (a) eliminates double data entry, (b) keeps a single owner for each piece of master data, and (c) prevents an unready order from reaching the production floor.