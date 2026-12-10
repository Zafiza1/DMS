# ADR-0004: Driver Offline Support — IndexedDB Outbox + Timestamp Conflict Resolution

| Field | Value |
|---|---|
| Status | Accepted; extended by ADR-0006 (driver/helper PWA, server-authoritative replay supersedes "timestamp wins" for field events) |
| Date | 2026-12-03 |
| Deciders | system-architect (pending human approval) |
| Related | SRS-N-005, FR-040–045, UI-UX SCR-06 |

## Context
Drivers operate in the field with intermittent connectivity. Stop results, quantities, photos, and signatures must not be lost, yet conflicts (e.g., planner changes plan while driver offline) must resolve deterministically.

## Options Considered
### Option 1: Client outbox (IndexedDB) + server-authoritative state machines; conflict = server rejects illegal transitions, client surfaces for rework
- Pros: no lost data; server remains source of truth; simple mental model
- Cons: driver may redo a stop if plan changed mid-trip (mitigated by trip-version check)

### Option 2: CRDT / full offline-first sync
- Pros: seamless offline editing
- Cons: massive complexity for marginal benefit — drivers mostly *append* events, not edit shared state

### Option 3: No offline support (online-only)
- Pros: simplest
- Cons: fails the core field scenario; unacceptable

## Decision
**Option 1** — driver app queues stop-event submissions in IndexedDB, replays on reconnect. Each payload carries `clientEventId` (idempotent) + `tripVersion`; server accepts events only for current trip version/state, rejects stale ones with a clear code the driver UI explains.

## Consequences
### Positive
- No data loss; deterministic conflict handling; idempotent retries safe
### Negative / Trade-offs
- Rare rework when plan changes mid-trip; mitigated by planner change notifications
### Follow-up Actions
- [ ] Define `tripVersion` bump rules in Stage 6 schema
- [ ] E2E test: airplane-mode stop submission → reconnect → sync

## Compliance / Verification
- Playwright offline-emulation test in Stage 9 test plan.
