# Deployment notes

## Trusted proxies (T-052 review F1)

The login lockout is keyed on username plus client IP, so the IP must be real.

- Set `TRUSTED_PROXIES` in the backend environment to the address(es) or CIDR(s) of the reverse proxy / load balancer
  that sits directly in front of PHP, comma-separated, for example `TRUSTED_PROXIES=10.0.0.5,172.16.0.0/12`.
- Empty or unset (default): no proxy is trusted; `X-Forwarded-For` is ignored and the TCP peer is the client IP.
  Behind a proxy this makes every user share the proxy IP, so set the variable in every environment that has one.
- `*`, `0.0.0.0/0` and `::/0` are dropped on purpose: trusting every peer lets a client rotate `X-Forwarded-For` to get
  a fresh lockout key per attempt. The proxy must overwrite (not append to) the header it receives from clients.
- Check after deploy: a login failure audit row (`auth.login_failed`) must show the real client IP, not the proxy.

## Production environment (S3 security review F3, SECURITY-PLAN SR-09, SR-75)

Set these in the production environment file (or the secret store) of the PHP host. `backend/.env.example` is for development only and its
production-relevant lines are marked.

| Variable | Production value | Why |
|---|---|---|
| `APP_ENV` | `production` | turns on the demo-seed guard and the boot refusal below |
| `APP_DEBUG` | `false` | with `true`, a 500 carries the exception class, message and file; for a `QueryException` the message holds the SQL with its bound values (names, phones, e-mail, password hashes). The application **refuses to boot** with `APP_ENV=production` and `APP_DEBUG=true` (`AppServiceProvider`, test `ProductionConfigGuardTest`) |
| `APP_URL` | `https://<host>` | HTTPS only (TLS 1.2+, HSTS at the proxy) |
| `APP_KEY` | set, stored apart from the backups | encrypted columns (see `deploy/db/README.md`, key rotation) |
| `LOG_LEVEL` | `warning` (or higher) | `debug` writes exception messages with SQL bindings to `storage/logs` |
| `LOG_STACK` / `LOG_CHANNEL` | `daily` with `LOG_DAILY_DAYS=14` (or the host's log shipper) | bounded retention; `storage/logs` readable by the PHP user only (`chmod 750 storage/logs`, files `640`) |
| `TRUSTED_PROXIES` | the proxy address(es) or CIDR(s), never `*` | see the section above |
| `SESSION_SECURE_COOKIE` | `true` | the API authenticates with bearer tokens, not cookies; the flags protect any cookie the framework sets |
| `SESSION_HTTP_ONLY` | `true` (default) | |
| `SESSION_SAME_SITE` | `lax` (default) or `strict` | |
| `SESSION_ENCRYPT` | `true` | |
| `DB_CONNECTION` / `DB_USERNAME` | `pgsql` / **`dms_app`** | the running application never uses `dms_owner` (`deploy/db/README.md`); owner credentials only for migrate, `grants.sql`, rollback and retention commands |
| `DB_PASSWORD` | from the secret store | never committed |

Check after every deploy (all must hold, otherwise roll back the environment change):

```bash
cd backend
php artisan about --only=environment            # Environment: production, Debug Mode: OFF
php artisan config:show app.debug               # false
curl -s -H 'Accept: application/json' https://<host>/api/v1/plans/not-a-uuid   # a plain 404 envelope: no "exception", "file" or "trace" keys
```

With `APP_DEBUG=true` in production these artisan commands, and every web request, fail at boot with
`APP_DEBUG must be false when APP_ENV=production`, so a wrong environment file cannot go unnoticed.

## Cache store

`CACHE_STORE=database` holds the lockout counters. `php artisan cache:clear` unlocks every account; do not run it
during an incident. `LoginThrottle` must never be called inside `DB::transaction` (PostgreSQL 25P02).
