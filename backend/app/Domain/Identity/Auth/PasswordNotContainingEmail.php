<?php

namespace App\Domain\Identity\Auth;

use App\Support\Language\Language;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * SECURITY-PLAN 4.1: a password may not contain the account e-mail address, nor its local part when that part has at
 * least four characters (a short local part such as `ab` would otherwise forbid half of all passwords). One rule for
 * the admin create and update routes and for the self-service change (SEC-T053-13).
 */
final class PasswordNotContainingEmail implements ValidationRule
{
    public const MIN_LOCAL_PART = 4;

    public function __construct(private readonly string $email) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim($this->email));
        if ($email === '' || ! is_string($value)) {
            return;
        }
        $password = mb_strtolower($value);
        $local = explode('@', $email)[0];

        if (str_contains($password, $email) || (mb_strlen($local) >= self::MIN_LOCAL_PART && str_contains($password, $local))) {
            $fail(Language::pick('Kata sandi tidak boleh memuat alamat email.', 'The password must not contain the email address.'));
        }
    }
}
