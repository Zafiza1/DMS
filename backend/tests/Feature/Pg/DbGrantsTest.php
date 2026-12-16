<?php

namespace Tests\Feature\Pg;

use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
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
            'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots', 'trip_checklists', 'trip_checklist_results', 'trip_check_ins', 'setup_mode_closures'] as $table) {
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

    /** grants.sql exactly as the pipeline applies it (psql meta commands are not SQL), as dms_owner. */
    private function applyGrants(): void
    {
        $sql = implode("\n", array_filter(explode("\n", $this->grantsSql()), fn ($line) => ! str_starts_with($line, '\\')));
        DB::connection('pgsql_owner')->unprepared($sql);
    }

    public function test_the_retention_setting_is_useless_to_the_app_role(): void
    {
        // dms_app may set any custom GUC; without a DELETE grant the statement dies on 42501 (first line of defence).
        $this->appDenied("SET LOCAL dms.retention_horizon = '2100-01-01'; DELETE FROM audit_logs", 'retention bypass');
    }

    public function test_public_cannot_connect_and_the_app_roles_cannot_create_temp_tables(): void
    {
        $owner = DB::connection('pgsql_owner');
        $db = $owner->getDatabaseName();
        $has = fn (string $role, string $privilege) => (bool) $owner->selectOne('select has_database_privilege(?, ?, ?) p', [$role, $db, $privilege])->p;
        $this->assertFalse((bool) $owner->selectOne("select has_database_privilege('public', ?, 'CONNECT') p", [$db])->p);
        foreach (['dms_app', 'dms_readonly'] as $role) {
            $this->assertTrue($has($role, 'CONNECT'), "{$role} connects");
            $this->assertFalse($has($role, 'TEMPORARY'), "{$role} has no TEMP (pg_temp shadowing, review F1)");
            $this->assertFalse($has($role, 'CREATE'), "{$role} has no CREATE on the database");
        }
        $this->assertTrue($has('dms_owner', 'TEMPORARY'));
    }

    /**
     * Second line of defence (review F1, F2, F4): the grant is WRONG on purpose (DELETE widened for dms_app) and the trigger
     * alone must still refuse. The widening is committed so the dms_app connection sees it, and always reverted in finally
     * (grants.sql is re-applied, which resets every dms_app privilege).
     *
     * @param  list<string>  $grants  SQL run as dms_owner; {db} is the quoted database name
     */
    private function withWidenedGrants(array $grants, callable $test): void
    {
        $owner = DB::connection('pgsql_owner');
        $db = '"'.$owner->getDatabaseName().'"';
        try {
            foreach ($grants as $sql) {
                $owner->unprepared(str_replace('{db}', $db, $sql));
            }
            $test($owner);
        } finally {
            $owner->unprepared("REVOKE TEMPORARY ON DATABASE {$db} FROM dms_app");
            $this->applyGrants();
        }
    }

    private function appTriggerRefuses(string $sql, string $because): void
    {
        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->unprepared($sql);
            $this->fail("trigger must refuse: {$because}");
        } catch (QueryException $e) {
            $this->assertSame('DM001', $e->errorInfo[0] ?? null, "{$because}: ".$e->getMessage());
        } finally {
            $app->rollBack();
        }
    }

    public function test_trigger_refuses_dms_app_with_a_widened_grant_and_a_pg_temp_pg_class_shadow(): void
    {
        $this->withWidenedGrants(['GRANT DELETE ON audit_logs TO dms_app', 'GRANT TEMPORARY ON DATABASE {db} TO dms_app'], function (Connection $owner) {
            $id = (string) Str::uuid();
            $owner->insert("insert into audit_logs (id, action, entity_type, created_at) values (?, 'a.old', 't', now() - interval '200 days')", [$id]);
            // 100 days ago: the 200-day-old row PASSES the age check, so only the owner/session_user check can refuse (review N1)
            $past = "select set_config('dms.retention_horizon', to_char(now() - interval '100 days', 'YYYY-MM-DD HH24:MI:SS'), true)";
            $this->assertSame(1, (int) $owner->selectOne("select count(*) c from audit_logs where id = ? and created_at < now() - interval '100 days'", [$id])->c, 'precondition: the row is older than the horizon');

            $this->appTriggerRefuses("{$past}; delete from audit_logs where id = '{$id}'", 'widened grant, retention GUC set, no shadow');
            // a pg_temp.pg_class claiming dms_app owns audit_logs must not fool the trigger (pinned search_path, qualified names)
            $this->appTriggerRefuses(
                "create temp table pg_class (oid oid, relowner oid); insert into pg_temp.pg_class values ('audit_logs'::regclass::oid, 'dms_app'::regrole::oid); {$past}; delete from audit_logs where id = '{$id}'",
                'pg_temp.pg_class shadow'
            );
            $this->assertSame(1, (int) $owner->selectOne('select count(*) c from audit_logs where id = ?', [$id])->c);
        });
    }

    public function test_trigger_refuses_an_fk_cascade_started_by_dms_app_with_a_widened_grant(): void
    {
        $this->withWidenedGrants(['GRANT DELETE ON distribution_requests TO dms_app'], function (Connection $owner) {
            $request = DistributionRequest::factory()->create();
            $approval = (string) Str::uuid();
            $approver = User::factory()->create()->id;
            $owner->table('request_approvals')->insert(['id' => $approval, 'distribution_request_id' => $request->id,
                'approver_user_id' => $approver, 'action' => 'approved', 'decided_at' => now()->subDays(200)]);

            // 100 days ago: the 200-day-old approval PASSES the age check, so only the session_user check can refuse (review N1)
            $this->assertSame(1, (int) $owner->selectOne("select count(*) c from request_approvals where id = ? and decided_at < now() - interval '100 days'", [$approval])->c, 'precondition: the approval is older than the horizon');
            // inside the RI cascade current_user is the child's owner (dms_owner); session_user is still dms_app
            $this->appTriggerRefuses(
                "select set_config('dms.retention_horizon', to_char(now() - interval '100 days', 'YYYY-MM-DD HH24:MI:SS'), true); delete from distribution_requests where id = '{$request->id}'",
                'cascade into request_approvals'
            );
            $this->assertSame(1, (int) $owner->selectOne('select count(*) c from request_approvals where id = ?', [$approval])->c);

            // leave no rows behind (other PG tests count requests): owner retention path, child first
            $owner->transaction(function () use ($owner, $request, $approval, $approver) {
                $owner->selectOne("select set_config('dms.retention_horizon', to_char(now() - interval '100 days', 'YYYY-MM-DD HH24:MI:SS'), true)");
                $owner->delete('delete from request_approvals where id = ?', [$approval]);
                $owner->delete('delete from distribution_requests where id = ?', [$request->id]);
                $owner->delete('delete from users where id in (?, ?)', [$approver, $request->requester_user_id]);
            });
        });
    }

    public function test_least_privilege_decisions(): void
    {
        $owner = DB::connection('pgsql_owner');
        $has = fn (string $table, string $privilege) => (bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_app', $table, $privilege])->p;

        // field_devices: T-073 review F6 caps device rows per user by deleting the oldest NOT revoked rows; revoked rows stay.
        $this->assertTrue($has('field_devices', 'DELETE'), 'field_devices DELETE (device cap, T-073 F6)');
        foreach (['trip_assignment_history', 'users', 'request_warnings', 'erp_sync_runs', 'erp_sync_failures'] as $table) {
            $this->assertFalse($has($table, 'DELETE'), "{$table} DELETE");
        }
        foreach (['SELECT', 'UPDATE', 'DELETE'] as $privilege) {
            $this->assertFalse($has('data_migration_log', $privilege), "data_migration_log {$privilege}: rollback commands run as dms_owner");
        }
        $this->assertTrue($has('request_warnings', 'SELECT') && $has('request_warnings', 'INSERT') && $has('request_warnings', 'UPDATE'));
        $this->assertTrue($has('personal_access_tokens', 'DELETE') && $has('sessions', 'DELETE'), 'T-038 F6: logout and prune');
        $this->assertTrue($has('audit_logs', 'INSERT'));
        // S3 security review F1: T-064 document removal deletes vehicle_attachments as dms_app; nothing else on it widened
        $this->assertTrue($has('vehicle_attachments', 'SELECT') && $has('vehicle_attachments', 'INSERT') && $has('vehicle_attachments', 'UPDATE') && $has('vehicle_attachments', 'DELETE'), 'vehicle_attachments: SIUD');
        $this->assertTrue($has('crew_members', 'UPDATE'), 'T-047: crew PII is written by the application');
        // T-053: secrets are consumed by DELETE, never updated; setup mode closure is insert-only; dms_readonly reads neither
        $this->assertTrue($has('pending_credentials', 'SELECT') && $has('pending_credentials', 'INSERT') && $has('pending_credentials', 'DELETE'), 'pending_credentials: consumed by DELETE');
        $this->assertFalse($has('pending_credentials', 'UPDATE'), 'pending_credentials: no UPDATE');
        $this->assertTrue($has('setup_mode_closures', 'SELECT') && $has('setup_mode_closures', 'INSERT'));
        $this->assertFalse($has('setup_mode_closures', 'UPDATE') || $has('setup_mode_closures', 'DELETE'), 'setup_mode_closures: insert-only');
        $this->assertTrue($has('crew_leaves', 'DELETE'), 'T-065: a leave is removed with DELETE /crew/{id}/leaves/{leaveId}');
        foreach (['pending_credentials', 'setup_mode_closures'] as $table) {
            $this->assertFalse((bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_readonly', $table, 'SELECT'])->p, "dms_readonly {$table}");
        }
    }

    public function test_readonly_readable_columns_are_exactly_the_pinned_allowlist(): void
    {
        $owner = DB::connection('pgsql_owner');
        $rows = $owner->select("select table_name, column_name from information_schema.column_privileges where grantee = 'dms_readonly' and table_schema = 'public' and privilege_type = 'SELECT' group by 1, 2");
        $actual = array_map(fn ($r) => "{$r->table_name}.{$r->column_name}", $rows);
        sort($actual);
        $expected = array_values(array_filter(array_map('trim', explode("\n", (string) file_get_contents(base_path('tests/Fixtures/dms_readonly_columns.txt'))))));
        sort($expected);
        // a change to the readable columns must be a visible diff of the fixture (product owner decision 2026-12-14, review F3)
        $this->assertSame($expected, $actual, 'dms_readonly privileges differ from tests/Fixtures/dms_readonly_columns.txt');

        $column = fn (string $table, string $col) => (bool) $owner->selectOne('select has_column_privilege(?, ?, ?, ?) p', ['dms_readonly', $table, $col, 'SELECT'])->p;
        foreach ([
            ['users', 'password'], ['users', 'name'], ['users', 'email'], ['users', 'phone'], ['crew_members', 'name'], ['crew_members', 'phone'],
            ['crew_members', 'license_no'], ['crew_members', 'id_number'], ['distribution_requests', 'requester_name'], ['distribution_requests', 'requester_contact'],
            ['distribution_requests', 'erp_snapshot'], ['locations', 'address'], ['locations', 'contact_phone'], ['request_locations', 'contact_name'],
            ['request_attachments', 'file_path'], ['request_attachments', 'original_name'], ['vehicle_attachments', 'file_path'],
            ['request_approvals', 'note'], ['field_events', 'payload'], ['audit_logs', 'before'], ['erp_connections', 'secret'],
        ] as [$table, $col]) {
            $this->assertFalse($column($table, $col), "dms_readonly must not read {$table}.{$col}");
        }
        foreach ([['field_events', 'type'], ['audit_logs', 'action'], ['distribution_requests', 'status'], ['crew_members', 'id']] as [$table, $col]) {
            $this->assertTrue($column($table, $col), "dms_readonly reads {$table}.{$col}");
        }
        foreach ($this->tables() as $table) {
            $this->assertFalse((bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_readonly', $table, 'SELECT'])->p, "{$table}: only column grants, never table-wide SELECT");
            foreach (['INSERT', 'UPDATE', 'DELETE', 'TRUNCATE'] as $privilege) {
                $this->assertFalse((bool) $owner->selectOne('select has_table_privilege(?, ?, ?) p', ['dms_readonly', $table, $privilege])->p, "{$table} {$privilege}");
            }
        }
    }

    public function test_readonly_allowlist_is_closed_by_default_for_a_new_column(): void
    {
        $owner = DB::connection('pgsql_owner');
        try {
            $owner->unprepared('alter table users add column zz_probe text');
            $this->applyGrants();
            $this->assertFalse((bool) $owner->selectOne("select has_column_privilege('dms_readonly', 'users', 'zz_probe', 'SELECT') p")->p, 'a new column is not readable until it is allowlisted');
            $this->assertTrue((bool) $owner->selectOne("select has_column_privilege('dms_readonly', 'users', 'id', 'SELECT') p")->p);
        } finally {
            $owner->unprepared('alter table users drop column if exists zz_probe');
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
