<?php

namespace App\Domain\Field\Auth\Http\Middleware;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Support\Errors\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Device binding and session eligibility for field tokens (ADR-0006 D4, SR-42).
 *
 * The token carries the `device_id` given at field login; every request must send the same value in `X-Device-Id`.
 * A mismatch is 401 `SESSION_EXPIRED`, audited `auth.device_mismatch` (at most one row per token per 5 minutes, T-073
 * review F4) and does NOT revoke the token (a copied token must not log the real driver out). Also refused, with the
 * token deleted (401 `SESSION_EXPIRED`): a revoked device (F1 defence in depth) and a user who is no longer a Driver or
 * Helper with an active crew record (F2). Anything that is not a personal access token fails closed (F3).
 *
 * Parameter `ifField`: used on `/auth/me`, which web tokens also reach; only tokens with the `field` ability are bound.
 */
class EnforceDeviceBinding
{
    private const TOUCH_AFTER_SECONDS = 60;

    private const MISMATCH_AUDIT_SECONDS = 300;

    public function handle(Request $request, Closure $next, string ...$options): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $onlyField = in_array('ifField', $options, true);

        if ($onlyField && $token instanceof PersonalAccessToken && in_array('field-assist', (array) $token->abilities, true)) {
            throw ApiProblem::of('FORBIDDEN'); // T-076 (SP 4.6 c5): the assist token reaches only the two assist routes, not /auth/me
        }
        if ($onlyField && (! $token instanceof PersonalAccessToken || ! in_array(TokenIssuer::FIELD, (array) $token->abilities, true))) { // explicit: a wildcard token is not a field token
            return $next($request);
        }
        if (! $token instanceof PersonalAccessToken) {
            throw ApiProblem::of('SESSION_EXPIRED', headers: ['Cache-Control' => 'no-store']);
        }

        $bound = $token->device_id === null ? '' : strtolower((string) $token->device_id);
        $sent = strtolower(trim((string) $request->header('X-Device-Id')));
        if ($bound === '' || $sent === '' || ! hash_equals($bound, $sent)) {
            if (Cache::add('field-device-mismatch:'.$token->id, 1, self::MISMATCH_AUDIT_SECONDS)) {
                AuditLogger::record('auth.device_mismatch', $user, null, [
                    'tokenId' => $token->id,
                    'boundDeviceId' => $bound === '' ? null : $bound,
                    'sentDeviceId' => preg_match('/^[0-9a-f-]{36}$/', $sent) === 1 ? $sent : ($sent === '' ? null : 'invalid'),
                ]);
            }

            throw ApiProblem::of('SESSION_EXPIRED', headers: ['Cache-Control' => 'no-store']);
        }

        $revoked = FieldDevice::query()->where('device_id', $bound)->whereNotNull('revoked_at')->exists();
        $eligible = $user->roles()->whereIn('code', Role::FIELD)->exists()
            && CrewMember::query()->where('user_id', $user->id)->where('is_active', true)->exists();
        if ($revoked || ! $eligible) {
            $token->delete();

            throw ApiProblem::of('SESSION_EXPIRED', headers: ['Cache-Control' => 'no-store']);
        }

        FieldDevice::query()
            ->where('user_id', $user->id)->where('device_id', $bound)
            ->where('last_seen_at', '<', now()->subSeconds(self::TOUCH_AFTER_SECONDS))
            ->update(['last_seen_at' => now()]);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
