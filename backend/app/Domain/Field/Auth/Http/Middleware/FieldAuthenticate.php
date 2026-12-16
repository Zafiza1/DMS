<?php

namespace App\Domain\Field\Auth\Http\Middleware;

use App\Support\Errors\ApiProblem;
use Illuminate\Auth\Middleware\Authenticate;

/**
 * `auth:sanctum` for `/field/*`: an expired, revoked or unknown token answers 401 `SESSION_EXPIRED` (API-SPEC 5.10)
 * instead of the generic `UNAUTHENTICATED`, so the app knows to enter `needs-auth` and keep its queue (ADR-0006 D9).
 */
class FieldAuthenticate extends Authenticate
{
    protected function unauthenticated($request, array $guards)
    {
        throw ApiProblem::of('SESSION_EXPIRED', headers: ['Cache-Control' => 'no-store']);
    }
}
