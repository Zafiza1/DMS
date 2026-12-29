<?php

use App\Domain\Identity\Auth\EnforcePasswordChange;
use App\Domain\Identity\Auth\RequireTokenAbility;
use App\Domain\Security\Alerts\IntegrityViolations;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottlePerRoute;
use App\Support\Errors\CorrelationId;
use App\Support\Errors\ErrorRenderer;
use App\Support\Errors\RejectMalformedJson;
use App\Support\Errors\SecurityDeniedLog;
use App\Support\Http\TrustedProxies;
use App\Support\Language\SetLanguage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // `abilities:web` on office routes: exact ability, wildcard tokens refused (T-053, T-051 review).
        // T-086 review T086-03: `throttle:N,M` without a prefix counts per route, not one counter per user for all routes.
        // One alias() call: a second call replaces the custom aliases instead of adding to them.
        $middleware->alias([
            'abilities' => RequireTokenAbility::class,
            'password.changed' => EnforcePasswordChange::class,
            'throttle' => ThrottlePerRoute::class,
        ]);
        // G-06: the ability check runs before route-model binding, so a field/assist/wildcard token gets 403 on every
        // bound office route whether or not the id exists (no 404-vs-403 probing). It reads only the token.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: RequireTokenAbility::class);
        // T-058: X-Correlation-Id on every response (also 404s) and 400 BAD_REQUEST for undecodable JSON.
        // T-052 review F1: the client IP keys the login lockout, so forwarded headers are honoured ONLY from the proxies
        // named in TRUSTED_PROXIES (comma-separated IPs/CIDRs). Default: none. '*' trusts every peer and lets a client
        // pick its own lockout key by spoofing X-Forwarded-For; it is refused here.
        $middleware->trustProxies(at: TrustedProxies::fromEnv(env('TRUSTED_PROXIES')));
        $middleware->append(SetLanguage::class);
        $middleware->append(CorrelationId::class);
        // T-086 SR-75: nosniff, frame DENY, no-referrer, no-store on the API, HSTS over https in production.
        $middleware->append(SecurityHeaders::class);
        $middleware->api(append: [RejectMalformedJson::class]);
        // An API guest gets the 401 envelope, never a redirect: there is no `login` route (the SPA owns /login), and
        // building that redirect threw "Route [login] not defined" (500) for requests without `Accept: application/json`.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // T-058: the one handler; every API error leaves as the API-SPEC 4 envelope with a catalogue code.
        $exceptions->render(function (Throwable $e, Request $request) {
            $response = ErrorRenderer::render($e, $request);
            // T-086 SEC-10 (SECURITY-PLAN §8.1): refusals are security events in the security log, not business audit.
            if ($response !== null && $response->getStatusCode() === 403) {
                SecurityDeniedLog::record($request, (string) ($response->getData(true)['error']['code'] ?? 'FORBIDDEN'));
            }

            return $response;
        });
        // T-084 AL-13: a write the migration 021 guards refused is counted for the alert engine (default reporting continues).
        $exceptions->report(function (QueryException $e): void {
            IntegrityViolations::record($e);
        });
    })->create();
