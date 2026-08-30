# CLAUDE.md — Project Rules (Garments Manufacturing ERP, Laravel)

> Place this file in the **project root**. Claude Code reads it automatically in every session.
> The full specification lives in `docs/GARMENTS_ERP_MASTER_PROMPT.md` — read it before any phase.

## Project identity

This is a **configurable Garments Manufacturing ERP + MES platform** built on Laravel — not a CRUD app.
Core non-negotiable idea: **different styles have completely different production routes.**
**Never hard-code a production sequence anywhere.**

## Hard rules

1. **No hard-coded business flow.** Routing, QC checkpoints, priority rules, notification rules and process conditions are **data-driven master data**, not `if/else` in controllers.
2. **No business logic in controllers.** Controllers orchestrate HTTP only. Logic → Services/Actions/Domain classes.
3. **Quantity integrity is sacred.** Every quantity mutation (input/output/reject/rework/repair/hold/scrap/balance) runs inside a DB transaction and must conserve quantity. No unexplained creation or loss.
4. **Never mutate history.** BOM, costing, production routes and production plans are **versioned**. Historical production facts are immutable. Use versions + effective dates.
5. **Server-side authorization always.** Policies + permissions. Frontend restrictions are never sufficient.
6. **Audit everything important:** who, what, old value, new value, reason, timestamp, IP/device, approval status.
7. **Multi-factory / multi-line by design.** Every relevant table scopes to factory/line.
8. **Never fabricate success.** If something is incomplete or a test fails, say so precisely.

## Workflow rules

- Work **phase by phase** (PHASE 0 → 17 as defined in the master prompt). Do not jump ahead.
- **Read the repo before editing.** Never assume file contents.
- Present a **plan + file-level change list** before writing code in a new phase.
- One **git branch per phase**: `feature/phase-XX-name`. Small conventional commits. Never commit `.env` or secrets. Never force-push.
- After every phase, actually run and report real output:
  ```bash
  php artisan migrate
  php artisan test
  ./vendor/bin/pint
  ./vendor/bin/phpstan analyse   # if installed
  ```
- Update `docs/IMPLEMENTATION_CHECKLIST.md` after every phase.
- Log every assumption/architectural choice in `docs/DECISIONS.md`.
- **Stop and wait for confirmation** at each major phase boundary unless told to continue automatically.

## Code conventions

- `declare(strict_types=1);` in new PHP classes where the project allows.
- Migrations: explicit FKs, indexes, unique constraints, soft deletes where appropriate.
- Use `decimal` for quantities, weights and consumption — never `float`.
- Form Requests for validation. API Resources/DTOs for API contracts.
- Eager load relationships; no N+1. Index high-volume scan/log tables by date, factory, line, order, style, process, barcode.
- Queues for email/reports/integrations. Scheduler for hourly/daily monitoring and T&A checks.
- Timezone-aware timestamps; factory-specific working calendars.

## Service boundaries

`ProductionRouteService` · `ProcessExecutionService` · `ProductionPlanningService` · `CapacityPlanningService` · `IECalculationService` · `QCService` · `InventoryService` · `BarcodeService` · `WIPService` · `NotificationService` · `TnaService` · `ShipmentService` · `AuditService`

## Process states (canonical list)

`PLANNED, READY, STARTED, IN_PROGRESS, PARTIAL, QC_PENDING, QC_PASSED, COMPLETED, HOLD, REWORK, REPAIR, QC_FAILED, REJECTED, SKIPPED, CANCELLED, SPLIT, MERGED`

## Key formulas

```
Capacity = Available Minutes × Efficiency ÷ SMV
```
Planning must additionally account for manpower, machine availability, material readiness, downtime, setup/changeover and quality losses.

## Traceability chain

```
Order → Style → PO → Color/Size → BOM → Material Lot → Fabric Roll → Lay → Cut
→ Part → Bundle → Process Instance → Garment Piece → Carton → FG → Shipment
```

## Definition of done (per feature)

Migrations + models + relationships + service/action + policy/permissions + routes/controllers/API + UI (if needed) + tests (incl. quantity-conservation and edge cases) + green test run + checklist updated.
