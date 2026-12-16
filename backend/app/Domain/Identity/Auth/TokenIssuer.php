<?php

namespace App\Domain\Identity\Auth;

use App\Models\User;
use Laravel\Sanctum\NewAccessToken;

/**
 * The only place that creates API tokens (SECURITY-PLAN 4.2, PC-02). Every token gets a per-token
 * `expires_at`; the global `sanctum.expiration` stays null because it would also cut 24 h field tokens.
 */
class TokenIssuer
{
    public const WEB = 'web';

    public const FIELD = 'field';

    public static function issueWeb(User $user, string $name = 'api'): NewAccessToken
    {
        return $user->createToken($name, [self::WEB], now()->addMinutes((int) config('sanctum.web_lifetime_minutes')));
    }

    /** Field tokens (T-073 owns the endpoint); 24 h absolute. */
    public static function issueField(User $user, string $name): NewAccessToken
    {
        return $user->createToken($name, [self::FIELD], now()->addMinutes((int) config('sanctum.field_lifetime_minutes')));
    }

    /** Supervisor assist token (T-076): ability and absolute expiry are decided by the assist session, not by config. */
    public static function issueWithAbilities(User $user, string $name, array $abilities, \DateTimeInterface $expiresAt): NewAccessToken
    {
        return $user->createToken($name, $abilities, $expiresAt);
    }
}
