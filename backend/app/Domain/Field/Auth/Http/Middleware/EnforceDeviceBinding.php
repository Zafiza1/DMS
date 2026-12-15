<?php

namespace App\Domain\Field\Auth\Http\Middleware;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldDevice;
use App\Support\Errors\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Device binding (ADR-0006 D4, SR-42): the token carries the `device_id` given at field login, and every `/field/*`
 * request must send the same value in `X-Device-Id`. A mismatch is 401 `SESSION_EXPIRED` and is audited
 * `auth.device_mismatch` (a possible stolen token). The token is NOT revoked here: anyone holding only a copied token
 * could otherwise log the real driver out. Responses carry `Cache-Control: no-store`.
 *
 * A request authenticated without a personal access token (first-party session, `actingAs` in tests) has no device.
 */
class EnforceDeviceBinding
{
    private const TOUCH_AFTER_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $bound = $token->device_id === null ? '' : strtolower((string) $token->device_id);
            $sent = strtolower(trim((string) $request->header('X-Device-Id')));

            if ($bound === '' || $sent === '' || ! hash_equals($bound, $sent)) {
                AuditLogger::record('auth.device_mismatch', $user, null, [
                    'tokenId' => $token->id,
                    'boundDeviceId' => $bound === '' ? null : $bound,
                    'sentDeviceId' => preg_match('/^[0-9a-f-]{36}$/', $sent) === 1 ? $sent : ($sent === '' ? null : 'invalid'),
                ]);

                throw ApiProblem::of('SESSION_EXPIRED', headers: ['Cache-Control' => 'no-store']);
            }

            FieldDevice::query()
                ->where('user_id', $user->id)->where('device_id', $bound)
                ->where('last_seen_at', '<', now()->subSeconds(self::TOUCH_AFTER_SECONDS))
                ->update(['last_seen_at' => now()]);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
