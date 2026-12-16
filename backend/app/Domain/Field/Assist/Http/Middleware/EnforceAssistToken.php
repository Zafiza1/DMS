<?php

namespace App\Domain\Field\Assist\Http\Middleware;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Assist\Services\FieldAssistService;
use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldDevice;
use App\Support\Errors\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * The assist token reaches only the two assist routes (SP 4.6 c5): it must carry exactly `field-assist`, name an open
 * session, match the device header, and its Supervisor must still be allowed to assist. Every miss is 401 SESSION_EXPIRED
 * (no oracle for a wrong device or an ended session). The session is handed to the controller as a request attribute.
 */
class EnforceAssistToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if (! $token instanceof PersonalAccessToken || (array) $token->abilities !== [FieldAssistService::ABILITY]) {
            throw ApiProblem::of('FORBIDDEN');
        }
        $sessionId = str_starts_with((string) $token->name, FieldAssistService::TOKEN_PREFIX) ? substr((string) $token->name, strlen(FieldAssistService::TOKEN_PREFIX)) : '';
        $session = preg_match('/^[0-9a-f-]{36}$/', $sessionId) === 1 ? FieldAssistSession::query()->whereKey($sessionId)->first() : null;
        $bound = $token->device_id === null ? '' : strtolower((string) $token->device_id);
        $sent = strtolower(trim((string) $request->header('X-Device-Id')));
        $expired = fn () => ApiProblem::of('SESSION_EXPIRED', headers: ['Cache-Control' => 'no-store']);

        if ($bound === '' || $sent === '' || ! hash_equals($bound, $sent)) {
            AuditLogger::record('auth.device_mismatch', $user, null, ['tokenId' => $token->id, 'boundDeviceId' => $bound === '' ? null : $bound, 'scope' => 'assist'], $user->id);
            throw $expired();
        }
        if ($session === null || $session->supervisor_user_id !== $user->id || $session->device_id !== $bound
            || $session->ended_at !== null || $session->expires_at->isPast()) {
            throw $expired();
        }
        $revoked = FieldDevice::query()->where('device_id', $bound)->whereNotNull('revoked_at')->exists();
        if ($revoked || ! $user->hasPermission('field:assist') || $user->must_change_password) {
            $token->delete();
            throw $expired();
        }
        $request->attributes->set('assist_session', $session);
        $request->attributes->set('assist_token', $token);

        return tap($next($request), fn (Response $response) => $response->headers->set('Cache-Control', 'no-store'));
    }
}
