<?php

namespace App\Domain\Identity\Admin\Services;

use App\Domain\Audit\Models\AuditLog;

/**
 * Setup mode (SECURITY-PLAN 4.5, SOD-08). Until go-live `LAST_PRIVILEGED_ROLE` is a warning; after
 * `dms:close-setup-mode` it is a hard 409.
 *
 * The "closed" flag is the append-only audit row `system.setup_closed`, written only by that command. No API route
 * writes it, none deletes it, and the audit table is append-only by trigger once migration 021 (T-046) lands, so
 * nothing in the API can reopen setup mode. Follow-up for T-046/T-086: audit retention must never purge this row,
 * or the flag moves to a dedicated table.
 */
final class SetupMode
{
    public const AUDIT_ACTION = 'system.setup_closed';

    public static function isClosed(): bool
    {
        return AuditLog::where('action', self::AUDIT_ACTION)->exists();
    }

    public static function isOpen(): bool
    {
        return ! self::isClosed();
    }
}
