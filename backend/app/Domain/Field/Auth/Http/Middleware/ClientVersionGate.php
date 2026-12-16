<?php

namespace App\Domain\Field\Auth\Http\Middleware;

use App\Support\Errors\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PC-09 (APR-0009): 426 `CLIENT_TOO_OLD` when `config('field.min_client_version')` is raised above the version the
 * app reports in `X-Client-Version`. A missing or unreadable header counts as too old once the gate is on. The app
 * answers with an update prompt only; its queue is untouched.
 */
class ClientVersionGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $min = (string) config('field.min_client_version');
        if ($min !== '') {
            $sent = trim((string) $request->header('X-Client-Version'));
            if (preg_match('/^\d+(\.\d+){0,2}$/', $sent) !== 1 || version_compare($sent, $min, '<')) {
                throw ApiProblem::of('CLIENT_TOO_OLD', details: [['field' => 'X-Client-Version', 'issue' => 'CLIENT_TOO_OLD', 'message' => 'minimum '.$min]], headers: ['Cache-Control' => 'no-store']);
            }
        }

        return $next($request);
    }
}
