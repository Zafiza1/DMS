<?php

namespace Tests\Support;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\SkippedWithMessageException;

/**
 * Decides whether a PostgreSQL-only test may run (T-037).
 *
 * With CI_REQUIRE_PG=1 a wrong engine FAILS the test (never skips), so CI cannot go green
 * without having exercised PostgreSQL 17. Without it the test is skipped "by design";
 * the skip message starts with SKIP_MARKER so ci/pg-report.php can count those skips.
 */
final class PgRequirement
{
    public const SKIP_MARKER = '[by-design]';

    public const REQUIRED_MAJOR = 17;

    public static function required(): bool
    {
        return in_array(strtolower((string) getenv('CI_REQUIRE_PG')), ['1', 'true'], true);
    }

    /** @param int|null $serverVersionNum PostgreSQL server_version_num (170004 = 17.4), null when unknown. */
    public static function problem(string $driver, ?int $serverVersionNum): ?string
    {
        if ($driver !== 'pgsql') {
            return "driver is '{$driver}', not 'pgsql'";
        }
        $major = $serverVersionNum === null ? null : intdiv($serverVersionNum, 10000);
        if ($major !== self::REQUIRED_MAJOR) {
            return 'server is PostgreSQL '.($major ?? '?').', not '.self::REQUIRED_MAJOR;
        }

        return null;
    }

    /** Fails (required) or skips by design (not required) when the engine is not PostgreSQL 17. */
    public static function enforce(string $driver, ?int $serverVersionNum, bool $required): void
    {
        $problem = self::problem($driver, $serverVersionNum);
        if ($problem === null) {
            return;
        }
        if ($required) {
            Assert::fail("CI_REQUIRE_PG=1 but {$problem}: PostgreSQL-only tests must run on PostgreSQL 17, they are never skipped in CI.");
        }

        throw new SkippedWithMessageException(self::SKIP_MARKER." PostgreSQL-only test: {$problem}");
    }

    /** For SQLite-only tests: skip by design when running on PostgreSQL (counted in the CI report). */
    public static function skipOnPostgres(string $driver, string $reason): void
    {
        if ($driver === 'pgsql') {
            throw new SkippedWithMessageException(self::SKIP_MARKER." SQLite-only test: {$reason}");
        }
    }
}
