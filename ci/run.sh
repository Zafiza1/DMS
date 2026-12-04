#!/usr/bin/env bash
# Local CI for DMS (T-002). Run from the repo root before opening a PR:
#   bash ci/run.sh
# Mirrors .github/workflows/ci.yml. Exits non-zero on the first failing step.
set -euo pipefail
cd "$(dirname "$0")/.."

step() { printf '\n==> %s\n' "$*"; }

step "backend: style (pint --test)"
(cd backend && vendor/bin/pint --test)

step "backend: tests (phpunit, sqlite in-memory)"
(cd backend && php -d memory_limit=2G artisan test --compact)

step "backend: dependency audit (composer audit)"
(cd backend && composer audit --no-interaction --abandoned=report)

step "frontend: lint (oxlint)"
(cd frontend && npm run lint --silent)

step "frontend: build (vite)"
(cd frontend && npm run build --silent)

step "frontend: dependency audit (npm audit, high+)"
(cd frontend && npm audit --audit-level=high)

step "secrets: gitleaks"
if command -v gitleaks >/dev/null 2>&1; then
  gitleaks git --no-banner --redact .
else
  echo "gitleaks not installed locally — skipped (runs in GitHub Actions)."
fi

printf '\nCI passed.\n'
