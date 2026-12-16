# T-075 security review: field uploads and evidence serving (SR-47)

| Item | Value |
|---|---|
| Reviewer | security-engineer (independent; did not build T-075) |
| Date | 2026-12-16 |
| Branch | `feat/T-075-field-uploads` (stacked on T-073 field auth `4addc49`) |
| Commit reviewed | `6dfb146` |
| Spec | SPRINT-BACKLOG-S3 T-075 row and Trace block; SECURITY-PLAN T-49, SR-47, §5.1 `trip:evidence-view`; API-SPEC 5.10 `POST /field/uploads` and the evidence route |

## Verdict

**APPROVE WITH CHANGES.** The upload pipeline is built the right way: type from the bytes, header size check before any decode, re-encode, private storage under random names, stop-row lock inside the transaction, per-user idempotency, and a policy check before any lookup on the serve route. One defect must be fixed before release: the polyglot marker scan rejects a measurable share of ordinary photos (F1). F2 to F4 are hardening follow-ups.

## Findings

| # | Severity | Finding | Evidence | Required fix |
|---|---|---|---|---|
| F1 | High (availability of evidence) | The polyglot check looks for `<?php`, `<?=`, `<script`, `<html`, `<!doctype html` and `<svg` anywhere in the raw bytes, including the compressed image data, which is close to random. The 3-byte marker `<?=` therefore appears by chance in real photos. **Measured:** 30 photo-like 2400x1800 JPEGs (GD, quality 88, average 1.5 MB) gave 3 false rejections (10 %), all on `<?=`; 5 MB photos will fail more often. The rejection depends only on the bytes, so the field app's retries fail forever and the delivery evidence is lost. | `backend/app/Domain/Field/Uploads/Services/FieldUploadService.php:47`, `:166-171` | Do not scan the entropy-coded data. Refuse polyglots structurally instead: bytes after the format end (JPEG `FFD9`, PNG `IEND` chunk, WebP RIFF length) and markup in metadata only (JPEG COM/APPn, PNG `tEXt`/`iTXt`/`zTXt`, non-image RIFF chunks). The re-encode already guarantees the stored file holds no payload. Add a regression test with a fixed valid JPEG whose image data contains `<?=` (expect 201), next to the existing `polyglot_refused` cases. |
| F2 | Low | The `local` disk has `'serve' => true` (Laravel's signed private-file route). Nothing generates temporary URLs today, but one `temporaryUrl()` call would open a second serving path for evidence that skips `trip:evidence-view`, `nosniff` and the fixed content type. | `backend/config/filesystems.php:33-36` | Set `'serve' => false`, or move evidence to a dedicated disk without `serve`. |
| F3 | Low | Uploads are accepted for an assigned trip in **any** status, including closed and cancelled trips. A driver can add photos or a signature after the trip is closed; the evidence record of a closed trip should be frozen. | `FieldUploadService.php:142-147` (`assignedTrip` checks assignment only) | Accept uploads only for trips that are not closed or cancelled (optionally a short grace period after finish, owned by the field-sync rules). Confirm with the API owner and add a test. |
| F4 | Low | The serve response has `nosniff`, the stored content type and `Cache-Control: private, no-store`, but no `Content-Security-Policy`. If an evidence URL is opened directly in a browser, a CSP is a cheap second line behind the re-encode. | `TripEvidenceController.php` (response headers) | Add `Content-Security-Policy: default-src 'none'; img-src 'self'; sandbox`. |
| F5 | Info | Idempotency is keyed per user only. Replaying a `client_upload_id` with a different `trip_id`/`stop_id` returns the earlier upload with 200, which hides a client bug (no data leaks: the earlier upload is the caller's own, and the trip check runs first). | `FieldUploadService.php:67`, `:149-152` | Optional: 409 `CONFLICT` when the replay names another trip or stop. |
| F6 | Info | The decode budget assumes 6 bytes per pixel. At the 25 MP cap that is about 150 MB of PHP memory per request; with a smaller production `memory_limit` large photos fall back to `IMAGE_TOO_LARGE` (no crash). | `FieldUploadService.php:218-226` | Document the expected `memory_limit` (at least 256M for the upload route) in `deploy/README.md`. |
| F7 | Info | Uploads that are never attached to a field event (`attached_event_id` NULL) stay on disk with no retention or clean-up job. | data model | Track with the T-076 event sync / retention work. |

## Verified (no finding)

- **Type by content:** `finfo` on the bytes and `getimagesizefromstring` must agree; client name and declared type are ignored; only JPEG/PNG/WebP, signatures PNG only. SVG, HTML and PHP files fail `finfo`. An image with an appended ZIP or script is re-encoded, so the stored file holds pixel data only.
- **Decompression bombs:** width x height is read from the header and checked against 25 MP and the memory budget **before** `imagecreatefromstring`; signatures are capped at 600 x 300.
- **EXIF/GPS:** the GD re-encode writes a fresh file; metadata and trailing data are dropped (`exif_stripped` test).
- **Size:** 5 MB photo / 200 KB signature checked on the uploaded size and on PHP's own upload errors (413 `UPLOAD_TOO_LARGE`).
- **Per-stop limits race:** `TripStop ... lockForUpdate()` runs **inside** the transaction, before the count and the insert; the idempotency check is repeated under the lock.
- **Idempotency:** unique index `(user_id, client_upload_id)` (migration 018b), so another user's id cannot collide or be read; a unique violation from a concurrent duplicate returns the stored row; the file written by the losing request is deleted.
- **Authorization:** the upload route sits in the `/field` group (`abilities:field`, device binding, password-change and client-version gates, throttle 120/min). An unassigned trip, a missing trip and another trip's stop all answer 404 before the idempotency lookup, so nothing leaks. The serve route needs a `web` token and `trip:evidence-view` (Super Admin, Manager, Supervisor; Admin Distribusi 403), checked before the row is looked up; an upload of another trip is 404.
- **Storage:** private disk root `storage/app/private`, path `field/{trip uuid}/{random uuid}.{ext}`, no client-supplied name used (`traversal_name_safe`); the API never returns the path.
- **Serving:** content type from the stored value (never sniffed), `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, file name built from the upload id.
- **Audit:** `field.upload_received` in the same transaction as the row, with ids, kind and size only (no file content, no path).
- **Grants:** `field_uploads=SIU` for `dms_app` (no DELETE); `dms_readonly` column list excludes `storage_path`.

## Tests run

`php -d memory_limit=2G vendor/bin/phpunit --filter='FieldUpload|EvidenceServe|Rbac|Matrix|ErrorCatalogue|DbGrants|FieldTables'` (SQLite): 379 tests, 353 passed, 26 skipped (PostgreSQL-only), 9 incomplete, 0 failed. F1 measured with a throw-away script outside the repository (30 GD JPEGs, 2400 x 1800, quality 88). PostgreSQL not run by the reviewer.
