<?php

namespace Tests\Feature\Pg;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-046 (SEC-02, SR-73, ST-07): the roles and grants of deploy/db/roles.sql and grants.sql, proven on PostgreSQL only.
 * The suite may have rebuilt the schema (RefreshDatabase runs migrate:fresh), which drops every grant, so setUp applies
 * grants.sql again as dms_owner exactly as the pipeline does. The suite connects as dms_owner (default), `pgsql_app` is dms_app.
 */
#[Group('pgsql')]
class DbGrantsTest extends PgTestCase
{
    private function grantsSql(): string
    {
        return (string) file_get_contents(base_path('../deploy/db/grants.sql'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        // psql meta commands are not SQL; everything else (BEGIN ... COMMIT) is.
        $sql = implode("\n", array_filter(explode("\n", $this->grantsSql()), fn ($line) => ! str_starts_with($line, '\\')));
        DB::connection('pgsql_owner')->unprepared($sql);
    }

    /** @return array<string, string> table => privilege letters declared in grants.sql */
    private function matrix(): array
    {
        $sql = $this->grantsSql();
        $matrix = substr($sql, 0, strpos($sql, '-- ---', strpos($sql, 'matrix text[]') ?: 0) ?: null);
        preg_match_all("/'([a-z_]+)=([SIUD-]+)'/", $matrix, $m, PREG_SET_ORDER);

        return array_column(array_map(fn ($x) => [$x[1], $x[2]], $m), 1, 0);
    }

    private function appDenied(string $sql, string $because): void
    {
        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->unprepared($sql);
            $this->fail("dms_app must be refused: {$because}");
        } catch (QueryException $e) {
            $this->assertSame('42501', $e->errorInfo[0] ?? null, "{$because}: ".$e->getMessage());
        } finally {
            $app->rollBack();
        }
    }

    private function tables(): array
    {
        return array_column(DB::connection('pgsql_owner')->select("select tablename from pg_tables where schemaname = 'public' order by 1"), 'tablename');
    }

    public function test_app_role_not_owner(): void
    {
        $owner = DB::connection('pgsql_owner');
        $this->assertSame(0, (int) $owner->selectOne("select count(*) c from pg_tables where schemaname = 'public' and tableowner <> ?", [config('database.connections.pgsql_owner.username')])->c);
        $this->assertFalse((bool) $owner->selectOne("select pg_has_role('dms_app', 'dms_owner', 'member') r")->r);
        $this->assertFalse((bool) $owner->selectOne("select pg_has_role('dms_readonly', 'dms_owner', 'member') r")->r);
        $attrs = $owner->selectOne("select rolsuper, rolcreatedb, rolcreaterole, rolbypassrls from pg_roles where rolname = 'dms_app'");
        $this->assertFalse($attrs->rolsuper || $attrs->rolcreatedb || $attrs->rolcreaterole || $attrs->rolbypassrls);
        $this->assertFalse((bool) $owner->selectOne("select has_schema_privilege('dms_app', 'public', 'CREATE') c")->c);
        $this->assertSame(0, (int) $owner->selectOne("select count(*) c from pg_proc p join pg_namespace n on n.oid = p.pronamespace where n.nspname = 'public' and p.proname like 'dms\\_%' and pg_get_userbyid(p.proowner) = 'dms_app'")->c);
    }

    public function test_every_table_has_a_grant_entry_and_the_matrix_is_applied(): void
    {
        $matrix = $this->matrix();
        $this->assertEqualsCanonicalizing($this->tables(), array_keys($matrix), 'grants.sql must list every table (and only those)');

        $owner = DB::connection('pgsql_owner');
        foreach ($matrix as $table => $letters) {
            foreach (['S' => 'SELECT', 'I' => 'INSERT', 'U' => 'UPDATE', 'D' => 'DELETE'] as $letter => $privilege) {
                $this->assertSame(str_contains($letters, $letter), (bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_app', $table, $privilege])->p, "{$table} {$privilege}");
            }
            foreach (['TRUNCATE', 'TRIGGER', 'REFERENCES'] as $privilege) {
                $this->assertFalse((bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_app', $table, $privilege])->p, "{$table} {$privilege}");
            }
        }
    }

    public function test_app_role_cannot_modify_append_only(): void
    {
        foreach (['audit_logs', 'plan_versions', 'field_events', 'field_event_discards', 'erp_sync_run_items', 'request_approvals',
            'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots', 'trip_checklists', 'trip_checklist_results', 'trip_check_ins'] as $table) {
            $column = str_ends_with($table, '_snapshots') ? 'batch_id' : 'id';
            $this->appDenied("UPDATE {$table} SET {$column} = {$column} WHERE false", "UPDATE {$table}");
            $this->appDenied("DELETE FROM {$table} WHERE false", "DELETE {$table}");
            $this->appDenied("TRUNCATE {$table}", "TRUNCATE {$table}");
        }
        // what the application may do
        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->insert('insert into audit_logs (id, action, entity_type, created_at) values (?, ?, ?, now())', [(string) Str::uuid(), 'grants.test', 't']);
            $this->assertGreaterThanOrEqual(1, (int) $app->selectOne('select count(*) c from audit_logs')->c);
        } finally {
            $app->rollBack();
        }
    }

    public function test_app_role_cannot_alter(): void
    {
        $this->appDenied('ALTER TABLE audit_logs ADD COLUMN sneaky int', 'ALTER TABLE');
        $this->appDenied('ALTER TABLE audit_logs DISABLE TRIGGER ALL', 'DISABLE TRIGGER ALL');
        $this->appDenied('ALTER TABLE audit_logs DISABLE TRIGGER dms_audit_logs_update', 'DISABLE TRIGGER');
        $this->appDenied('DROP TRIGGER dms_audit_logs_update ON audit_logs', 'DROP TRIGGER');
        $this->appDenied('DROP TABLE audit_logs', 'DROP TABLE');
        $this->appDenied('CREATE OR REPLACE FUNCTION dms_deny_update() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RETURN NEW; END $$', 'replace trigger function');
        $this->appDenied('SET session_replication_role = replica', 'session_replication_role');
        $this->appDenied('SET ROLE dms_owner', 'SET ROLE dms_owner');
        $this->appDenied('CREATE TABLE sneaky (id int)', 'CREATE TABLE');
    }

    public function test_the_retention_setting_is_useless_to_the_app_role(): void
    {
        // dms_app may set any custom GUC, but the trigger also demands that current_user owns the table, and the grant is missing anyway.
        $this->appDenied("SET LOCAL dms.retention_horizon = '2100-01-01'; DELETE FROM audit_logs", 'retention bypass');
    }

    public function test_least_privilege_decisions(): void
    {
        $owner = DB::connection('pgsql_owner');
        $has = fn (string $table, string $privilege) => (bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_app', $table, $privilege])->p;

        foreach (['field_devices', 'trip_assignment_history', 'users', 'request_warnings', 'erp_sync_runs', 'erp_sync_failures'] as $table) {
            $this->assertFalse($has($table, 'DELETE'), "{$table} DELETE");
        }
        foreach (['SELECT', 'UPDATE', 'DELETE'] as $privilege) {
            $this->assertFalse($has('data_migration_log', $privilege), "data_migration_log {$privilege}: rollback commands run as dms_owner");
        }
        $this->assertTrue($has('request_warnings', 'SELECT') && $has('request_warnings', 'INSERT') && $has('request_warnings', 'UPDATE'));
        $this->assertTrue($has('personal_access_tokens', 'DELETE') && $has('sessions', 'DELETE'), 'T-038 F6: logout and prune');
        $this->assertTrue($has('audit_logs', 'INSERT'));
        $this->assertTrue($has('crew_members', 'UPDATE'), 'T-047: crew PII is written by the application');
    }

    public function test_readonly_columns_exclude_personal_data_and_secrets(): void
    {
        $owner = DB::connection('pgsql_owner');
        $column = fn (string $table, string $col) => (bool) $owner->selectOne('select has_column_privilege(?, ?, ?, ?) p', ['dms_readonly', $table, $col, 'SELECT'])->p;

        foreach ([
            ['field_events', 'payload'], ['field_uploads', 'storage_path'], ['field_devices', 'device_name'], ['field_event_discards', 'reason_text'],
            ['field_event_discards', 'summary'], ['field_event_reviews', 'dispute_note'], ['field_assist_sessions', 'dispute_note'],
            ['erp_connections', 'secret'], ['crew_members', 'license_no'], ['crew_members', 'id_number'], ['crew_members', 'photo_path'],
            ['role_change_requests', 'payload'], ['users', 'password'], ['audit_logs', 'before'], ['crew_leaves', 'reason'],
        ] as [$table, $col]) {
            $this->assertFalse($column($table, $col), "dms_readonly must not read {$table}.{$col}");
        }
        foreach ([['crew_members', 'name'], ['field_events', 'type'], ['erp_connections', 'system'], ['audit_logs', 'action'], ['distribution_requests', 'status']] as [$table, $col]) {
            $this->assertTrue($column($table, $col), "dms_readonly reads {$table}.{$col}");
        }
        foreach (['personal_access_tokens', 'sessions', 'data_migration_log', 'user_role_snapshots', 'role_permission_snapshots', 'user_status_snapshots', 'outbox_events'] as $table) {
            $this->assertFalse((bool) $owner->selectOne("select bool_or(has_column_privilege('dms_readonly', c.oid, a.attnum, 'SELECT')) p from pg_class c join pg_attribute a on a.attrelid = c.oid where c.relname = ? and a.attnum > 0", [$table])->p, "{$table} not readable");
        }
        foreach ($this->tables() as $table) {
            $this->assertFalse((bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_readonly', $table, 'SELECT'])->p, "{$table}: only column grants, never table-wide SELECT");
            foreach (['INSERT', 'UPDATE', 'DELETE', 'TRUNCATE'] as $privilege) {
                $this->assertFalse((bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_readonly', $table, $privilege])->p, "{$table} {$privilege}");
            }
        }
    }

    private function inSavepoint(Connection $c, callable $statement): ?QueryException
    {
        try {
            $c->transaction($statement);
        } catch (QueryException $e) {
            return $e;
        }

        return null;
    }

    public function test_owner_retention_delete_past_horizon_only(): void
    {
        $c = DB::connection('pgsql_owner');
        $old = (string) Str::uuid();
        $recent = (string) Str::uuid();
        $c->beginTransaction();
        try {
            $c->insert('insert into audit_logs (id, action, entity_type, created_at) values (?, ?, ?, now() - interval \'200 days\'), (?, ?, ?, now())', [$old, 'a.old', 't', $recent, 'a.new', 't']);

            $e = $this->inSavepoint($c, fn () => $c->delete('delete from audit_logs where id = ?', [$old]));
            $this->assertSame('DM001', $e?->errorInfo[0] ?? null, 'owner without the retention setting is refused');
            $e = $this->inSavepoint($c, fn () => $c->update('update audit_logs set action = ? where id = ?', ['a.edit', $old]));
            $this->assertSame('DM001', $e?->errorInfo[0] ?? null, 'owner UPDATE is never allowed');

            $c->statement("set local dms.retention_horizon = '2100-01-01 00:00:00'");
            $e = $this->inSavepoint($c, fn () => $c->delete('delete from audit_logs where id = ?', [$old]));
            $this->assertSame('DM001', $e?->errorInfo[0] ?? null, 'a horizon in the future is refused');

            $c->selectOne("select set_config('dms.retention_horizon', to_char(now() - interval '100 days', 'YYYY-MM-DD HH24:MI:SS'), true)");
            $this->assertSame(1, $c->delete('delete from audit_logs where id = ?', [$old]), 'row older than the horizon goes');
            $e = $this->inSavepoint($c, fn () => $c->delete('delete from audit_logs where id = ?', [$recent]));
            $this->assertSame('DM001', $e?->errorInfo[0] ?? null, 'row newer than the horizon stays');
            $e = $this->inSavepoint($c, fn () => $c->unprepared('truncate audit_logs'));
            $this->assertSame('DM001', $e?->errorInfo[0] ?? null, 'TRUNCATE has no retention path');
            $this->assertSame(1, (int) $c->selectOne('select count(*) c from audit_logs where id = ?', [$recent])->c);
        } finally {
            $c->rollBack();
        }
    }
}
