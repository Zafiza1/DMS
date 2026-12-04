# ADR-0003: Integration Strategy — Anti-Corruption Adapters + Transactional Outbox

| Field | Value |
|---|---|
| Status | Accepted |
| Date | 2026-12-03 |
| Deciders | system-architect (pending human approval) |
| Related | ARCHITECTURE v0.1 §8, PRD FR-006/FR-054 |

## Context
DMS must (a) pull business references from the internal/custom ERP (SO/PO) and push job status/POD back; (b) read/write asset & cylinder serial data in Asset_Tracker. ERP API spec is unknown; both integrations must not block core DMS operations.

## Options Considered
### Option 1: Anti-corruption layer — `Integrations` module with per-system adapters, DTOs, and an outbox table + retry queue
- Pros: ERP/AT schema changes isolated; DMS works fully standalone; reliable eventual delivery; testable via contract tests
- Cons: eventual consistency (status in ERP lags DMS by seconds–minutes)

### Option 2: Synchronous direct calls everywhere
- Pros: simplest mental model
- Cons: ERP outage blocks dispatch/closure — unacceptable for ops continuity

### Option 3: Shared database with ERP/Asset_Tracker
- Pros: no API needed
- Cons: violates system boundaries, couples schemas, impossible if systems on different stacks/hosts

## Decision
**Option 1** — all external communication goes through adapters behind the `Integrations` module; outbound events written to an outbox in the same DB transaction as the state change, then delivered by queue workers with retry/backoff and dead-letter handling.

## Consequences
### Positive
- Resilience: DMS fully functional during ERP/AT downtime
- Clean contract boundary; adapters can be mocked in tests
### Negative / Trade-offs
- Status propagation is asynchronous; UI must show "sync pending" states
- Need reconciliation job for stuck outbox entries
### Follow-up Actions
- [ ] Obtain ERP API spec (open Q5 follow-up)
- [ ] Verify Asset_Tracker endpoints for asset movement events
- [ ] Design outbox schema in Stage 6 (DATABASE-SCHEMA)

## Compliance / Verification
- Integration tests with recorded fixtures; chaos test: ERP down → dispatch/closure still works.
