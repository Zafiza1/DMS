# ADR-0002: Modular Monolith Architecture

| Field | Value |
|---|---|
| Status | Accepted |
| Date | 2026-12-03 |
| Deciders | system-architect (pending human approval) |
| Related | ARCHITECTURE v0.1, PRD-0001 |

## Context
DMS has 8 bounded domains (Requests, Planning, Fleet, Warehouse, Trips, Reconciliation, Reporting, Integrations) plus Identity/Audit. Volume is modest (20–100 DR/day, 10–30 vehicles). Team size is small; zero-cost mode.

## Options Considered
### Option 1: Modular monolith — one Laravel app, domain modules under `app/Domain/*`
- Pros: simple deploy, transactional consistency across DR→Plan→Shipment→Trip (crucial for controlled changes & closure), matches Asset_Tracker structure, low ops overhead
- Cons: single point of deployment; module boundaries enforced by convention/review

### Option 2: Microservices
- Pros: independent scaling/deployment per domain
- Cons: distributed transactions for the core Request→Plan→Trip chain become very hard; ops cost far exceeds need at this scale

### Option 3: ERP module inside internal/custom ERP
- Pros: native data access
- Cons: couples release cycles to ERP; ERP is custom/internal with unknown extension model; transport logic is complex enough to warrant its own app

## Decision
**Option 1** — modular monolith with explicit domain modules, policies, and state machines. Extract a service only if a measured need appears.

## Consequences
### Positive
- ACID transactions across the whole job chain; simpler reconciliation
- One codebase, one test suite, one deploy
### Negative / Trade-offs
- Discipline required to prevent module coupling (enforced via architecture review + lint rules)
### Follow-up Actions
- [ ] Define module dependency rules (Integrations may depend on domain events only; no cross-module DB joins)

## Compliance / Verification
- Architecture review checklist at S5; module-boundary lint in CI (planned).
