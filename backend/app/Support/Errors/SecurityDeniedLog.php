<?php

namespace App\Support\Errors;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * T-086, SEC-10 (SECURITY-PLAN §8.1 "Refused actions"): every 403 refusal is written to the `security` log channel as
 * `security.denied` with code, actor, method and route pattern. It is a security event, not business audit (no row in
 * `audit_logs`). Rate limited per actor + route + code so a client hammering one endpoint cannot flood the log.
 *
 * Logged: actor id (or null), token ability set name, method, route URI pattern (no ids, no query), code, IP,
 * correlation id. Never the body, headers or token.
 */
final class SecurityDeniedLog
{
    public const EVENT = 'security.denied';

    /** Max lines per actor + route + code per minute. */
    public const PER_MINUTE = 5;

    /** Codes that are a normal step of a flow, not a refusal worth a security line. */
    private const IGNORED = ['PASSWORD_CHANGE_REQUIRED'];

    public static function record(Request $request, string $code): void
    {
        if (in_array($code, self::IGNORED, true)) {
            return;
        }
        $actor = $request->user()?->getAuthIdentifier();
        $route = $request->route()?->uri() ?? $request->path();
        $key = 'security-denied:'.sha1(($actor ?? $request->ip()).'|'.$request->method().'|'.$route.'|'.$code);
        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            return;
        }
        RateLimiter::hit($key, 60);

        Log::channel('security')->warning(self::EVENT, [
            'event' => self::EVENT,
            'code' => $code,
            'actor_id' => $actor,
            'method' => $request->method(),
            'route' => $route,
            'ip' => $request->ip(),
            'correlation_id' => $request->attributes->get('correlation_id') ?? $request->headers->get('X-Correlation-Id'),
        ]);
    }
}
