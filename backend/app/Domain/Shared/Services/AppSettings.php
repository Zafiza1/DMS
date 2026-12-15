<?php

namespace App\Domain\Shared\Services;

use Illuminate\Support\Facades\DB;

/** Read side of `app_settings` (json value per key). A missing key or an unreadable value gives the default. */
final class AppSettings
{
    public static function bool(string $key, bool $default = false): bool
    {
        $raw = DB::table('app_settings')->where('key', $key)->value('value');
        if ($raw === null) {
            return $default;
        }

        $value = is_string($raw) ? json_decode($raw, true) : $raw;

        return is_bool($value) ? $value : $default;
    }
}
