# Distribution Management System (DMS)

Sistem kendali terpusat untuk seluruh pekerjaan yang membutuhkan armada/personel distribusi:
Distribution Request (SPK) → Distribution Plan → Shipment → Trip → Surat Jalan → POD → Rekonsiliasi.

## Dokumentasi (pipeline artifacts)

| Stage | Dokumen |
|---|---|
| 1 Brief | `docs/brief/PROJECT-BRIEF.md` |
| 2 Requirements | `docs/requirements/PRD-0001.md`, `SRS-0001.md` |
| 3 Flows | `docs/flows/SYSTEM-FLOW.md` |
| 4 UI/UX | `docs/design/UI-UX.md` |
| 5 Architecture | `docs/architecture/ARCHITECTURE.md`, `docs/adr/ADR-0001..0004`, `docs/api/API-SPEC.md` |
| 6 Database | `docs/database/DATABASE-SCHEMA.md` |
| 7 Security | `docs/security/SECURITY-PLAN.md` |
| 8 Plans | `docs/plans/SPRINT-BACKLOG-S1.md` |
| Approvals | `docs/approvals/APR-0001..0003.md` |

## Struktur

- `backend/` — Laravel 13 API (PHP 8.3+, PostgreSQL target; SQLite untuk dev lokal)
- `frontend/` — React 19 + Vite + Tailwind 4 SPA

## Menjalankan (development)

```bash
# Backend
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve        # http://localhost:8000

# Frontend
cd ../frontend
npm install
npm run dev              # http://localhost:5173 (proxy /api → :8000; API di /api/v1)
```

## CI

Jalankan sebelum membuka PR (langkah sama dengan GitHub Actions `.github/workflows/ci.yml`):

```bash
bash ci/run.sh                  # pint, phpunit, composer audit, oxlint, vite build, npm audit, gitleaks
SKIP_GITLEAKS=1 bash ci/run.sh  # jika gitleaks belum terpasang (tetap jalan di GitHub Actions)
```

- Prasyarat: `composer install`, `npm ci`, `backend/.env` sudah ada.
- `gitleaks-action` gratis untuk repo milik akun pribadi; repo milik organisasi butuh secret `GITLEAKS_LICENSE`.
- Job `backend-pgsql` (migrate → reset → migrate → seed + semua test di PostgreSQL 17) hanya jalan di GitHub Actions; lokal memakai SQLite.
- PHPStan belum dipasang (perlu persetujuan penambahan dependency).

## Akun demo (seed — development only)

| Email | Role | Password |
|---|---|---|
| sales@dms.local | requester (Sales) | password |
| sales.head@dms.local | approver (Sales head) | password |
| planner@dms.local | planner | password |
| manager@dms.local | distribution manager | password |
| admin@dms.local | admin | password |
| fleet@dms.local | fleet coordinator | password |
| auditor@dms.local | auditor (read-only) | password |

## Status Sprint 1

Backend: auth (Sanctum), RBAC roles, request lifecycle API (create → dept approval → Distribution validation & operational priority → validated; reject/revision/emergency/cancel), cargo class + location time windows, audit log — 35 feature tests green.
Frontend: login, request form (create + revise), my requests, queue, request detail + approval/validation actions.
Alur status & keputusan: lihat `docs/approvals/APR-0004.md`
