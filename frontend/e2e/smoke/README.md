# Production smoke test

A read-only check of a deployed DMS, for go-live and after every deploy. It signs in **once** through the real
login form, visits every page in that account's menu, checks the field app shell, then signs out.

It creates and changes nothing. It does not test business flows (request → plan → approve → trip); do those by hand
with agreed test data.

## What it checks

| Step | Pass condition |
|---|---|
| Server | `/up` 200; `/` sends CSP, `X-Frame-Options: DENY`, `nosniff`, HSTS (https); `/api/v1/auth/me` without a token is 401 |
| Sign in | the login form signs in; a token is stored |
| Account | no pending password change; at least one role |
| Menu pages | every link in the "Main" menu opens without a JavaScript error, console error, or API 401/403/5xx, and stays signed in |
| Field app | `/app/` 200 with CSP, manifest 200, service worker installs, sign-in form renders, no JavaScript error |
| Sign out | the Sign out button returns to `/login`, clears the token, and the old token gets 401 |

The menu depends on the account's role, so run it once per role you care about (e.g. `superadmin`, then `manager`).

## Run (Windows PowerShell, from `frontend/`)

```powershell
$env:DMS_SMOKE_USER = 'superadmin'
$s = Read-Host 'Password' -AsSecureString
$env:DMS_SMOKE_PASSWORD = [Net.NetworkCredential]::new('', $s).Password
npm run smoke
Remove-Item Env:DMS_SMOKE_PASSWORD
```

- Default target: the production Cloud Run URL. Another deployment: `$env:DMS_SMOKE_URL = 'https://…'`.
- The account must already have changed its temporary password (do the first sign-in in a browser).
- **A wrong password is not retried.** Failed sign-ins count toward the account lockout, so if sign-in fails, check
  the password in a browser before running again.
- Failure screenshots land in `test-results/` and the report in `playwright-report-smoke/` (both git-ignored). They
  can show real data: delete them when done. No trace is recorded (it would hold the password and token).

## Checking the script itself

`$env:DMS_SMOKE_LOCAL = '1'` runs it against the local E2E stack (throwaway SQLite with the seeded E2E users,
production build served like nginx): `DMS_SMOKE_USER=distadmin`, `DMS_SMOKE_PASSWORD=password`.
