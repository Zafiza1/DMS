<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ProtectedRows;
use Tests\TestCase;

/** T-046 (S7-02, S7-07): attribution foreign keys are RESTRICT, and migration 021 down() restores the old actions and drops the triggers. */
#[Group('pg-owner')]
class AttributionFkTest extends TestCase
{
    use ProtectedRows, RefreshDatabase;

    /** @return array<int, array{0:string,1:string,2:string,3:string}> table, column, referenced table, action (restrict|cascade|set null|no action) */
    private function foreignKeys(): array
    {
        $rows = [];
        if (DB::getDriverName() === 'pgsql') {
            foreach (DB::select(
                "select c.conrelid::regclass::text t, a.attname col, c.confrelid::regclass::text ref, c.confdeltype d
                 from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
                 where c.contype = 'f' and c.connamespace = 'public'::regnamespace"
            ) as $r) {
                $rows[] = [$r->t, $r->col, $r->ref, ['a' => 'no action', 'r' => 'restrict', 'c' => 'cascade', 'n' => 'set null'][$r->d]];
            }

            return $rows;
        }
        foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%'") as $t) {
            foreach (DB::select("PRAGMA foreign_key_list(\"{$t->name}\")") as $fk) {
                $rows[] = [$t->name, $fk->from, $fk->table, strtolower($fk->on_delete)];
            }
        }

        return $rows;
    }

    private function action(string $table, string $column): ?string
    {
        foreach ($this->foreignKeys() as [$t, $c, , $action]) {
            if ($t === $table && $c === $column) {
                return $action;
            }
        }

        return null;
    }

    public function test_no_foreign_key_to_users_is_set_null_or_cascade_except_field_devices(): void
    {
        $offenders = [];
        foreach ($this->foreignKeys() as [$table, $column, $ref, $action]) {
            if ($ref === 'users' && in_array($action, ['set null', 'cascade'], true) && "{$table}.{$column}" !== 'field_devices.user_id') {
                $offenders[] = "{$table}.{$column} {$action}";
            }
        }
        $this->assertSame([], $offenders);
        $this->assertSame('cascade', $this->action('field_devices', 'user_id'));
    }

    public function test_deleting_a_user_referenced_by_audit_logs_fails(): void
    {
        $user = User::factory()->create();
        DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'actor_user_id' => $user->id, 'action' => 'a.b', 'entity_type' => 't', 'created_at' => now()]);

        try {
            DB::transaction(fn () => DB::table('users')->where('id', $user->id)->delete());
            $this->fail('user deletion must be refused');
        } catch (QueryException $e) {
            $this->assertStringContainsStringIgnoringCase(DB::getDriverName() === 'pgsql' ? 'audit_logs' : 'foreign key', $e->getMessage());
        }
        $this->assertSame(1, DB::table('users')->where('id', $user->id)->count());
    }

    public function test_the_021_decisions(): void
    {
        $this->assertSame('set null', $this->action('erp_sync_cursors', 'owner_run_id'));
        foreach ([
            ['erp_sync_run_items', 'run_id'], ['erp_sync_run_items', 'distribution_request_id'], ['trip_assignment_history', 'trip_id'],
            ['user_role', 'role_id'], ['role_permission', 'role_id'], ['trip_checklists', 'field_event_id'], ['trip_check_ins', 'field_event_id'],
            ['audit_logs', 'actor_user_id'], ['crew_members', 'user_id'], ['vehicle_attachments', 'uploaded_by'], ['user_role', 'user_id'],
        ] as [$table, $column]) {
            $this->assertSame('restrict', $this->action($table, $column), "{$table}.{$column}");
        }
    }

    public function test_field_event_foreign_keys_refuse_an_unknown_event(): void
    {
        $this->expectException(QueryException::class);
        DB::transaction(fn () => $this->tripChecklist(['field_event_id' => (string) Str::uuid()]));
    }

    /**
     * T-046 QA F3: exact number of `dms_%` triggers. After 021 and 027 (T-053), SQLite 46 = 13 append-only x (update,
     * delete) + 8 guarded update + 7 guarded delete (field_devices has none) + roles update/delete + user_role insert
     * + trips delete + pending_credentials update. PostgreSQL 68 = the same 46 + 22 TRUNCATE triggers (13 append-only,
     * 8 guarded, roles). A new protected table must change this number, the lists in ProtectedRows and the matrix in
     * DATABASE-SCHEMA 18.1.
     */
    private function expectedTriggerCount(): int
    {
        return DB::getDriverName() === 'pgsql' ? 68 : 46;
    }

    public function test_the_tables_with_an_update_guard_are_exactly_the_protected_lists(): void
    {
        $names = DB::getDriverName() === 'pgsql'
            ? array_column(DB::select("select tgname n from pg_trigger where not tgisinternal and tgname like 'dms\_%\_update'"), 'n')
            : array_column(DB::select("select name n from sqlite_master where type = 'trigger' and name like 'dms\_%\_update' escape '\'"), 'n');
        $actual = array_map(fn ($n) => substr($n, 4, -7), $names);
        $expected = array_merge(self::appendOnlyTables(), self::guardedTables(), self::noUpdateTables());
        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);
    }

    public function test_down_restores(): void
    {
        $migration = require database_path('migrations/2026_12_05_210000_021_harden_attribution_and_append_only.php');
        $protect = require database_path('migrations/2026_12_05_270000_027_protect_role_admin_tables.php'); // rolls back first, runs last
        $triggers = fn () => DB::getDriverName() === 'pgsql'
            ? (int) DB::selectOne("select count(*) c from pg_trigger where not tgisinternal and tgname like 'dms\\_%'")->c
            : (int) DB::selectOne("select count(*) c from sqlite_master where type = 'trigger' and name like 'dms\\_%' escape '\\'")->c;

        $this->assertSame($this->expectedTriggerCount(), $triggers());

        $protect->down();
        $this->assertSame(43 + ($this->expectedTriggerCount() === 68 ? 21 : 0), $triggers(), '027 down removes only its own triggers');
        $migration->down();
        $this->assertSame(0, $triggers());
        $this->assertSame('set null', $this->action('audit_logs', 'actor_user_id'));
        $this->assertSame('set null', $this->action('crew_members', 'user_id'));
        $this->assertSame('set null', $this->action('vehicle_attachments', 'uploaded_by'));
        $this->assertSame('cascade', $this->action('user_role', 'user_id'));
        $this->assertSame('cascade', $this->action('user_role', 'role_id'));
        $this->assertSame('cascade', $this->action('role_permission', 'role_id'));
        $this->assertSame('cascade', $this->action('erp_sync_run_items', 'run_id'));
        $this->assertSame('set null', $this->action('erp_sync_run_items', 'distribution_request_id'));
        $this->assertSame('cascade', $this->action('trip_assignment_history', 'trip_id'));
        $this->assertNull($this->action('trip_checklists', 'field_event_id'));
        $this->assertNull($this->action('trip_check_ins', 'field_event_id'));
        // the tables are writable again, which is what 018b/019 `down()` and old code expected
        DB::table('audit_logs')->insert(['id' => (string) Str::uuid(), 'action' => 'x.y', 'entity_type' => 't', 'created_at' => now()]);
        DB::table('audit_logs')->delete();

        $migration->up();
        $this->assertSame(43 + ($this->expectedTriggerCount() === 68 ? 21 : 0), $triggers());
        $protect->up();
        $this->assertSame($this->expectedTriggerCount(), $triggers());
        $this->assertSame('restrict', $this->action('audit_logs', 'actor_user_id'));
        $this->assertSame('restrict', $this->action('trip_checklists', 'field_event_id'));
    }
}
