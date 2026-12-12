<?php

namespace App\Support\Errors;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Correlation id of a request (API-SPEC 4): the `X-Correlation-Id` header when it is a short safe token, else a
 * new UUID. It is echoed on every response, shared with the log context and carried in the error envelope.
 */
class CorrelationId
{
    public const HEADER = 'X-Correlation-Id';

    public const ATTRIBUTE = 'correlation_id';

    public function handle(Request $request, Closure $next): Response
    {
        $id = self::for($request);
        Log::shareContext(['correlation_id' => $id]);
        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }

    public static function for(Request $request): string
    {
        $id = $request->attributes->get(self::ATTRIBUTE);
        if (! is_string($id)) {
            $sent = $request->headers->get(self::HEADER);
            $id = is_string($sent) && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $sent) === 1 ? $sent : (string) Str::uuid();
            $request->attributes->set(self::ATTRIBUTE, $id);
        }

        return $id;
    }
}
