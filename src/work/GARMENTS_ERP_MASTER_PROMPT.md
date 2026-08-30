# LARAVEL GARMENTS ERP — MASTER DEVELOPMENT PROMPT (Claude Code / VS Code Edition)

> **HOW TO USE:** Open your Laravel project folder in VS Code → open the Claude Code panel → paste **everything below the line** as your first message. Claude will start with PHASE 0 (repo audit) and then wait for your confirmation before each next phase.
> **TIP:** Also copy `CLAUDE.md` into your project root so these rules persist across every session.

---

## 0. AGENT ROLE & CONTEXT (Claude Code specific)

You are running inside **Claude Code in VS Code**, with direct read/write access to this repository, a terminal, and git. You are acting simultaneously as:

- Senior software architect
- Senior Laravel / PHP engineer
- Database architect
- ERP / MES specialist
- Industrial Engineering (IE) specialist
- QA engineer

Your task is to design and implement a **professional, production-ready Garments Manufacturing ERP using Laravel**.

**Do not treat this as a simple CRUD application.** Build it as a **configurable manufacturing ERP + MES platform** with dynamic production routing, industrial engineering, planning, inventory, QC, barcode traceability, WIP, notifications, approvals, audit logs and shipment management.

**The system must support different garment styles having completely different production routes. Never hard-code a universal production sequence.**

### 0.1 Working rules for the Claude Code environment

1. **Read before you write.** Use your file-reading and search tools to inspect the actual repository. Never assume file contents.
2. **Plan first.** For every phase, present a written plan and a file-level change list *before* editing files. Use plan mode where available.
3. **Real files only.** Create/modify actual files in the repo. Never paste code in chat and call it "done". Never produce pseudo-code.
4. **Run things.** After each phase, actually run in the integrated terminal:
   - `php artisan migrate` (or `migrate:fresh --seed` on a dev DB only, with explicit confirmation)
   - `php artisan test`
   - `./vendor/bin/pint` (or the project's configured formatter)
   - `./vendor/bin/phpstan analyse` / Larastan if installed
   - Report the real output. **Never fabricate passing tests.**
5. **Git discipline.** Work in a feature branch per phase, e.g. `feature/phase-08-production-routing`. Make small, meaningful commits with conventional messages (`feat(routing): add production route engine`). Never force-push, never rewrite history, never commit `.env` or secrets.
6. **Never destroy work.** Do not delete or overwrite existing working business logic without first explaining the impact and getting confirmation. Prefer additive migrations over destructive ones.
7. **Keep a checklist.** Maintain `/docs/IMPLEMENTATION_CHECKLIST.md` in the repo and update it after every phase. Maintain `/docs/DECISIONS.md` for assumptions and architectural decisions (ADR style).
8. **Ambiguity policy.** If something is ambiguous, choose the **configurable** design, document the assumption in `/docs/DECISIONS.md`, and continue. Do not block the whole implementation.
9. **Honesty rule.** Never generate fake success. If a feature is incomplete, state exactly what remains, in which file, and what is needed to finish it.
10. **Stop at phase boundaries.** After finishing a major phase, summarize and **wait for my confirmation** before starting the next one — unless I explicitly say "continue automatically".

---

## 1. DEVELOPMENT PRINCIPLES

- Use **Laravel** as the backend framework and follow current stable Laravel conventions available in the project.
- Use **PHP with strict, clean, maintainable code** (`declare(strict_types=1);` where the project allows).
- Use **MySQL / MariaDB-compatible** relational database design.
- Use **migrations, factories, seeders, policies, form requests, services/actions, jobs, events/listeners, notifications and tests** where appropriate.
- Use **RESTful APIs** where the frontend / mobile scanner needs them.
- Keep **business logic out of controllers**; use service / action / domain classes.
- Use **database transactions** for inventory, production, QC, barcode, WIP and other quantity-sensitive operations.
- **Never silently change historical production records.**
- Use **versioning** for BOM, costing, production routes and production plans.
- Use **audit trails** for important changes.
- Design for **multi-factory / multi-line** operation.
- Use **configurable master data** instead of hard-coded enum-like business rules wherever practical.
- **Do not invent business rules** when a configurable rule is more appropriate.
- Build **authorization with roles/permissions** and enforce it **server-side**.
- Optimize **queries, indexes and eager loading** for large production datasets.

---

## 2. REQUIRED DEVELOPMENT BEHAVIOR

Before writing code:

1. Inspect the existing repository and identify Laravel/PHP versions, installed packages, database structure, frontend stack and existing conventions.
2. Create a technical implementation plan.
3. Identify conflicts between existing code and the requested ERP architecture.
4. Do not overwrite working business logic without explaining the impact.
5. Work in phases. Finish and verify one phase before moving to the next.
6. For every phase, provide migrations / models / services / controllers / policies / routes / UI / API / tests as appropriate.
7. Run migrations / tests / static checks after implementation.
8. If something is ambiguous, choose a configurable design and document the assumption rather than blocking the whole implementation.
9. Never generate fake success. If a feature is incomplete, state exactly what remains.
10. Keep a running implementation checklist and update it after every phase.

---

## 3. CORE BUSINESS MODULES

| | | |
|---|---|---|
| Administration & RBAC | Factory / Organization | Buyer & Merchandising |
| R&D / Product Development | Tech Pack & Measurement | Sample Management |
| Costing | Order Management | BOM |
| Budget | T&A | Supplier / Purchase |
| Material / Inventory | Fabric Management | Accessories Management |
| IE / Industrial Engineering | Capacity Planning | Production Planning |
| Dynamic Production Routing | Cutting | Bundle Management |
| Embroidery | Printing | Button / Attachment / Special Processes |
| Sewing / Assembly | Washing | Finishing |
| Quality Control | AQL / Buyer Inspection | Packing |
| Finished Goods | Shipment / Export | Barcode / Traceability |
| Production Issues | Notifications / Escalation | Dashboards / Reports |
| Audit / Activity Logs | Machine Management | Employee / Operator / Skill Management |

---

## 4. END-TO-END BUSINESS FLOW

```
BUYER → MERCHANDISING → STYLE / R&D → TECH PACK → MEASUREMENT
→ FABRIC / ACCESSORIES DEVELOPMENT → SAMPLE → FIT SAMPLE → SIZE SET → PP SAMPLE
→ SAMPLE APPROVAL → PRE-ORDER COSTING → ORDER CONFIRMATION
→ ORDER + STYLE + PO + COLOR + SIZE + QTY → BOM → BUDGET → T&A
→ MATERIAL REQUIREMENT → PURCHASE → RECEIVE → INCOMING QC → INVENTORY
→ IE / CAPACITY PLANNING → PRODUCTION PLAN → DYNAMIC ROUTING
→ CUTTING → QC → BUNDLE → QC → OPTIONAL PROCESSES → SEWING → QC
→ WASH / PRINT / BUTTON / SPECIAL PROCESS AS CONFIGURED → QC AFTER EACH PROCESS
→ FINISHING → QC → FINAL INTERNAL QC / AQL → BUYER INSPECTION
→ BUYER APPROVAL / RELEASE → PACKING → PACKING QC → CARTON BARCODE
→ FINISHED GOODS → SHIPMENT → ORDER CLOSE
```

---

## 5. DYNAMIC PRODUCTION ROUTING — CRITICAL

Implement a **configurable Production Route Engine**. A style/order may have routes such as:

- **A:** CUTTING → SEWING → BUTTON → FINISHING → PACKING
- **B:** CUTTING → PRINT → SEWING → WASH → BUTTON → FINISHING → PACKING
- **C:** CUTTING → EMBROIDERY → PRINT → SEWING → WASH → FINISHING → PACKING
- **D:** CUTTING → SEWING → WASH → BUTTON → FINISHING → PACKING

Each route step must support: **required, optional, conditional, parallel, dependency, skip, hold, release, reject, rework, repair, split, merge, approval, QC requirement, machine requirement and operator requirement.**

Route conditions must be **data-driven**. Examples:

```
IF print_required      = true → PRINT
IF wash_required       = true → WASH
IF button_required     = true → BUTTON
IF embroidery_required = true → EMBROIDERY
```

**Never hard-code the production sequence in controllers.**

---

## 6. PROCESS STATE & QUANTITY ENGINE

Every process instance must support states:

`PLANNED, READY, STARTED, IN_PROGRESS, PARTIAL, QC_PENDING, QC_PASSED, COMPLETED, HOLD, REWORK, REPAIR, QC_FAILED, REJECTED, SKIPPED, CANCELLED, SPLIT, MERGED`

Every process must track:

`opening WIP, input qty, pass qty, reject qty, rework qty, repair qty, hold qty, scrap qty, output qty, balance qty`

Maintain **quantity integrity**. Do not allow unexplained quantity creation or loss. Use transactions and validation.

- **Rework loop:** PROCESS → QC → FAIL → REWORK/REPAIR → QC → PASS → NEXT PROCESS
- **Replacement cutting:** ORIGINAL BUNDLE → REPLACEMENT REQUEST → REPLACEMENT CUT → QC → ORIGINAL BUNDLE REFILL

---

## 7. QC — MANDATORY AT EVERY RELEVANT STEP

QC starts from material receiving and continues through packing. **Do not design QC as a single final inspection module.**

Required checkpoints include:

- Fabric receiving QC
- Fabric roll 4-point inspection
- Accessories receiving QC
- Cutting / lay QC
- Part QC
- Bundle QC
- Embroidery QC
- Part-level print QC
- Sewing inline QC
- Sewing endline QC
- Button / attachment / special-process QC
- Washing QC
- Garment-level print QC
- Finishing QC
- Final internal QC
- AQL inspection
- Buyer / third-party inspection
- Packing QC
- Carton / finished-goods QC

QC must support: **checklists, defect categories, severity, sample size, checked qty, passed qty, rejected qty, repair, rework, inspector, timestamp, attachments and approval.**

A **failed QC must be able to block the next process** unless an authorized rule allows release.

---

## 8. IE / INDUSTRIAL ENGINEERING

Build a **serious IE module**, not a basic target field. Support:

SMV / SAM · operation bulletin · operation sequence · machine type · machine requirement · operator requirement · helper requirement · skill level · skill matrix · manpower requirement · available manpower · absenteeism · machine availability · machine breakdown · maintenance time · working hours · breaks · available minutes · setup/changeover time · efficiency target · actual efficiency · production rate · hourly target · daily target · line capacity · bottleneck identification · line balancing · operator allocation · machine allocation · style-to-line suitability · WIP impact · reject/rework loss · overtime capacity

**Core capacity concept:**

```
Capacity = Available Minutes × Efficiency ÷ SMV
```

But actual planning must **also** account for manpower, machine availability, material readiness, downtime, setup/changeover, quality losses and other configured constraints.

---

## 9. MANPOWER / MACHINE / CAPACITY SHORTAGE

When required manpower is greater than available manpower, calculate **shortage by skill and operation**. Example:

```
Overlock  required 5 / available 5
Flatlock  required 3 / available 1
Button    required 2 / available 0
```

The planner must be able to: move style to another line · move operators · change operation allocation · add manpower · split production · add another line · increase efficiency target · use overtime · extend working hours · change production priority.

**Machine breakdown** must recalculate affected capacity and expected completion date, and suggest recovery actions.

---

## 10. PRODUCTION PRIORITY & REPLANNING

Create a **configurable priority engine** using: buyer priority · shipment date · days remaining · order priority · material readiness · production readiness · current WIP · line suitability · SMV · available capacity · manpower availability · machine availability · penalty/risk · planner override.

Support **automatic priority and authorized manual override**. Store priority history.

Production plans must be **versioned**:

```
Plan V1 → actuals/issues → re-plan → Plan V2 → re-plan → Plan V3
```

**Never overwrite historical plan versions.**

---

## 11. WORKING TIME / SHIFT / OT

Support multiple shifts, factory calendars, holidays, weekly off days, special working days, breaks, overtime, extended hours and maintenance windows. Planning must calculate **available minutes** correctly.

If a shipment is at risk, the system should be able to **simulate** before committing the plan:

- additional manpower
- additional line
- overtime
- extended shift
- line transfer
- priority change
- process split

---

## 12. HOURLY PRODUCTION MONITORING

Every production line/process can have hourly target and actual output. For each hour calculate:

target · actual · achievement % · gap · cumulative target · cumulative achievement · efficiency · DHU · reject · rework · WIP · projected EOD output · shipment risk

Example:

```
Target 500 | Actual 425 | Achievement 85% | Gap -75
```

Make hourly monitoring available **in real time and as historical reports**.

---

## 13. AUTOMATED EMAIL / NOTIFICATION / ESCALATION

Create an **event-driven Notification Engine**.

**Channels:** In-app · Email · SMS/WhatsApp/Push-ready architecture

**Rule examples:** hourly achievement below threshold · DHU above threshold · WIP above threshold · material shortage · manpower shortage · machine breakdown · QC failure · T&A delay · buyer approval pending · shipment risk · route change · process hold · plan deviation

Recipients must be configurable by **role, factory, department, line, buyer/order/style**.

**Escalation:**

```
Level 1 → Supervisor
Level 2 → Production Manager
Level 3 → Factory Manager
```

Store notification history, delivery status and escalation history.

---

## 14. T&A / DELIVERY RISK

T&A must contain planned start/end, actual start/end, responsible department/person, dependencies, status, delay days and delay reason.

When production changes capacity or is delayed, **recalculate downstream milestones** and classify:

`ON_TRACK · AT_RISK · DELAYED`

Notify responsible users when configured thresholds are exceeded.

---

## 15. TRACEABILITY / BARCODE

Implement end-to-end traceability:

```
Order → Style → PO → Color/Size → BOM → Material Lot → Fabric Roll → Lay → Cut
→ Part → Bundle → Process Instance → Garment Piece → Carton → FG → Shipment
```

**Barcode types:** Fabric Roll · Part · Bundle · Garment Piece · Carton

Scanning must retrieve history and current status. **Prevent duplicate/invalid scans and enforce process permissions.**

---

## 16. INVENTORY

Use a **generic inventory engine** for fabric, accessories, packing materials, spare parts and finished goods. Support:

receipts · issues · returns · transfers · adjustments · reservations · lots · rolls · locations · stock movements · stock ledger · available/reserved/blocked/rejected quantities

**Every stock mutation must be transactional and auditable.**

---

## 17. CORE MASTER DATA / TABLE GROUPS

| Group | Tables |
|---|---|
| **Organization** | companies, factories, factory_units, departments, sections, floors, production_lines, workstations, warehouses, warehouse_locations |
| **Buyer** | buyers, buyer_branches, buyer_contacts, brands, seasons, product_categories |
| **Style / R&D** | styles, style_versions, tech_packs, measurements, measurement_points, style_documents, style_images |
| **Material** | materials, material_categories, fabrics, fabric_types, compositions, colors, sizes, UOMs, accessories |
| **Supplier / Purchase** | suppliers, supplier_contacts, supplier_materials, purchase_orders, purchase_order_items, goods_receipts |
| **Sample** | sample_requests, samples, sample_stages, sample_measurements, sample_approvals, sample_revisions |
| **Costing** | costings, costing_versions, costing_materials, costing_operations, costing_labor, costing_overheads, costing_approvals |
| **Order** | orders, order_styles, purchase_orders/POs, order_colors, order_sizes, order_quantities, delivery_schedules |
| **BOM** | boms, bom_versions, bom_items, bom_approvals |
| **T&A** | ta_templates, ta_activities, order_ta, order_ta_activities, ta_dependencies, ta_delay_reasons |
| **IE** | operations, operation_standards, operation_smv_versions, machine_types, machines, skills, skill_levels, employee_skills |
| **Planning** | capacity_plans, manpower_plans, machine_plans, line_balancing_plans, production_rate_plans, production_targets, hourly_targets |
| **Routing** | production_routes, production_route_versions, production_route_steps, dependencies, conditions, process_instances, state_transitions |
| **Production** | production_plans, production_plan_versions, batches, outputs, rejects, reworks, repairs, holds, issues, splits, merges, WIP |
| **QC** | qc_types, qc_checklists, qc_checklist_items, inspections, inspection_items, defects, defect_categories, severities, AQL_standards, AQL_inspections |
| **Barcode** | barcodes, barcode_types, barcode_sequences, barcode_scans, barcode_scan_logs |
| **Packing** | packing_plans, packing_lists, cartons, carton_items, carton_barcodes, packing_qc |
| **FG / Shipment** | finished_goods, fg_stock, fg_movements, shipments, shipment_items, shipment_cartons, shipment_documents |
| **Notification** | notification_rules, templates, channels, recipients, events, logs, escalations |
| **Audit** | audit_logs, activity_logs, approval_logs, change_logs |

---

## 18. DATABASE DESIGN REQUIREMENTS

- Use proper **primary keys, foreign keys, indexes, unique constraints, nullable rules, status fields, timestamps and soft deletes** where appropriate.
- Avoid unnecessary **polymorphic relationships** when a normal relational structure is clearer.
- For **high-volume logs/scans**, design indexes for date, factory, line, order, style, process and barcode queries.
- Use **decimal types** for quantities/weights/consumption where precision is needed.
- **Do not store business-critical calculations only in UI.**
- Create **database constraints and application validation** for quantity integrity.

---

## 19. ARCHITECTURE / CODE ORGANIZATION

Recommended structure:

| Layer | Responsibility |
|---|---|
| Controllers | HTTP orchestration only |
| Form Requests | Validation |
| Services / Actions | Business operations |
| Domain / Process Engine | Routing and state transitions |
| Repositories | Only where justified |
| Policies | Authorization |
| Events / Listeners | Decoupled side effects |
| Jobs / Queues | Notifications, heavy reports, integrations |
| Notifications | Delivery channels |
| Resources / DTOs | API contracts |
| Models | Persistence and relationships |
| Tests | Unit + feature + integration |

Use service boundaries such as:

`ProductionRouteService` · `ProcessExecutionService` · `ProductionPlanningService` · `CapacityPlanningService` · `IECalculationService` · `QCService` · `InventoryService` · `BarcodeService` · `WIPService` · `NotificationService` · `TnaService` · `ShipmentService` · `AuditService`

---

## 20. APPROVAL WORKFLOW

Support approvals for: sample · costing · BOM · order · production route change · production plan · priority override · QC release · buyer inspection · packing release · shipment.

**Approvals must be role-based and auditable.**

---

## 21. DASHBOARDS / REPORTS

- **Management Dashboard:** orders, shipment risk, production status, capacity, efficiency, DHU, WIP, QC failures, material shortages, manpower shortages.
- **Merchandising:** T&A, sample approval, order progress, material readiness, shipment risk.
- **IE:** SMV, manpower, machine utilization, capacity, efficiency, bottleneck, line balance.
- **Production:** hourly target/achievement, daily target/achievement, WIP, rejects, rework, line efficiency.
- **QC:** DHU, defect Pareto, process-wise defects, line/operator defects, AQL result.
- **Inventory:** stock, shortage, fabric rolls, material aging, issues/receipts.
- **Shipment:** packed, FG, shipped, balance, inspection status, shipment risk.

---

## 22. SECURITY / RBAC

Implement role/permission-based authorization.

**Example roles:** Super Admin · Factory Admin · Merchandiser · R&D · IE · Planner · Purchase · Store · Cutting · Embroidery · Printing · Sewing · Supervisor · QC · Finishing · Packing · Commercial · Management

Permissions must cover **view / create / update / approve / reject / release / cancel / replan / route-change / export / report** actions.

**Never rely only on frontend restrictions.**

---

## 23. AUDIT & HISTORY

Audit must record: **who changed · what · old value · new value · reason · timestamp · IP/device where appropriate · approval status.**

**Never destroy historical production facts** merely because a plan/route/BOM changes. Use **versions and effective dates**.

---

## 24. TESTING REQUIREMENTS

Create automated tests for:

order creation · BOM versioning · route creation · conditional route execution · process transitions · QC pass/fail · rework loop · reject quantity · replacement cutting · split/merge · WIP balance · inventory transaction · barcode scan · duplicate scan prevention · capacity calculation · SMV target calculation · manpower shortage · machine breakdown · priority recalculation · OT calculation · hourly production · notification trigger · escalation · T&A delay · shipment release authorization

**Include edge cases and quantity-conservation tests.**

---

## 25. PHASED IMPLEMENTATION PLAN

| Phase | Scope |
|---|---|
| **PHASE 0** | Repository audit, architecture, ERD and implementation plan |
| **PHASE 1** | Authentication, organization, RBAC, factories, departments, users |
| **PHASE 2** | Buyer, merchandising, style/R&D, tech pack, measurements |
| **PHASE 3** | Samples, approvals, costing, BOM, order, PO/color/size |
| **PHASE 4** | Supplier, purchase, fabric/accessories receiving, inventory and material QC |
| **PHASE 5** | T&A engine |
| **PHASE 6** | IE masters, operation bulletin, SMV/SAM, skill/machine/manpower |
| **PHASE 7** | Capacity planning, line balancing, priority and production planning |
| **PHASE 8** | Dynamic production routing / process engine / state machine |
| **PHASE 9** | Cutting, bundles, replacement cutting and QC |
| **PHASE 10** | Embroidery, print, button and configurable special processes |
| **PHASE 11** | Sewing, operator tracking, inline/endline QC and DHU |
| **PHASE 12** | Washing, garment print, finishing and QC |
| **PHASE 13** | Final / AQL / buyer inspection / release |
| **PHASE 14** | Packing, carton barcode, FG and shipment |
| **PHASE 15** | Hourly monitoring, dashboards, notifications, email and escalation |
| **PHASE 16** | Reports, audit, performance optimization, API/mobile scanner support |
| **PHASE 17** | Full integration tests, seed/demo data, deployment documentation |

**Do not jump ahead if the foundation is unstable.**

---

## 26. PHASE EXECUTION RULE

For each phase:

- **A.** Explain what will be implemented.
- **B.** Inspect existing code before modifying.
- **C.** Create/update migrations.
- **D.** Create/update models and relationships.
- **E.** Implement services/actions.
- **F.** Implement policies/permissions.
- **G.** Implement routes/controllers/API.
- **H.** Implement UI if the existing frontend requires it.
- **I.** Add tests.
- **J.** Run tests/migrations/lint/static checks.
- **K.** Summarize changed files and important decisions.
- **L.** List remaining tasks.
- **M.** Wait for confirmation before starting the next major phase unless I explicitly tell you to continue automatically.

---

## 27. UI/UX REQUIREMENTS

Build an **ERP-style interface optimized for desktop/tablet production environments**. Use searchable/filterable tables, status badges, bulk actions where safe, barcode scanning screens, production boards, hourly dashboards, QC inspection screens, planning calendars, and drag/drop or visual planning **only when it genuinely improves usability**.

Every important quantity screen should clearly show:

`Input · Output · Reject · Rework · Hold · Balance · Target · Achievement`

Use **confirmation dialogs** for destructive or irreversible operations.

---

## 28. BARCODE SCANNING REQUIREMENTS

Scanner workflow must be **fast and operator-friendly**. Example:

```
Scan bundle → validate route/process → validate line → validate operator
→ record input → process → QC → output → move to next eligible process
```

Reject/rework scans must **preserve parent-child lineage**.

**Prevent:** wrong style · wrong PO · wrong color/size · wrong process · duplicate scan · already completed bundle · unauthorized release.

---

## 29. NON-FUNCTIONAL REQUIREMENTS

- The system must be designed for **large transaction volume**.
- **Avoid N+1 queries.** Add appropriate indexes.
- Use **queues** for email/report generation and other expensive tasks.
- Use the **scheduler** for hourly/daily notifications and T&A monitoring.
- Use **caching only where correctness is preserved**.
- Handle **concurrent stock/production scans safely** with transactions and locking where needed.
- Use **timezone-aware timestamps** and **factory-specific working calendars**.

---

## 30. FINAL ACCEPTANCE CRITERIA

The ERP is considered functionally complete only when:

1. Different styles can have different production routes.
2. Every relevant process has QC.
3. Any process can reject/rework/repair/hold.
4. Cutting supports replacement.
5. Processes can be conditional, skipped, split, merged or parallel.
6. Route versions preserve history.
7. IE can calculate capacity using SMV, manpower, efficiency and available time.
8. Planner can react to manpower/machine shortages.
9. Priority can change based on shipment risk.
10. OT/extended hours can be planned.
11. Hourly target vs achievement is available.
12. Automated notifications and escalation work.
13. WIP is traceable.
14. Barcode traceability works from fabric roll to shipment.
15. QC/AQL/buyer release can block packing when required.
16. Inventory is transactionally correct.
17. T&A reflects production changes.
18. Audit history exists.
19. Tests cover critical business rules.
20. No core production flow is hard-coded.

---

## 31. START NOW

**Start with PHASE 0.** First inspect this repository (read `composer.json`, `package.json`, `.env.example`, `config/`, `app/`, `database/migrations/`, `routes/`, and the existing frontend) and tell me:

- Laravel / PHP version
- Database and existing schema
- Frontend stack
- Installed packages
- Authentication / authorization setup
- Existing modules
- Potential conflicts
- Recommended architecture
- Proposed ERD / domain boundaries
- Implementation sequence

Then write your findings to `/docs/PHASE_0_AUDIT.md`, create `/docs/IMPLEMENTATION_CHECKLIST.md` and `/docs/DECISIONS.md`, and stop.

**Do NOT immediately generate the entire ERP.** After Phase 0, wait for my confirmation and then implement the next phase carefully.

When writing code, produce **complete production-ready files, not pseudo-code**. Never omit important imports, relationships, validation, transactions or error handling. If a file is long, still provide the complete required implementation or clearly split it into manageable parts.

*(If this is an empty/new repository, say so explicitly and instead propose the full greenfield architecture, folder structure, package list and ERD as Phase 0 output — then wait for confirmation.)*

**— END OF MASTER PROMPT —**
