<?php

namespace App\Domain\Identity\Cutover;

use Illuminate\Support\Facades\DB;

/** F7: the cutover and its rollback are owner-run (deploy/db/README.md). Refuse up front, with a clear message, on a role without the privileges. */
final class OwnerCheck
{
    private const NEEDED = [['role_permission', 'DELETE'], ['roles', 'UPDATE'], ['user_role', 'DELETE'], ['personal_access_tokens', 'DELETE'], ['users', 'UPDATE']];

    public static function assert(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        foreach (self::NEEDED as [$table, $privilege]) {
            if (! DB::selectOne('select has_table_privilege(current_user, ?, ?) as ok', [$table, $privilege])->ok) {
                throw new CutoverRefused("Refused: the database user lacks {$privilege} on {$table}. Run this command as the table owner (dms_owner), not as the application user; nothing was changed.");
            }
        }
    }
}
