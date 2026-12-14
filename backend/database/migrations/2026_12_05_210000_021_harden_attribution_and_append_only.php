<?php

use App\Support\Database\SqliteTableRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration 021 (T-046, DATABASE-SCHEMA section 13 and 18.1, SECURITY-PLAN 8.2, SR-73, SEC-02).
 *
 * 1. Foreign keys. Every user attribution FK is RESTRICT (users are deactivated, never deleted). The only
 *    CASCADE/SET NULL left towards users is `field_devices.user_id` (S7-02). Roles are not deletable
 *    (`user_role.role_id`, `role_permission.role_id` RESTRICT; T-045 F7). `erp_sync_run_items` (append-only) has
 *    both FKs RESTRICT: a CASCADE or SET NULL would fire the append-only trigger, so the retention job prunes
 *    items first and runs afterwards (decision T-046, DB 7.4). `trip_assignment_history.trip_id` is RESTRICT: a trip
 *    that has history (post-approval assignment change) can no longer be deleted; draft trips never have any.
 *    New: `trip_checklists.field_event_id` and `trip_check_ins.field_event_id` -> `field_events` RESTRICT (017 could
 *    not, 018b runs later). NO ACTION FKs to users (plan, request tables) behave like RESTRICT and are left alone.
 * 2. Triggers (PostgreSQL plpgsql; SQLite RAISE(ABORT) equivalents for UPDATE and DELETE, no TRUNCATE and no roles in
 *    SQLite). The per-table rules are the constants below and the matrix in DATABASE-SCHEMA 18.1.
 * 3. Owner retention path (PostgreSQL only). A DELETE on a protected table passes only when ALL hold: the session's
 *    `current_user` AND `session_user` own the table (so `dms_app` can never use it, whatever GUC it sets, also not
 *    through an RI cascade where current_user is the child's owner), the transaction set
 *    `dms.retention_horizon` (a past UTC timestamp) and the row's retention column is older than the horizon.
 *    Tables whose column is '' need no row age (children deleted with a parent), '!' tables can never be deleted.
 *    UPDATE and TRUNCATE have no bypass. Nothing about it can be done by a role that does not own the table.
 *
 * Roles and grants are NOT here: deploy/db/roles.sql and deploy/db/grants.sql (run by the pipeline as superuser and
 * as `dms_owner`). Triggers are the second line of defence, the grants the first.
 *
 * ORDER (SQLite): a table rebuild drops its triggers and SqliteTableRebuilder refuses tables with triggers. So up()
 * rebuilds first and creates triggers last; down() drops every trigger first. Any LATER migration that rebuilds one
 * of the tables below must drop its triggers (`dms_<table>_*`) before and recreate them after, or add the column
 * through ALTER TABLE ADD COLUMN (which keeps triggers). On PostgreSQL a column added later to a column-guarded
 * table is immutable by default (the function lists only the mutable ones): extend the table's rule in a new migration.
 *
 * ROLLBACK: down() drops the triggers and functions and restores the old FK actions; it changes no rows.
 */
return new class extends Migration
{
    /** Append-only: table => retention column of the owner retention path ('' = owner + horizon only, '!' = never). */
    private const APPEND_ONLY = [
        'audit_logs' => 'created_at',
        'plan_versions' => 'created_at',
        'field_events' => 'received_at',
        'field_event_discards' => 'received_at',
        'erp_sync_run_items' => 'created_at',
        'request_approvals' => 'decided_at',
        'user_role_snapshots' => '!',
        'user_status_snapshots' => '!',
        'role_permission_snapshots' => '!',
        'trip_checklists' => 'received_at',
        'trip_checklist_results' => '',
        'trip_check_ins' => 'received_at',
    ];

    /**
     * Column-guarded: every column NOT listed is immutable. once = NULL -> value only; free = any change;
     * falling = true -> false only; forward = may change only while still 'pending'; delete = retention column
     * ('!' = never, null = no DELETE trigger).
     */
    private const GUARDED = [
        'field_uploads' => ['once' => ['attached_event_id'], 'delete' => 'received_at'],
        'field_event_reviews' => [
            'once' => ['review_outcome', 'reviewed_by', 'reviewed_at', 'driver_confirmed_at', 'driver_disputed_at', 'dispute_note'],
            'falling' => ['needs_review'], 'free' => ['updated_at'], 'delete' => 'created_at',
        ],
        'field_assist_sessions' => ['once' => ['ended_at', 'driver_confirmed_at', 'driver_disputed_at', 'dispute_note'], 'delete' => 'created_at'],
        'field_devices' => ['free' => ['device_name', 'token_id', 'last_seen_at', 'revoked_at', 'revoked_by', 'revoke_reason'], 'delete' => null],
        'trip_assignment_history' => ['once' => ['removed_at', 'removed_in_plan_version'], 'delete' => 'assigned_at'],
        'role_change_requests' => ['once' => ['decided_by', 'decided_at'], 'forward' => ['status'], 'free' => ['updated_at'], 'delete' => 'created_at'],
        'role_migration_batches' => [
            'once' => ['signed_off_by_manager', 'signed_off_by_super_admin', 'signed_off_at', 'applied_at'],
            'free' => ['status', 'notes'], 'delete' => 'taken_at',
        ],
        'checklist_item_changes' => ['once' => ['decided_by', 'decided_at'], 'forward' => ['status'], 'delete' => '!'],
    ];

    /** [table, column, referenced table, action after up(), action restored by down() (null = FK did not exist)] */
    private const FOREIGN_KEYS = [
        ['audit_logs', 'actor_user_id', 'users', 'restrict', 'set null'],
        ['crew_members', 'user_id', 'users', 'restrict', 'set null'],
        ['vehicle_attachments', 'uploaded_by', 'users', 'restrict', 'set null'],
        ['user_role', 'user_id', 'users', 'restrict', 'cascade'],
        ['user_role', 'role_id', 'roles', 'restrict', 'cascade'],
        ['role_permission', 'role_id', 'roles', 'restrict', 'cascade'],
        ['erp_sync_run_items', 'run_id', 'erp_sync_runs', 'restrict', 'cascade'],
        ['erp_sync_run_items', 'distribution_request_id', 'distribution_requests', 'restrict', 'set null'],
        ['trip_assignment_history', 'trip_id', 'trips', 'restrict', 'cascade'],
        ['trip_checklists', 'field_event_id', 'field_events', 'restrict', null],
        ['trip_check_ins', 'field_event_id', 'field_events', 'restrict', null],
    ];

    public function up(): void
    {
        foreach (self::FOREIGN_KEYS as [$table, $column, $ref, $action, $old]) {
            $this->setForeignKey($table, $column, $ref, $action, $old === null);
        }

        DB::getDriverName() === 'pgsql' ? $this->createPostgresTriggers() : $this->createSqliteTriggers();
    }

    public function down(): void
    {
        $this->dropTriggers();

        foreach (array_reverse(self::FOREIGN_KEYS) as [$table, $column, $ref, , $old]) {
            $old === null ? $this->dropForeignKey($table, $column) : $this->setForeignKey($table, $column, $ref, $old, false);
        }
    }

    /** @return string[] every table that carries a trigger of this migration */
    private function protectedTables(): array
    {
        return array_merge(array_keys(self::APPEND_ONLY), array_keys(self::GUARDED), ['roles', 'user_role', 'trips']);
    }

    // ---------------------------------------------------------------- foreign keys

    private function pgConstraint(string $table, string $column): ?string
    {
        $row = DB::selectOne(
            "select c.conname from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
             where c.contype = 'f' and array_length(c.conkey, 1) = 1 and c.conrelid = ?::regclass and a.attname = ?",
            [$table, $column]
        );

        return $row?->conname;
    }

    private function setForeignKey(string $table, string $column, string $ref, string $action, bool $create): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $name = $this->pgConstraint($table, $column) ?? "{$table}_{$column}_foreign";
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS \"{$name}\"");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT \"{$name}\" FOREIGN KEY ({$column}) REFERENCES {$ref} (id) ON DELETE ".strtoupper($action));

            return;
        }

        $create
            ? SqliteTableRebuilder::addForeignKey($table, $column, $ref, 'id', $action)
            : SqliteTableRebuilder::setForeignKeyActions($table, [$column => $action]);
    }

    private function dropForeignKey(string $table, string $column): void
    {
        if (DB::getDriverName() === 'pgsql') {
            if ($name = $this->pgConstraint($table, $column)) {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT \"{$name}\"");
            }

            return;
        }

        SqliteTableRebuilder::dropForeignKey($table, $column);
    }

    // ---------------------------------------------------------------- PostgreSQL

    private function createPostgresTriggers(): void
    {
        $this->createPostgresFunctions();

        foreach (self::APPEND_ONLY as $table => $retention) {
            DB::statement("CREATE TRIGGER dms_{$table}_update BEFORE UPDATE ON {$table} FOR EACH ROW EXECUTE FUNCTION dms_deny_update()");
            $this->pgDeleteTrigger($table, $retention);
            $this->pgTruncateTrigger($table);
        }

        foreach (self::GUARDED as $table => $rule) {
            $args = implode(', ', array_map(
                fn ($key) => "'".implode(',', $rule[$key] ?? [])."'",
                ['once', 'free', 'falling', 'forward']
            ));
            DB::statement("CREATE TRIGGER dms_{$table}_update BEFORE UPDATE ON {$table} FOR EACH ROW EXECUTE FUNCTION dms_guard_columns({$args})");
            if ($rule['delete'] !== null) {
                $this->pgDeleteTrigger($table, $rule['delete']);
            }
            $this->pgTruncateTrigger($table);
        }

        DB::statement('CREATE TRIGGER dms_roles_update BEFORE UPDATE ON roles FOR EACH ROW EXECUTE FUNCTION dms_guard_roles()');
        $this->pgDeleteTrigger('roles', '!');
        $this->pgTruncateTrigger('roles');
        DB::statement('CREATE TRIGGER dms_user_role_insert BEFORE INSERT ON user_role FOR EACH ROW EXECUTE FUNCTION dms_guard_user_role()');
        DB::statement('CREATE TRIGGER dms_trips_delete BEFORE DELETE ON trips FOR EACH ROW EXECUTE FUNCTION dms_guard_trip_delete()');
    }

    private function pgDeleteTrigger(string $table, string $retention): void
    {
        DB::statement("CREATE TRIGGER dms_{$table}_delete BEFORE DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION dms_guard_delete('{$retention}')");
    }

    private function pgTruncateTrigger(string $table): void
    {
        DB::statement("CREATE TRIGGER dms_{$table}_truncate BEFORE TRUNCATE ON {$table} FOR EACH STATEMENT EXECUTE FUNCTION dms_deny_truncate()");
    }

    private function createPostgresFunctions(): void
    {
        // SQLSTATE DM001 (class DM, "DMS integrity") so tests and code tell a trigger refusal from a grant refusal (42501).
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION dms_deny_update() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            BEGIN
                RAISE EXCEPTION 'append-only table %: UPDATE is not allowed', TG_TABLE_NAME USING ERRCODE = 'DM001';
            END $fn$;

            CREATE OR REPLACE FUNCTION dms_deny_truncate() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            BEGIN
                RAISE EXCEPTION 'protected table %: TRUNCATE is not allowed', TG_TABLE_NAME USING ERRCODE = 'DM001';
            END $fn$;

            -- TG_ARGV[0]: retention column of the row ('' = no row age needed, '!' = never deletable).
            CREATE OR REPLACE FUNCTION dms_guard_delete() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            DECLARE
                ts_col text := TG_ARGV[0];
                horizon text := nullif(pg_catalog.current_setting('dms.retention_horizon', true), '');
                owner_name name;
            BEGIN
                IF ts_col <> '!' AND horizon IS NOT NULL THEN
                    SELECT pg_catalog.pg_get_userbyid(c.relowner) INTO owner_name FROM pg_catalog.pg_class c WHERE c.oid = TG_RELID;
                    -- session_user too: inside an RI cascade current_user is the child table owner, session_user stays the login
                    IF current_user = owner_name AND session_user = owner_name
                       AND horizon::timestamp <= (pg_catalog.now() AT TIME ZONE 'UTC')
                       AND (ts_col = '' OR (pg_catalog.to_jsonb(OLD) ->> ts_col)::timestamp < horizon::timestamp) THEN
                        RETURN OLD;
                    END IF;
                END IF;
                RAISE EXCEPTION 'protected table %: DELETE is not allowed (owner retention job past the horizon only)', TG_TABLE_NAME USING ERRCODE = 'DM001';
            END $fn$;

            -- TG_ARGV: once, free, falling, forward (comma lists). Every other column is immutable.
            CREATE OR REPLACE FUNCTION dms_guard_columns() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            DECLARE
                o jsonb := to_jsonb(OLD);
                n jsonb := to_jsonb(NEW);
                k text;
                once text[] := string_to_array(TG_ARGV[0], ',');
                free text[] := string_to_array(TG_ARGV[1], ',');
                falling text[] := string_to_array(TG_ARGV[2], ',');
                forward text[] := string_to_array(TG_ARGV[3], ',');
            BEGIN
                FOR k IN SELECT jsonb_object_keys(n) LOOP
                    CONTINUE WHEN n -> k IS NOT DISTINCT FROM o -> k;
                    CONTINUE WHEN k = ANY (free);
                    CONTINUE WHEN k = ANY (once) AND o -> k = 'null'::jsonb;
                    CONTINUE WHEN k = ANY (falling) AND o -> k = 'true'::jsonb AND n -> k = 'false'::jsonb;
                    CONTINUE WHEN k = ANY (forward) AND (o ->> k) = 'pending';
                    RAISE EXCEPTION 'table %: column % is immutable (or already set)', TG_TABLE_NAME, k USING ERRCODE = 'DM001';
                END LOOP;
                RETURN NEW;
            END $fn$;

            -- roles: id and code never change; retired_at goes NULL -> value only (T-045 F7). The one exception is the 020
            -- rollback (DB 13.3 step c), which clears it, and only while a batch is marked rolled_back.
            CREATE OR REPLACE FUNCTION dms_guard_roles() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            BEGIN
                IF NEW.id IS DISTINCT FROM OLD.id OR NEW.code IS DISTINCT FROM OLD.code THEN
                    RAISE EXCEPTION 'roles.id and roles.code are immutable' USING ERRCODE = 'DM001';
                END IF;
                IF OLD.retired_at IS NOT NULL AND NEW.retired_at IS DISTINCT FROM OLD.retired_at
                   AND NOT (NEW.retired_at IS NULL AND EXISTS (SELECT 1 FROM public.role_migration_batches WHERE status = 'rolled_back')) THEN
                    RAISE EXCEPTION 'roles.retired_at cannot be changed or cleared once set' USING ERRCODE = 'DM001';
                END IF;
                RETURN NEW;
            END $fn$;

            -- user_role INSERT: no self grant; a retired role is never granted, except restoring a snapshot row (020 rollback).
            CREATE OR REPLACE FUNCTION dms_guard_user_role() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            BEGIN
                IF NEW.granted_by IS NOT NULL AND NEW.granted_by = NEW.user_id THEN
                    RAISE EXCEPTION 'user_role: a user cannot grant a role to themselves' USING ERRCODE = 'DM001';
                END IF;
                IF EXISTS (SELECT 1 FROM public.roles WHERE id = NEW.role_id AND retired_at IS NOT NULL)
                   AND NOT EXISTS (SELECT 1 FROM public.user_role_snapshots WHERE user_id = NEW.user_id AND role_id = NEW.role_id) THEN
                    RAISE EXCEPTION 'user_role: a retired role cannot be granted' USING ERRCODE = 'DM001';
                END IF;
                RETURN NEW;
            END $fn$;

            -- trips: only trips of a draft plan can be deleted (PlanBuilder::clearStructure rebuilds drafts).
            CREATE OR REPLACE FUNCTION dms_guard_trip_delete() RETURNS trigger LANGUAGE plpgsql SET search_path = pg_catalog, pg_temp AS $fn$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM public.distribution_plans WHERE id = OLD.plan_id AND status = 'draft') THEN
                    RAISE EXCEPTION 'trips: only trips of a draft plan can be deleted' USING ERRCODE = 'DM001';
                END IF;
                RETURN OLD;
            END $fn$;
            SQL);
    }

    // ---------------------------------------------------------------- SQLite

    private function createSqliteTriggers(): void
    {
        foreach (array_keys(self::APPEND_ONLY) as $table) {
            $this->sqliteTrigger("dms_{$table}_update", "BEFORE UPDATE ON {$table}", null, "append-only table {$table}: UPDATE is not allowed");
            $this->sqliteTrigger("dms_{$table}_delete", "BEFORE DELETE ON {$table}", null, "append-only table {$table}: DELETE is not allowed");
        }

        foreach (self::GUARDED as $table => $rule) {
            $once = $rule['once'] ?? [];
            $free = $rule['free'] ?? [];
            $falling = $rule['falling'] ?? [];
            $forward = $rule['forward'] ?? [];
            $conditions = [];
            foreach (DB::select("PRAGMA table_info(\"{$table}\")") as $column) {
                $c = '"'.$column->name.'"';
                $changed = "NEW.{$c} IS NOT OLD.{$c}";
                if (in_array($column->name, $free, true)) {
                    continue;
                }
                $conditions[] = match (true) {
                    in_array($column->name, $once, true) => "({$changed} AND OLD.{$c} IS NOT NULL)",
                    in_array($column->name, $falling, true) => "({$changed} AND NOT (OLD.{$c} = 1 AND NEW.{$c} = 0))",
                    in_array($column->name, $forward, true) => "({$changed} AND OLD.{$c} IS NOT 'pending')",
                    default => "({$changed})",
                };
            }
            $this->sqliteTrigger("dms_{$table}_update", "BEFORE UPDATE ON {$table}", implode(' OR ', $conditions), "table {$table}: an immutable column changed (or was already set)");
            if ($rule['delete'] !== null) {
                $this->sqliteTrigger("dms_{$table}_delete", "BEFORE DELETE ON {$table}", null, "protected table {$table}: DELETE is not allowed");
            }
        }

        $this->sqliteTrigger('dms_roles_update', 'BEFORE UPDATE ON roles',
            'NEW.id IS NOT OLD.id OR NEW.code IS NOT OLD.code OR (OLD.retired_at IS NOT NULL AND NEW.retired_at IS NOT OLD.retired_at'
            ." AND NOT (NEW.retired_at IS NULL AND EXISTS (SELECT 1 FROM role_migration_batches WHERE status = 'rolled_back')))",
            'roles: id and code are immutable and retired_at cannot be changed once set');
        $this->sqliteTrigger('dms_roles_delete', 'BEFORE DELETE ON roles', null, 'protected table roles: DELETE is not allowed');
        $this->sqliteTrigger('dms_user_role_insert', 'BEFORE INSERT ON user_role',
            '(NEW.granted_by IS NOT NULL AND NEW.granted_by = NEW.user_id) OR (EXISTS (SELECT 1 FROM roles WHERE id = NEW.role_id AND retired_at IS NOT NULL)'
            .' AND NOT EXISTS (SELECT 1 FROM user_role_snapshots WHERE user_id = NEW.user_id AND role_id = NEW.role_id))',
            'user_role: no self grant and no grant of a retired role');
        $this->sqliteTrigger('dms_trips_delete', 'BEFORE DELETE ON trips',
            "NOT EXISTS (SELECT 1 FROM distribution_plans WHERE id = OLD.plan_id AND status = 'draft')",
            'trips: only trips of a draft plan can be deleted');
    }

    private function sqliteTrigger(string $name, string $event, ?string $when, string $message): void
    {
        $when = $when === null ? '' : " WHEN {$when}";
        DB::statement("CREATE TRIGGER {$name} {$event} FOR EACH ROW{$when} BEGIN SELECT RAISE(ABORT, '{$message}'); END");
    }

    // ---------------------------------------------------------------- down

    private function dropTriggers(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (DB::select("select tgname, tgrelid::regclass::text as tbl from pg_trigger where not tgisinternal and tgname like 'dms\\_%'") as $t) {
                DB::statement("DROP TRIGGER IF EXISTS \"{$t->tgname}\" ON {$t->tbl}");
            }
            foreach (['dms_deny_update', 'dms_deny_truncate', 'dms_guard_delete', 'dms_guard_columns', 'dms_guard_roles', 'dms_guard_user_role', 'dms_guard_trip_delete'] as $function) {
                DB::statement("DROP FUNCTION IF EXISTS {$function}()");
            }

            return;
        }

        foreach (DB::select("select name from sqlite_master where type = 'trigger' and name like 'dms\\_%' escape '\\'") as $t) {
            DB::statement("DROP TRIGGER IF EXISTS \"{$t->name}\"");
        }
    }
};
