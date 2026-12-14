<?php

namespace App\Domain\Identity\Admin\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Setup mode (SECURITY-PLAN 4.5, SOD-08). Until go-live `LAST_PRIVILEGED_ROLE` is a warning; after
 * `dms:close-setup-mode` it is a hard 409.
 *
 * The "closed" flag is the single row of `setup_mode_closures` (migration 023), inserted only by that command in the
 * same transaction as the `system.setup_closed` audit row. It is not an audit row: audit retention cannot reopen setup
 * mode. No API route writes or deletes it; the table is insert-only (T-046 adds the trigger), and reopening is an
 * owner-role migration. SEC-T053-02.
 *
 * Fail closed: if the flag cannot be read (missing table, database error) setup mode counts as CLOSED, so the
 * last-privileged-role guard is enforced rather than skipped.
 */
final class SetupMode
{
    public const AUDIT_ACTION = 'system.setup_closed';

    public static function isClosed(): bool
    {
        try {
            return self::readFlag();
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * Reads the flag table and lets a read error through. The guard uses `isClosed()` (fail closed); the close command
     * uses this so a missing migration 023 is a loud failure instead of "already closed" (SEC-T053-16).
     */
    public static function readFlag(): bool
    {
        // A nested transaction is a savepoint on PostgreSQL, so a failed read does not abort the caller's transaction.
        return DB::transaction(fn () => DB::table('setup_mode_closures')->exists());
    }

    public static function isOpen(): bool
    {
        return ! self::isClosed();
    }
}
