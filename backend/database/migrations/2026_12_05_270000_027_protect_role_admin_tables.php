<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration 027 (T-053 on top of T-046; merge checklist in deploy/db/README.md): integrity triggers for the two tables
 * that migrations 023 and 026 create after 021 ran. It reuses the PostgreSQL functions of 021 (`dms_deny_update`,
 * `dms_deny_truncate`, `dms_guard_delete`) and carries its own SQLite equivalents (021's helpers are private).
 *
 * `setup_mode_closures` is APPEND-ONLY and the flag must never reopen by accident:
 *   - UPDATE refused, DELETE refused, TRUNCATE refused on PostgreSQL (no TRUNCATE statement on SQLite);
 *   - retention column '!' (never): not even the owner retention path may delete the row, because a retention job that
 *     removed it would silently reopen setup mode (023: the flag lives outside `audit_logs` for exactly that reason).
 *     Reopening stays a deliberate owner step: roll this migration back (drops the triggers), then delete the row.
 *   - grants: dms_app has SELECT, INSERT only (deploy/db/grants.sql `setup_mode_closures=SI`).
 *
 * `pending_credentials` has NO UPDATE (a pending password hash is written once) but is CONSUMED BY DELETE:
 *   - UPDATE refused (`dms_deny_update`, second line behind the grant `pending_credentials=SID`).
 *   - No DELETE trigger, on purpose. `dms_guard_delete` lets only the table OWNER delete, and only past a retention
 *     horizon; `dms_app` can never pass it. A guard here would make the consumption DELETE (apply, reject, cancel,
 *     expire in RoleChangeService) fail for the only role that must perform it. The row is a transient secret, not
 *     history: deleting it is the whole point (no password hash survives the request). Who may delete is the grant.
 *   - No TRUNCATE trigger: dms_app has no TRUNCATE privilege and the table keeps no history to protect.
 *   - FK order: `role_change_request_id` is RESTRICT to `role_change_requests` (which has a retention DELETE
 *     trigger). The credential row is always deleted when its request is decided, so it is gone before any retention
 *     delete of the request (RoleChangeService deletes it in the same transaction as the status change).
 *
 * `users` (024 index, 025 `must_change_password`) is not protected by 021, and 025 uses ALTER TABLE ADD COLUMN, so no
 * 021 trigger needs recreating and no column guard needs extending. No migration of 023-026 rebuilds a protected table.
 *
 * ROLLBACK: down() drops only the triggers of this migration (IF EXISTS: 021 down() may already have removed them);
 * it changes no rows. Trigger counts after up(): SQLite +3 (46 in all), PostgreSQL +4 (68 in all).
 */
return new class extends Migration
{
    /** Append-only: table => retention column of the owner retention path ('!' = never deletable). */
    private const APPEND_ONLY = [
        'setup_mode_closures' => '!',
    ];

    /** No UPDATE, but deleted by design (consumption by the app role). */
    private const NO_UPDATE = ['pending_credentials'];

    public function up(): void
    {
        DB::getDriverName() === 'pgsql' ? $this->createPostgresTriggers() : $this->createSqliteTriggers();
    }

    public function down(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        foreach ($this->triggers() as [$name, $table]) {
            DB::statement($pg ? "DROP TRIGGER IF EXISTS \"{$name}\" ON {$table}" : "DROP TRIGGER IF EXISTS \"{$name}\"");
        }
    }

    /** @return array<int, array{0:string,1:string}> [trigger, table] of this migration on the current engine */
    private function triggers(): array
    {
        $pg = DB::getDriverName() === 'pgsql';
        $list = [];
        foreach (self::APPEND_ONLY as $table => $retention) {
            $list[] = ["dms_{$table}_update", $table];
            $list[] = ["dms_{$table}_delete", $table];
            if ($pg) {
                $list[] = ["dms_{$table}_truncate", $table];
            }
        }
        foreach (self::NO_UPDATE as $table) {
            $list[] = ["dms_{$table}_update", $table];
        }

        return $list;
    }

    private function createPostgresTriggers(): void
    {
        foreach (self::APPEND_ONLY as $table => $retention) {
            DB::statement("CREATE TRIGGER dms_{$table}_update BEFORE UPDATE ON {$table} FOR EACH ROW EXECUTE FUNCTION dms_deny_update()");
            DB::statement("CREATE TRIGGER dms_{$table}_delete BEFORE DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION dms_guard_delete('{$retention}')");
            DB::statement("CREATE TRIGGER dms_{$table}_truncate BEFORE TRUNCATE ON {$table} FOR EACH STATEMENT EXECUTE FUNCTION dms_deny_truncate()");
        }
        foreach (self::NO_UPDATE as $table) {
            DB::statement("CREATE TRIGGER dms_{$table}_update BEFORE UPDATE ON {$table} FOR EACH ROW EXECUTE FUNCTION dms_deny_update()");
        }
    }

    private function createSqliteTriggers(): void
    {
        foreach (array_keys(self::APPEND_ONLY) as $table) {
            $this->sqliteTrigger("dms_{$table}_update", "BEFORE UPDATE ON {$table}", "append-only table {$table}: UPDATE is not allowed");
            $this->sqliteTrigger("dms_{$table}_delete", "BEFORE DELETE ON {$table}", "append-only table {$table}: DELETE is not allowed");
        }
        foreach (self::NO_UPDATE as $table) {
            $this->sqliteTrigger("dms_{$table}_update", "BEFORE UPDATE ON {$table}", "table {$table}: UPDATE is not allowed (consume by DELETE)");
        }
    }

    private function sqliteTrigger(string $name, string $event, string $message): void
    {
        DB::statement("CREATE TRIGGER {$name} {$event} FOR EACH ROW BEGIN SELECT RAISE(ABORT, '{$message}'); END");
    }
};
