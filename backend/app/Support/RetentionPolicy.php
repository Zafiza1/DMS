<?php

namespace App\Support;

use App\Domain\Fleet\Models\AppSetting;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Retention horizons from `app_settings` (T-085). No value, no deletion. */
class RetentionPolicy
{
    /** Days configured for `retention.<key>`, or null when no (valid) policy is set. */
    public static function days(string $key): ?int
    {
        try {
            $value = AppSetting::valueOr('retention.'.$key, null);
        } catch (Throwable) {
            return null;
        }
        if (is_string($value) && ctype_digit($value)) {
            $value = (int) $value;
        }

        return is_int($value) && $value > 0 ? $value : null;
    }

    /** Rows older than this UTC instant are past the horizon; null when no policy is set. */
    public static function horizon(string $key): ?\DateTimeImmutable
    {
        $days = self::days($key);

        return $days === null ? null : new \DateTimeImmutable('now - '.$days.' days', new \DateTimeZone('UTC'));
    }

    /** Connection that may delete protected rows: the table owner on PostgreSQL (migration 021). */
    public static function connection(): string
    {
        $configured = config('retention.connection');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return DB::connection()->getDriverName() === 'pgsql' ? 'pgsql_owner' : (string) config('database.default');
    }
}
