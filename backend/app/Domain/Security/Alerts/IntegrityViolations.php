<?php

namespace App\Domain\Security\Alerts;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * AL-13 input (T-084): a write the migration 021 guard triggers refused (PostgreSQL SQLSTATE DM001, or the SQLite
 * RAISE(ABORT) texts) is counted here from the exception reporter, and the engine turns the count into an alert.
 * The count lives in the cache: the failed statement's transaction is already rolled back when the report runs.
 */
final class IntegrityViolations
{
    public const CACHE_KEY = 'security:integrity-violations';

    /** Texts of the 021 guards (PostgreSQL and SQLite). */
    private const MARKERS = ['append-only table', 'protected table', 'is immutable', 'immutable column', 'cannot be changed once set'];

    public static function isViolation(Throwable $e): bool
    {
        if (! $e instanceof QueryException) {
            return false;
        }
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
        if ($state === 'DM001' || (string) $e->getCode() === 'DM001') {
            return true;
        }
        $message = $e->getMessage();
        // In production dms_app is refused by the grants first (42501), before any trigger runs (T-084 review T084-01).
        if ($state === '42501') {
            foreach (AlertRules::APPEND_ONLY as $table) {
                if (preg_match('/permission denied for (?:table|relation) "?'.preg_quote($table, '/').'"?\b/', $message) === 1) {
                    return true;
                }
            }

            return false;
        }
        foreach (self::MARKERS as $marker) {
            if (str_contains($message, $marker)) {
                return true;
            }
        }

        return false;
    }

    /** Called from the exception reporter. Never throws: reporting must not fail because of it. */
    public static function record(Throwable $e): void
    {
        if (! self::isViolation($e)) {
            return;
        }
        try {
            Cache::add(self::CACHE_KEY, 0, now()->addDay());
            Cache::increment(self::CACHE_KEY);
            Log::channel('security')->warning('audit.integrity_violation', ['event' => 'audit.integrity_violation', 'sqlstate' => (string) ($e->errorInfo[0] ?? $e->getCode())]);
        } catch (Throwable) {
            // The cache or the log being down must not turn one refused write into a second failure.
        }
    }

    /** Count since the last evaluation; resets it. */
    public static function pull(): int
    {
        try {
            return (int) Cache::pull(self::CACHE_KEY, 0);
        } catch (Throwable) {
            return 0;
        }
    }
}
