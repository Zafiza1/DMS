<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\PgTestCase;

/** T-045: PostgreSQL-only parts of migration 019 (column types, named CHECKs, partial unique, FK rules, down guard). */
#[Group('pgsql')]
#[Group('pg-owner')]
class RoleTablesPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function change(array $override = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'target_user_id' => User::factory()->create()->id, 'requested_by' => User::factory()->create()->id,
            'change_type' => 'roles', 'reason' => 'x', 'requires_confirmation' => false, 'expires_at' => now()->addDay(),
        ], $override);
    }

    /** Runs the insert in a savepoint so the aborted statement does not poison the test transaction. */
    private function assertSqlState(string $state, callable $statement, string $message): void
    {
        try {
            DB::transaction($statement);
            $this->fail($message);
        } catch (QueryException $e) {
            $this->assertSame($state, $e->errorInfo[0] ?? null, $e->getMessage());
        }
    }

    public function test_column_types_match_the_schema_doc(): void
    {
        $columns = fn (string $table) => collect(DB::select(
            "select column_name, data_type, character_maximum_length l, is_nullable n, column_default d
             from information_schema.columns where table_schema = 'public' and table_name = ?", [$table]
        ))->keyBy('column_name');

        $rcr = $columns('role_change_requests');
        $this->assertSame('uuid', $rcr['id']->data_type);
        $this->assertSame('uuid', $rcr['target_user_id']->data_type);
        $this->assertSame('json', $rcr['add_roles']->data_type);
        $this->assertSame('json', $rcr['payload']->data_type);
        $this->assertSame('YES', $rcr['payload']->n);
        $this->assertSame(12, (int) $rcr['change_type']->l);
        $this->assertSame(10, (int) $rcr['status']->l);
        $this->assertSame(255, (int) $rcr['reason']->l);
        $this->assertSame('boolean', $rcr['requires_confirmation']->data_type);
        $this->assertSame('NO', $rcr['expires_at']->n);
        $this->assertSame('YES', $rcr['decided_by']->n);

        $roles = $columns('roles');
        $this->assertSame(6, (int) $roles['channel']->l);
        $this->assertSame('NO', $roles['channel']->n);
        $this->assertStringContainsString("'web'", $roles['channel']->d);
        $this->assertSame('YES', $roles['retired_at']->n);

        $batches = $columns('role_migration_batches');
        $this->assertSame(60, (int) $batches['label']->l);
        $this->assertSame(12, (int) $batches['status']->l);
        $this->assertSame('text', $batches['notes']->data_type);

        $this->assertSame('uuid', $columns('user_role')['granted_by']->data_type);
        $this->assertSame('boolean', $columns('user_status_snapshots')['was_active']->data_type);
    }

    public function test_named_checks_exist_and_reject_with_23514(): void
    {
        $names = collect(DB::select("select conname from pg_constraint where contype = 'c' and conrelid in ('role_change_requests'::regclass, 'role_migration_batches'::regclass, 'roles'::regclass)"))->pluck('conname')->all();
        foreach ([
            'role_change_requests_change_type_check', 'role_change_requests_status_check', 'role_change_requests_not_self_check',
            'role_change_requests_confirmer_not_requester_check', 'role_change_requests_confirmer_not_target_check',
            'role_change_requests_confirmation_needed_check', 'role_change_requests_cancel_by_requester_check', 'role_migration_batches_applied_status_check', 'role_migration_batches_status_check',
            'role_migration_batches_signoff_before_apply_check', 'roles_channel_check',
        ] as $name) {
            $this->assertContains($name, $names);
        }

        $user = User::factory()->create();
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['change_type' => 'password'])), 'change_type');
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['status' => 'approved'])), 'status');
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['target_user_id' => $user->id, 'requested_by' => $user->id])), 'self change');
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['requires_confirmation' => true, 'status' => 'applied'])), 'applied without confirmer');
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['status' => 'applied', 'decided_by' => $user->id, 'requested_by' => $user->id])), 'requester confirms');
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['status' => 'applied', 'decided_by' => $user->id, 'target_user_id' => $user->id])), 'target confirms');
        $this->assertSqlState('23514', fn () => DB::table('role_change_requests')->insert($this->change(['status' => 'cancelled', 'decided_by' => $user->id])), 'third party cancels');
        $this->assertSqlState('23514', fn () => DB::table('role_migration_batches')->insert(['id' => (string) Str::uuid(), 'label' => 'b3', 'status' => 'applied']), 'applied status without applied_at');
        $this->assertSqlState('23514', fn () => DB::table('role_migration_batches')->insert(['id' => (string) Str::uuid(), 'label' => 'b1', 'status' => 'done']), 'batch status');
        $this->assertSqlState('23514', fn () => DB::table('role_migration_batches')->insert(['id' => (string) Str::uuid(), 'label' => 'b2', 'applied_at' => now()]), 'applied without sign-offs');
        $this->assertSqlState('23514', fn () => DB::table('roles')->insert(['id' => (string) Str::uuid(), 'code' => 'x', 'name' => 'x', 'channel' => 'mobile']), 'channel');
    }

    public function test_one_pending_change_per_user_is_a_partial_unique_index(): void
    {
        $definition = DB::selectOne("select indexdef from pg_indexes where schemaname = 'public' and indexname = 'uq_rcr_one_pending_per_user'")->indexdef ?? '';
        $this->assertStringContainsString('UNIQUE', $definition);
        $this->assertStringContainsString("status)::text = 'pending'", $definition);

        $target = User::factory()->create()->id;
        DB::table('role_change_requests')->insert($this->change(['target_user_id' => $target]));
        DB::table('role_change_requests')->insert($this->change(['target_user_id' => $target, 'status' => 'rejected']));
        $this->assertSqlState('23505', fn () => DB::table('role_change_requests')->insert($this->change(['target_user_id' => $target])), 'second pending');
    }

    public function test_database_defaults_apply_without_the_model(): void
    {
        $row = $this->change();
        DB::table('role_change_requests')->insert($row);
        $stored = DB::table('role_change_requests')->where('id', $row['id'])->first();
        $this->assertSame('pending', $stored->status);
        $this->assertSame([], json_decode($stored->add_roles, true));
        $this->assertNotNull($stored->created_at);

        $id = (string) Str::uuid();
        DB::table('role_migration_batches')->insert(['id' => $id, 'label' => 'defaults']);
        $batch = DB::table('role_migration_batches')->where('id', $id)->first();
        $this->assertSame('taken', $batch->status);
        $this->assertNotNull($batch->taken_at);

        $roleId = (string) Str::uuid();
        DB::table('roles')->insert(['id' => $roleId, 'code' => 'def-role', 'name' => 'x']);
        $this->assertSame('web', DB::table('roles')->where('id', $roleId)->value('channel'));
    }

    public function test_foreign_key_delete_rules_are_restrict(): void
    {
        $rules = collect(DB::select(
            "select kcu.table_name t, kcu.column_name c, rc.delete_rule r from information_schema.referential_constraints rc
             join information_schema.key_column_usage kcu on kcu.constraint_name = rc.constraint_name and kcu.constraint_schema = rc.constraint_schema
             where kcu.table_name in ('role_change_requests','role_migration_batches','user_role_snapshots','user_status_snapshots','role_permission_snapshots')
                or (kcu.table_name = 'user_role' and kcu.column_name in ('granted_by','role_change_request_id'))"
        ));
        $this->assertSame(16, $rules->count());
        foreach ($rules as $rule) {
            $this->assertSame('RESTRICT', $rule->r, "{$rule->t}.{$rule->c}");
        }

        // Behaviour: a user who requested a change cannot be deleted (23503).
        $row = $this->change();
        DB::table('role_change_requests')->insert($row);
        $this->assertSqlState('23503', fn () => DB::table('users')->where('id', $row['requested_by'])->delete(), 'requester deleted');
        $this->assertSqlState('23503', fn () => DB::table('users')->where('id', $row['target_user_id'])->delete(), 'target deleted');
    }

    public function test_user_role_cascade_became_restrict_in_021(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['code' => 'restrict-role', 'name' => 'x']);
        $user->roles()->attach($role->id);
        $this->assertSqlState('23503', fn () => DB::table('users')->where('id', $user->id)->delete(), 'a user with a grant must not be deletable');
        $this->assertSame(1, DB::table('user_role')->where('role_id', $role->id)->count());
    }

    public function test_down_refuses_with_data_and_changes_nothing(): void
    {
        $migration = require database_path('migrations/2026_12_05_190000_019_create_role_tables.php');
        DB::table('role_change_requests')->insert($this->change());

        try {
            $migration->down();
            $this->fail('down() must refuse while change requests exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('role_change_requests', $e->getMessage());
        }
        $this->assertTrue(Schema::hasTable('role_change_requests'));
        $this->assertTrue(Schema::hasColumn('roles', 'channel'));
        $this->assertSame(1, DB::table('role_change_requests')->count());
    }
}
