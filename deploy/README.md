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

## Cache store

`CACHE_STORE=database` holds the lockout counters. `php artisan cache:clear` unlocks every account; do not run it
during an incident. `LoginThrottle` must never be called inside `DB::transaction` (PostgreSQL 25P02).
