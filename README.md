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

## Tes E2E (Playwright, T-016 / T-036)

```bash
cd frontend
npx playwright install chromium   # sekali saja; versi @playwright/test dikunci 1.65.1
npm run e2e                      # atau: npm run e2e:headed
npm run e2e:field                # aplikasi sopir/helper (T-087), lihat di bawah
```

- **Suite field PWA (T-087, `e2e/field`, `playwright.field.config.js`)**: build production disajikan seperti nginx (`e2e/support/field-server.mjs`, :5793): header keamanan dibaca dari `deploy/gcp/nginx.conf`, service worker asli aktif, `/api` diteruskan ke backend :8092 dengan cache `file` (lockout login butuh cache yang bertahan antar-request). Cakupan: rekam offline → terkirim tepat sekali, penolakan server tampil sebagai kartu konflik, Cache Storage dan IndexedDB kosong setelah keluar (ST-48), CSP `/app/` = ADR-0006 D1 tanpa pelanggaran, 10 login web gagal tidak menghentikan unggah event dan foto dengan token lapangan yang sudah terbit (ST-85). Tidak dijalankan bersamaan dengan `npm run e2e` (port backend sama).

- Suite menyalakan backend dan frontend **sendiri** (SQLite sementara `backend/storage/e2e.sqlite`, API :8092, web :5792), jadi server dev di 8000/5173 tidak tersentuh. Butuh `backend/.env` dengan `APP_KEY`.
- Akun uji dibuat oleh suite (`distadmin`, `supervisor`, `manager`, `manager2`, `adminsup`; sandi `password`); UI dijalankan dalam bahasa Inggris, zona waktu `Asia/Jakarta`.
- Jangan jalankan bersamaan dengan PHPUnit di checkout yang sama: beberapa tes memakai `artisan down`, sehingga server E2E menjawab 503.
- Cakupan: `e2e/requests` (input Admin Distribusi → validasi Supervisor, alasan urgent, kembalikan untuk revisi, SOD-01) dan `e2e/plans` (split/konsolidasi, constraint dan blok kesiapan, pindah tabung, ajukan → setujui, kembalikan, perubahan rencana, konflik 409).

## Akun awal (APR-0018)

Seeder hanya membuat **Super Admin utama** (semua izin web, terkunci): username `superadmin`, password `password` di development. Di production password diambil dari `DMS_SUPERADMIN_PASSWORD` dan wajib diganti saat login pertama. Pengguna lain dibuat dari menu *Pengguna & peran*: pilih peran (Super Admin, Manager, Supervisor, Admin, Driver, Helper), lalu atur izinnya (default peran bisa diubah). Akun demo per peran hanya ada di test otomatis.

## Status Sprint 1

Backend: auth (Sanctum), RBAC roles, request lifecycle API (create → dept approval → Distribution validation & operational priority → validated; reject/revision/emergency/cancel), cargo class + location time windows, audit log — 35 feature tests green.
Frontend: login, request form (create + revise), my requests, queue, request detail + approval/validation actions.
Alur status & keputusan: lihat `docs/approvals/APR-0004.md`
