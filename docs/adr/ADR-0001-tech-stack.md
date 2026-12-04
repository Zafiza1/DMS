# ADR-0001: Technology Stack — Laravel 13 + React 19 + PostgreSQL + Sanctum

| Field | Value |
|---|---|
| Status | Accepted |
| Date | 2026-12-03 |
| Deciders | system-architect (pending human approval — architecture area) |
| Related | PRD-0001, SRS-0001, ARCHITECTURE v0.1 |

## Context
DMS must be built at zero cost (no paid services), by a team already running `company_project/Asset_Tracker`, and must integrate with an internal/custom ERP and Asset_Tracker. The concept doc suggested "Odoo or other ERP" + PostgreSQL, but the company already operates a Laravel+React stack.

## Options Considered
### Option 1: Match Asset_Tracker stack — Laravel 13 (PHP 8.3) + Sanctum + PostgreSQL + React 19/Vite/Tailwind SPA
- Pros: proven in-house, shared skills/components, same auth pattern (Sanctum), easiest integration with Asset_Tracker, zero license cost, self-hostable
- Cons: SPA requires separate frontend deploy; two runtimes (PHP + Node build)

### Option 2: Odoo module
- Pros: ERP-native integration if Odoo were the ERP
- Cons: company ERP is internal/custom, not Odoo; Odoo CE limits; heavier customization cost; diverges from existing stack

### Option 3: Laravel + Blade/Livewire (no SPA)
- Pros: single runtime, simplest deploy
- Cons: driver mobile UX and rich plan-builder UI weaker; diverges from Asset_Tracker frontend conventions

## Decision
**Option 1** — Laravel 13 + PostgreSQL + Sanctum backend, React 19 + Vite + Tailwind 4 + react-router SPA frontend. Same stack as Asset_Tracker.

## Consequences
### Positive
- Skill & code reuse; consistent tooling; known deployment pattern
- Sanctum token auth already familiar to team
### Negative / Trade-offs
- Node toolchain needed for frontend builds
- Two services to deploy (can be same host)
### Follow-up Actions
- [ ] Confirm hosting target with devops
- [ ] Scaffold repo from Asset_Tracker conventions

## Compliance / Verification
- `composer.json`/`package.json` pinned versions reviewed at scaffold; CI lint+tests green.
