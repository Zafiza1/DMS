<?php

namespace App\Domain\Identity\Auth;

use Illuminate\Validation\Rules\Password;

/**
 * The one password rule set (SECURITY-PLAN 4.1, PC-01, APR-0012): at least 12 characters, no composition rules, not
 * on the local denylist, not containing the account e-mail address. Every route that sets a password (admin create,
 * admin update, self-service change; a future reset or field route) uses `rules()`; never list the parts again.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 12;

    /** @return list<mixed> rules to append to `required|string` */
    public static function rules(string $email): array
    {
        return [
            Password::min(self::MIN_LENGTH),
            new PasswordNotDenylisted,
            new PasswordNotContainingEmail($email),
        ];
    }
}
