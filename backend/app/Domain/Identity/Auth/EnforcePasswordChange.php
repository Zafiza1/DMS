<?php

namespace App\Domain\Identity\Auth;

use App\Support\Errors\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While `users.must_change_password` is set (someone else chose the password: APR-0012, SEC-T053-04) every API route
 * answers 403 `PASSWORD_CHANGE_REQUIRED`, except `change-password`, `logout` and `me`, which are registered without
 * this middleware. Read from the database on each request (the user is loaded fresh per request), never from the token.
 */
class EnforcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            throw ApiProblem::of('PASSWORD_CHANGE_REQUIRED');
        }

        return $next($request);
    }
}
