<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * T-086 (SR-75, SECURITY-PLAN §7): baseline response headers on every response.
 *
 * - `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer` everywhere.
 * - API responses carry personal and operational data: `Cache-Control: no-store` so no browser or proxy keeps them
 *   (the field PWA service worker already never caches authenticated responses, ADR-0006).
 * - HSTS only over HTTPS in production (a dev server on http must not pin the browser to https).
 *
 * A header a controller set on purpose (for example a download's own Cache-Control) is not overwritten, except
 * Cache-Control on the API, which is always `no-store`.
 */
class SecurityHeaders
{
    public const HSTS = 'max-age=31536000; includeSubDomains';

    public const API_CSP = "default-src 'none'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        foreach ([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
        ] as $name => $value) {
            if (! $headers->has($name)) {
                $headers->set($name, $value);
            }
        }

        if ($request->is('api/*')) {
            $headers->set('Cache-Control', 'no-store, private');
            // JSON and files are never documents to render: nothing may load or frame them (T-075 review F4).
            if (! $headers->has('Content-Security-Policy')) {
                $headers->set('Content-Security-Policy', self::API_CSP);
            }
        }

        if ($request->isSecure() && app()->isProduction() && ! $headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', self::HSTS);
        }

        return $response;
    }
}
