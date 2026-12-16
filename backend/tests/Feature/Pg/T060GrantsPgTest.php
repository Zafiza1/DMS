<?php

namespace Tests\Feature\Pg;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-060 (independent QA): what dms_app and dms_readonly can and cannot do, proven against the live PostgreSQL
 * catalog and with real statements on the dms_app connection. The expectations are hand-written here (not parsed
 * from deploy/db/grants.sql), so a regression of the grant file fails against an independent oracle.
 *
 * Follow-ups answered here: T-038 F6 (dms_app and personal_access_tokens/sessions/audit_logs), T-047 F7
 * (dms_readonly and crew_members.license_no/id_number).
 */
#[Group('pgsql')]
class T060GrantsPgTest extends PgTestCase
{
    private const APPEND_ONLY = [
        'audit_logs', 'plan_versions', 'field_events', 'field_event_discards', 'erp_sync_run_items', 'request_approvals',
        'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots', 'trip_checklists',
        'trip_checklist_results', 'trip_check_ins', 'setup_mode_closures',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        // A RefreshDatabase test earlier in the same run drops every grant: re-apply exactly as the pipeline does.
        $sql = (string) file_get_contents(base_path('../deploy/db/grants.sql'));
        $sql = implode("\n", array_filter(explode("\n", $sql), fn ($line) => ! str_starts_with($line, '\\')));
        DB::connection('pgsql_owner')->unprepared($sql);
    }

    /** @return array<string, array{0:string}> */
    public static function appendOnly(): array
    {
        return array_combine(self::APPEND_ONLY, array_map(fn ($t) => [$t], self::APPEND_ONLY));
    }

    private function has(string $role, string $table, string $privilege): bool
    {
        return (bool) DB::connection('pgsql_owner')->selectOne('select has_table_privilege(?, ?, ?) as p', [$role, "public.{$table}", $privilege])->p;
    }

    private function colHas(string $role, string $table, string $column, string $privilege = 'SELECT'): bool
    {
        return (bool) DB::connection('pgsql_owner')->selectOne('select has_column_privilege(?, ?, ?, ?) as p', [$role, "public.{$table}", $column, $privilege])->p;
    }

    /** Runs the statement as dms_app in a transaction that is always rolled back; returns the SQLSTATE or null. */
    private function appRun(string $sql, array $bindings = []): ?string
    {
        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->unprepared($bindings === [] ? $sql : $this->interpolate($sql, $bindings));

            return null;
        } catch (QueryException $e) {
            return $e->errorInfo[0] ?? 'unknown';
        } finally {
            $app->rollBack();
        }
    }

    private function interpolate(string $sql, array $bindings): string
    {
        foreach ($bindings as $b) {
            $sql = preg_replace('/\?/', "'".str_replace("'", "''", (string) $b)."'", $sql, 1);
        }

        return $sql;
    }

    #[DataProvider('appendOnly')]
    public function test_dms_app_can_select_and_insert_but_not_update_delete_truncate_an_append_only_table(string $table): void
    {
        $this->assertTrue($this->has('dms_app', $table, 'SELECT'));
        $this->assertTrue($this->has('dms_app', $table, 'INSERT'));
        foreach (['UPDATE', 'DELETE', 'TRUNCATE', 'REFERENCES', 'TRIGGER'] as $privilege) {
            $this->assertFalse($this->has('dms_app', $table, $privilege), "dms_app has {$privilege} on {$table}");
        }
        $this->assertFalse($this->colHas('dms_app', $table, DB::connection('pgsql_owner')->selectOne(
            "select column_name c from information_schema.columns where table_schema = 'public' and table_name = ? order by ordinal_position limit 1", [$table]
        )->c, 'UPDATE'), 'no column-level UPDATE either');
    }

    public function test_dms_app_statements_on_audit_logs_over_a_real_connection(): void
    {
        $id = (string) Str::uuid();
        $this->assertNull($this->appRun("insert into audit_logs (id, action, entity_type, created_at) values (?, 'x.t060', 'test', now())", [$id]), 'INSERT is the one thing the app does to the trail');
        $this->assertSame('42501', $this->appRun("update audit_logs set action = 'x' where false"), 'UPDATE denied by privilege even for zero rows');
        $this->assertSame('42501', $this->appRun('delete from audit_logs where false'), 'DELETE denied by privilege even for zero rows');
        $this->assertSame('42501', $this->appRun('truncate audit_logs'), 'TRUNCATE denied by privilege');
    }

    public function test_dms_app_can_delete_its_own_session_and_token_rows_by_design(): void
    {
        // T-038 F6: the grant matrix gives dms_app DELETE on personal_access_tokens and sessions on purpose (logout, expiry
        // sweep, revoke). Tamper-evidence of the trail does not depend on it. This test pins the decision: if the grant is
        // ever removed or widened, the change is deliberate and reviewed.
        $this->assertTrue($this->has('dms_app', 'personal_access_tokens', 'DELETE'));
        $this->assertTrue($this->has('dms_app', 'sessions', 'DELETE'));
        $this->assertFalse($this->has('dms_app', 'personal_access_tokens', 'TRUNCATE'));
        $this->assertFalse($this->has('dms_app', 'sessions', 'TRUNCATE'));
        $this->assertNull($this->appRun("insert into sessions (id, payload, last_activity) values ('t060-sess', 'x', 1); delete from sessions where id = 't060-sess'"));
        $this->assertSame('42501', $this->appRun('truncate sessions'));
        $this->assertSame('42501', $this->appRun('truncate personal_access_tokens'));
    }

    public function test_dms_app_can_delete_a_vehicle_attachment_but_not_truncate_it(): void
    {
        // S3 security review F1 (RC-1): the T-064 document removal route issues DELETE FROM vehicle_attachments.
        $this->assertTrue($this->has('dms_app', 'vehicle_attachments', 'DELETE'));
        $this->assertFalse($this->has('dms_app', 'vehicle_attachments', 'TRUNCATE'));
        $this->assertNull($this->appRun('delete from vehicle_attachments where false'), 'DELETE is a granted statement');
        $this->assertSame('42501', $this->appRun('truncate vehicle_attachments'));
    }

    public function test_dms_app_cannot_touch_owner_only_tables_or_change_roles(): void
    {
        foreach (['select * from data_migration_log', 'select * from migrations', 'insert into migrations (migration, batch) values (\'x\', 1)'] as $sql) {
            $this->assertSame('42501', $this->appRun($sql), $sql);
        }
        foreach (["update roles set name = 'x' where false", 'delete from roles where false', "insert into permissions (id, code) values (gen_random_uuid(), 'x')",
            'update role_permission set role_id = role_id where false'] as $sql) {
            $this->assertSame('42501', $this->appRun($sql), $sql);
        }
        $this->assertNull($this->appRun('select count(*) from roles'));
        $this->assertNull($this->appRun('select count(*) from role_permission'));
    }

    public function test_dms_app_cannot_run_ddl_or_create_objects_or_disable_triggers(): void
    {
        foreach ([
            'create table t060_nope (id int)', 'drop table audit_logs', 'alter table audit_logs disable trigger all',
            'alter table audit_logs add column t060 int', 'create function public.t060() returns int language sql as \'select 1\'',
            'create schema t060_schema', 'alter table audit_logs owner to dms_app',
            'drop trigger dms_audit_logs_update on audit_logs',
        ] as $sql) {
            $this->assertSame('42501', $this->appRun($sql), $sql.' must be refused by privilege or ownership');
        }
    }

    public function test_no_table_grants_dms_app_truncate_references_or_trigger(): void
    {
        $tables = array_column(DB::connection('pgsql_owner')->select("select tablename from pg_tables where schemaname = 'public'"), 'tablename');
        $this->assertGreaterThan(40, count($tables));
        $bad = [];
        foreach ($tables as $table) {
            foreach (['TRUNCATE', 'REFERENCES', 'TRIGGER'] as $privilege) {
                if ($this->has('dms_app', $table, $privilege)) {
                    $bad[] = "{$table}:{$privilege}";
                }
            }
        }
        $this->assertSame([], $bad);
    }

    public function test_public_holds_no_table_privilege_and_no_connect_on_the_database(): void
    {
        $this->assertSame(0, (int) DB::connection('pgsql_owner')->selectOne(
            "select count(*) c from information_schema.role_table_grants where table_schema = 'public' and grantee = 'PUBLIC'"
        )->c, 'PUBLIC holds no table privilege');
        $this->assertFalse((bool) DB::connection('pgsql_owner')->selectOne("select has_database_privilege('public', current_database(), 'CONNECT') c")->c);
    }

    /** T-047 F7: the personal and secret columns are closed to the reporting role. */
    #[DataProvider('closedToReadonly')]
    public function test_dms_readonly_cannot_read_these_known_sensitive_columns_denylist(string $table, string $column): void
    {
        $this->assertFalse($this->colHas('dms_readonly', $table, $column), "dms_readonly must not SELECT {$table}.{$column}");
    }

    /** @return array<string, array{0:string,1:string}> */
    public static function closedToReadonly(): array
    {
        $pairs = [
            ['crew_members', 'license_no'], ['crew_members', 'id_number'], ['crew_members', 'name'], ['crew_members', 'phone'],
            ['users', 'password'], ['users', 'email'], ['users', 'name'],
            ['personal_access_tokens', 'token'], ['sessions', 'payload'], ['password_reset_tokens', 'token'],
            ['pending_credentials', 'password_hash'], ['audit_logs', 'before'], ['audit_logs', 'after'], ['audit_logs', 'ip'], ['audit_logs', 'user_agent'],
        ];

        return array_combine(array_map(fn ($p) => $p[0].'.'.$p[1], $pairs), $pairs);
    }

    public function test_dms_readonly_has_no_table_level_or_write_privilege(): void
    {
        $owner = DB::connection('pgsql_owner');
        $tables = array_column($owner->select("select tablename from pg_tables where schemaname = 'public'"), 'tablename');
        $bad = [];
        foreach ($tables as $table) {
            foreach (['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'TRUNCATE', 'REFERENCES', 'TRIGGER'] as $privilege) {
                if ($this->has('dms_readonly', $table, $privilege)) {
                    $bad[] = "{$table}:{$privilege} (table level)";
                }
            }
        }
        $this->assertSame([], $bad, 'no table-level privilege: access is by column only');

        $writes = $owner->select(
            "select table_name, column_name, privilege_type from information_schema.column_privileges
             where table_schema = 'public' and grantee = 'dms_readonly' and privilege_type <> 'SELECT'"
        );
        $this->assertSame([], $writes, 'no column-level write privilege');

        $this->assertTrue($this->colHas('dms_readonly', 'crew_members', 'license_class'), 'non-personal crew columns stay reportable');
        $this->assertTrue($this->colHas('dms_readonly', 'audit_logs', 'action'));
        $this->assertFalse((bool) $owner->selectOne("select rolsuper or rolbypassrls or rolcreatedb or rolcreaterole as x from pg_roles where rolname = 'dms_readonly'")->x);
    }

    public function test_dms_readonly_has_no_privilege_on_the_migration_or_secret_tables_at_all(): void
    {
        $owner = DB::connection('pgsql_owner');
        foreach (['pending_credentials', 'migrations', 'data_migration_log', 'personal_access_tokens', 'sessions', 'password_reset_tokens'] as $table) {
            $count = (int) $owner->selectOne(
                "select count(*) c from information_schema.column_privileges where table_schema = 'public' and table_name = ? and grantee = 'dms_readonly'", [$table]
            )->c;
            $this->assertSame(0, $count, "{$table}: no column readable by dms_readonly");
        }
    }
}
