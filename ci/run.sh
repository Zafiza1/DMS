#!/usr/bin/env bash
# Local CI for DMS (T-002). Run from the repo root before opening a PR:
#   bash ci/run.sh                  # full run
#   SKIP_GITLEAKS=1 bash ci/run.sh  # when gitleaks is not installed locally
# Mirrors .github/workflows/ci.yml. Exits non-zero on the first failing step.
# Assumes dependencies are installed (composer install, npm ci) and backend/.env exists.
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
skipped=""
if command -v gitleaks >/dev/null 2>&1; then
  gitleaks git --no-banner --redact .
elif [ "${SKIP_GITLEAKS:-0}" = "1" ]; then
  echo "WARNING: gitleaks not installed - SKIPPED (SKIP_GITLEAKS=1). It still runs in GitHub Actions."
  skipped=" (gitleaks SKIPPED)"
else
  echo "gitleaks not installed. Install it, or rerun with SKIP_GITLEAKS=1 to skip this step locally." >&2
  exit 1
fi

printf '\nCI passed%s.\n' "$skipped"
