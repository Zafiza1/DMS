# T-071 security review (ERP connection security)

Reviewer: security-engineer (independent). Range: `origin/main..HEAD` (5834512). Scope: SSRF guard, URL policy, pinning,
payload limits, secret handling, endpoints, RBAC and audit.

**Verdict: APPROVE WITH CHANGES.** The URL policy, IP-range guard, secret handling and endpoints are sound. One High
finding (F1) must be fixed before `GuardedErpHttp` is used by a real adapter (D10): as written it cannot connect at all,
and its tests cannot detect that. It fails closed, so there is no bypass today.

Tests run (backend): `phpunit --filter=Erp` = 265 tests, 162 passed, 103 skipped (PG-only), 0 failures.

## Findings

### F1 (High) `'stream' => true` routes to Guzzle's StreamHandler, which rejects the `curl` options: pinning and the call both break
`GuardedErpHttp.php:77-89`. Guzzle `Proxy::wrapStreaming` sends every request with `stream` set to `StreamHandler`
(vendor/guzzlehttp/guzzle/src/Handler/Proxy.php:63). That handler cannot take `CURLOPT_RESOLVE`, `CURLOPT_PROTOCOLS`
or `CURLOPT_FOLLOWLOCATION`. I reproduced it with a local server and `['stream'=>true,'curl'=>[CURLOPT_RESOLVE=>[...]]]`:
`Passing the "curl" request option to the stream handler is not supported`. The same request with `stream=false` connected
through the pinned address. So the pinned IP is never used on the real path; every call ends as `UNREACHABLE`.
This is not an SSRF bypass (it fails closed). Even without the `curl` option, `StreamHandler` would resolve the host
itself, which is the DNS-rebinding window the guard exists to close.
Why the tests miss it: `ErpSsrfTest.php:180-190` and `ErpPayloadLimitsTest.php:136-139` use `Http::fake`, which captures the
options array and never runs a handler. `BoundedPayload` is tested only on a hand-built stream.
Required fix:
1. Drop `stream` and use the cURL handler. Enforce the byte cap while receiving (`CURLOPT_WRITEFUNCTION` that aborts past
   the cap, or `sink` to a size-limited stream plus a `Content-Length` pre-check in `on_headers`). Without that, dropping
   `stream` buffers the full body before `BoundedPayload` runs.
2. Add a test that runs the real handler (a local `php -S` or socket server on 127.0.0.1 with the loopback range
   allowed through a fake `HostResolver` in the test only) and proves the connection goes to the pinned address when the host name
   does not resolve, and that a 302 is not followed.
Until then `GuardedErpHttp` must be treated as unproven and not used by any adapter.

### F2 (Low) `/test` leaves no audit row
`ConnectionController.php:40-52`. It triggers an outbound request from the server on a Super Admin's request but is not
audited, unlike PUT. It is throttled (6/min) and returns codes only. Fix: record `erp.connection.tested` with actor and ok/error code.

### F3 (Low) IPv6 ranges that carry or tunnel IPv4 are not all covered
`ErpIpGuard.php:19,56-73`. Mapped, compatible, 64:ff9b::/96 and 6to4 are judged by the embedded address. Not covered:
Teredo `2001::/32`, local-use NAT64 `64:ff9b:1::/48`, `2001:10::/28`, `2001:20::/28`, `fd00:ec2::/32` (inside fc00::/7, covered).
Fix: add `2001::/32` and `64:ff9b:1::/48` to `V6_BLOCKED`. Residual risk is low because the host must also be allow-listed.

### F4 (Low) Numeric-looking hosts are accepted by the parser
`ErpUrlPolicy.php:65`. `2130706433`, `0177.0.0.1` and `0x7f.1` match the host charset. They are rejected only because the
allow-list is exact and `dns_get_record` returns nothing for them. If an operator allow-lists such a string, curl would parse it
as an IPv4 literal itself and skip the pinned lookup. Fix: in `parse()` reject a host with no letter in it unless it is a canonical
dotted-quad (`FILTER_VALIDATE_IP`) or bracketed IPv6.

### F5 (Info) Gzip inflate overshoot
`BoundedPayload.php:74-83`. A 4 KiB slice can inflate to about 4 MiB before the cap check, so peak memory is cap + ~4 MiB.
Bounded and acceptable. Wire bytes (6 MB) are capped before inflate; JSON depth is capped (16, +1 for the leaf).

### F6 (Info) RFC1918 allowed but ULA blocked
IPv4 10/8, 172.16/12 and 192.168/16 are allowed on purpose (ERP on the company LAN); IPv6 fc00::/7 is blocked. An ERP on
an IPv6 ULA address cannot be configured. Document it in the runbook.

## Checked and found sound
- Parser (`ErpUrlPolicy::parse`): `userinfo@host`, backslash, whitespace/control, non-ASCII/IDN, query, fragment, `%` in
  path, `..` and `.` segments all rejected; trailing dots normalised; port 1-65535; host and port exact allow-list
  match (empty list denies all); http only in `local`. `identityOf` uses the same parser, so settings, request time and the
  model hook agree.
- IP guard: `::ffff:127.0.0.1`, `::1`, `::`, fc00::/7, fe80::/10, 0.0.0.0/8, 100.64/10, 169.254/16 (incl. .169.254),
  127/8, multicast and reserved ranges are refused. All returned addresses are checked, so a mixed DNS answer is refused. A
  non-address fails closed.
- Resolve once and pin: `ErpTargetGuard::pin` resolves once, `PinnedTarget::curlResolve` builds the RESOLVE entry (IPv6
  bracketed). The design is right; F1 is the wiring.
- Redirects: `allow_redirects=false`, `withoutRedirecting`, `FOLLOWLOCATION=false`; every 3xx maps to `UNREACHABLE`.
  TLS: `verify=true`, no option to disable. Env proxy disabled (`proxy ''`). Error mapping carries no URL, IP or body text.
- Secret: `encrypted` cast, `$hidden`, never returned (resource exposes `has_secret` only), audit snapshot is an explicit
  whitelist plus `secret_changed` flag, `forceFill` only. Host, port or scheme change without a new secret returns 422
  `SECRET_REQUIRED_FOR_NEW_HOST`; the model hook also nulls the secret on any path (T-043 F3 closed). `lockForUpdate`
  inside the transaction; audit written in the same transaction.
- Endpoints: policy `manage` = active user with `erp:connection` (Super Admin only), authorised on GET, test and in
  `ConnectionRequest::authorize`; throttles on PUT and test; RBAC rows for all three routes; error codes in catalogue,
  lang/id and API-SPEC; `grants.sql` already covers `erp_connections` with a column grant list excluding nothing new.
- Mock in production: `ErpMockGuard` fails closed when `ERP_DRIVER` is unset; enforced in the resolver and `/test`.

## Fitness of GuardedErpHttp for D10
Not yet. After F1 (cURL handler, streamed size cap, a real-handler pin test) it is a sound single entry point; the adapter
must call only `getJson`, never build its own client, and F2/F4 should land with it.
