<?php

namespace App\Domain\Identity\Auth;

use App\Support\Errors\ErrorCatalogue;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * SECURITY-PLAN 4.1 (PC-01): a password on the local denylist is refused. The list is a file in the repo
 * (`resources/security/password-denylist.txt`); no external breach API is called (zero-cost, nothing leaves the
 * network). Matching is case-insensitive and also catches an entry followed only by digits and symbols
 * (`Password!2026`), the usual way a common word is "strengthened".
 */
final class PasswordNotDenylisted implements ValidationRule
{
    /** @var array<string, true>|null */
    private static ?array $entries = null;

    public function __construct(private readonly ?string $path = null) {}

    public static function flush(): void
    {
        self::$entries = null;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && $this->denied($value)) {
            $fail('PASSWORD_TOO_COMMON: '.ErrorCatalogue::message('PASSWORD_TOO_COMMON'));
        }
    }

    public function denied(string $password): bool
    {
        $entries = $this->entries();
        $lower = mb_strtolower(trim($password));
        $base = preg_replace('/[\d\W_]+$/u', '', $lower) ?? $lower;

        return isset($entries[$lower]) || ($base !== '' && isset($entries[$base]));
    }

    /** @return array<string, true> */
    private function entries(): array
    {
        if ($this->path === null && self::$entries !== null) {
            return self::$entries;
        }
        $file = $this->path ?? resource_path('security/password-denylist.txt');
        $set = [];
        foreach (is_file($file) ? (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [] as $line) {
            $line = mb_strtolower(trim($line));
            if ($line !== '' && $line[0] !== '#') {
                $set[$line] = true;
            }
        }

        return $this->path === null ? self::$entries = $set : $set;
    }
}
