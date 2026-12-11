<?php

namespace App\Domain\Identity\Auth;

use App\Domain\Identity\Models\Role;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Registered as Sanctum::$accessTokenAuthenticationCallback. Sanctum calls it after its own checks and
 * BEFORE it writes last_used_at, so last_used_at is still the previous request's time. It never writes.
 */
class TokenValidity
{
    public static function check(mixed $token, bool $isValid): bool
    {
        if (! $isValid || ! $token instanceof PersonalAccessToken) {
            return false;
        }

        // Fail closed: a token without an absolute expiry is refused (legacy tokens, direct inserts).
        if ($token->expires_at === null || $token->expires_at->isPast()) {
            return false;
        }

        // Deactivation revokes access (SECURITY-PLAN 4.2): no owner or an inactive owner is refused.
        $owner = $token->tokenable;
        if ($owner === null || ! $owner->is_active) {
            return false;
        }

        // Idle limit applies to web tokens only; field (24 h) and field-assist tokens live to expires_at.
        if (! $token->can(TokenIssuer::WEB)) {
            return true;
        }

        $last = $token->last_used_at ?? $token->created_at;
        if ($last === null) {
            return false;
        }

        return ! $last->copy()->addMinutes(self::idleLimitMinutes($token))->isPast();
    }

    private static function idleLimitMinutes(PersonalAccessToken $token): int
    {
        $user = $token->tokenable;
        $privileged = $user !== null && $user->roles()
            ->whereIn('code', (array) config('sanctum.privileged_roles'))
            ->whereIn('code', Role::ACTIVE) // only an active role is privileged: seeded active code AND not retired
            ->whereNull('roles.retired_at')
            ->exists(); // current roles, read from the DB on every request

        return (int) config($privileged ? 'sanctum.privileged_idle_minutes' : 'sanctum.web_idle_minutes');
    }
}
