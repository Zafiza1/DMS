<?php

namespace App\Domain\Identity\Auth;

use Illuminate\Validation\Rules\Password;

/**
 * The one password rule set (SECURITY-PLAN 4.1, PC-01, APR-0012, APR-0019): at least 8 characters, no composition rules, not
 * on the local denylist, not containing the account e-mail address. Every route that sets a password (admin create,
 * admin update, self-service change; a future reset or field route) uses `rules()`; never list the parts again.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 8; // APR-0019 (owner, 2026-12-21): was 12; the denylist and the lockout stay

    /** Upper bound (review F6). bcrypt only uses the first 72 bytes; 128 keeps passphrases and stops huge-input hashing. */
    public const MAX_LENGTH = 128;

    /** @return list<mixed> rules to append to `required|string` */
    public static function rules(string $email): array
    {
        return [
            Password::min(self::MIN_LENGTH)->max(self::MAX_LENGTH),
            new PasswordNotDenylisted,
            new PasswordNotContainingEmail($email),
        ];
    }
}
