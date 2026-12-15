<?php

use App\Domain\Identity\Auth\EnforcePasswordChange;
use App\Domain\Identity\Auth\RequireTokenAbility;
use App\Support\Errors\CorrelationId;
use App\Support\Errors\ErrorRenderer;
use App\Support\Errors\RejectMalformedJson;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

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
        $middleware->alias(['abilities' => RequireTokenAbility::class, 'password.changed' => EnforcePasswordChange::class]);
        // T-058: X-Correlation-Id on every response (also 404s) and 400 BAD_REQUEST for undecodable JSON.
        $middleware->append(CorrelationId::class);
        $middleware->api(append: [RejectMalformedJson::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // T-058: the one handler; every API error leaves as the API-SPEC 4 envelope with a catalogue code.
        $exceptions->render(fn (Throwable $e, Request $request) => ErrorRenderer::render($e, $request));
    })->create();
