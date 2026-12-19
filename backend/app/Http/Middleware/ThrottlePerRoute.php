<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * T-086 review T086-03: Laravel keys `throttle:N,M` by user (or domain + IP) only, so every route without a prefix
 * shared ONE counter per user: 30 allocation moves in the plan builder made Submit/Approve answer 429, and a field
 * upload burst could block the event batch. Here a throttle without a prefix counts per route (methods + URI).
 *
 * An explicit prefix (`throttle:30,1,admin-write`) keeps its meaning: one budget shared by every route that names it.
 * Named limiters (`throttle:field-login`) are passed through unchanged.
 */
class ThrottlePerRoute extends ThrottleRequests
{
    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = ''): Response
    {
        if (func_num_args() === 3 && is_string($maxAttempts) && ! is_numeric($maxAttempts)) {
            return parent::handle($request, $next, $maxAttempts); // named limiter: the parent detects it by arg count
        }
        if ($prefix === '' && ($route = $request->route()) !== null) {
            $prefix = 'route:'.implode('|', $route->methods()).' '.$route->uri().'|';
        }

        return parent::handle($request, $next, $maxAttempts, $decayMinutes, $prefix);
    }
}
