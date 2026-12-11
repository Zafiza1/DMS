<?php

namespace App\Domain\Identity\Auth;

use App\Models\User;

/** Revokes every token of a user (role change, deactivation, password change; SECURITY-PLAN 4.2). */
class TokenRevoker
{
    public static function revokeAll(User $user): int
    {
        return $user->tokens()->delete();
    }
}
