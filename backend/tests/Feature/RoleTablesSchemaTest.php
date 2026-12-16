<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Identity\Models\RoleMigrationBatch;
use App\Domain\Identity\Models\RolePermissionSnapshot;
use App\Domain\Identity\Models\UserRoleSnapshot;
use App\Domain\Identity\Models\UserStatusSnapshot;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\SuspendsHardening;
use Tests\TestCase;

/** T-045: migration 019, role model tables (DATABASE-SCHEMA section 10), both engines. */
#[Group('pg-owner')]
class RoleTablesSchemaTest extends TestCase
{
    use RefreshDatabase, SuspendsHardening;

    private function migration(): object
    {
        // Migration 026 (pending_credentials, T-053) references role_change_requests: it is rolled back before 019, as in a real rollback.
        Schema::dropIfExists('pending_credentials');

        return require database_path('migrations/2026_12_05_190000_019_create_role_tables.php');
    }

    private function role(?string $code = null): Role
    {
        $code ??= 'r'.Str::random(8);

        return Role::create(['code' => $code, 'name' => $code]);
    }

    private function rcr(array $override = []): array
    {
        $a = User::factory()->create();
        $b = User::factory()->create();

        return array_merge([
            'id' => (string) Str::uuid(), 'target_user_id' => $a->id, 'requested_by' => $b->id,
            'add_roles' => '[]', 'remove_roles' => '[]', 'change_type' => 'roles', 'reason' => 'x',
            'requires_confirmation' => false, 'status' => 'pending', 'expires_at' => now()->addDay(),
        ], $override);
    }

    /** @param  callable  $insert  runs inside a savepoint so the failing statement leaves the connection usable */
    private function assertRejected(callable $insert, string $message, ?string $because = null): QueryException
    {
        try {
            DB::transaction($insert);
        } catch (QueryException $e) {
            if ($because !== null) {
                // Name of the CHECK, or 'foreign key': the failure must be the intended rule, not some other error.
                $this->assertStringContainsStringIgnoringCase($because, $e->getMessage(), $message);
            }
            $this->addToAssertionCount(1);

            return $e;
        }
        $this->fail($message);
    }

    public function test_fk_enforcement_is_on_for_the_delete_rule_tests(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        }
        $this->assertTrue(true);
    }

    public function test_roles_get_channel_and_retired_at_with_safe_defaults_and_existing_rows_survive(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        $migration = $this->migration();
        $user = User::factory()->create();
        $migration->down();

        // Data that exists before 019 (old role, old grant).
        $roleId = (string) Str::uuid();
        DB::table('roles')->insert(['id' => $roleId, 'code' => 'planner', 'name' => 'Planner', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $roleId]);

        $migration->up();

        $role = Role::findOrFail($roleId);
        $this->assertSame('planner', $role->code);
        $this->assertSame('web', $role->channel);
        $this->assertNull($role->retired_at);
        $this->assertFalse($role->isRetired());
        $this->assertSame([$roleId], $user->roles()->pluck('roles.id')->all());
        $pivot = $user->roles()->first()->pivot;
        $this->assertNull($pivot->granted_at);
        $this->assertNull($pivot->granted_by);
        $this->assertNull($pivot->role_change_request_id);
    }

    public function test_channel_check_rejects_unknown_values_and_accepts_the_three_known(): void
    {
        foreach (['web', 'field', 'none'] as $channel) {
            $this->assertSame($channel, Role::create(['code' => "c-$channel", 'name' => $channel, 'channel' => $channel])->fresh()->channel);
        }
        $this->assertRejected(fn () => DB::table('roles')->insert([
            'id' => (string) Str::uuid(), 'code' => 'bad-channel', 'name' => 'x', 'channel' => 'mobile', 'created_at' => now(), 'updated_at' => now(),
        ]), 'channel accepted an unknown value', 'check constraint');
    }

    public function test_retired_role_is_flagged_by_retired_at(): void
    {
        $role = Role::create(['code' => 'old', 'name' => 'Old', 'channel' => 'none', 'retired_at' => now()])->fresh();
        $this->assertTrue($role->isRetired());
        $this->assertSame('none', $role->channel);
    }

    public function test_change_type_check(): void
    {
        foreach (['roles', 'credentials', 'deactivate'] as $type) {
            DB::table('role_change_requests')->insert($this->rcr(['change_type' => $type]));
        }
        $this->assertSame(3, DB::table('role_change_requests')->count());

        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr(['change_type' => 'password'])), 'change_type accepted an unknown value', 'role_change_requests_change_type_check');
    }

    public function test_status_check_and_defaults(): void
    {
        foreach (['applied', 'rejected', 'cancelled', 'expired'] as $status) {
            DB::table('role_change_requests')->insert($this->rcr(['status' => $status]));
        }
        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr(['status' => 'approved'])), 'status accepted an unknown value', 'role_change_requests_status_check');

        // Raw insert without the optional columns: defaults apply.
        $row = $this->rcr();
        unset($row['status'], $row['add_roles'], $row['remove_roles']);
        DB::table('role_change_requests')->insert($row);
        $stored = DB::table('role_change_requests')->where('id', $row['id'])->first();
        $this->assertSame('pending', $stored->status);
        $this->assertSame([], json_decode($stored->add_roles, true));
        $this->assertSame([], json_decode($stored->remove_roles, true));
        $this->assertNotNull($stored->created_at);
        $this->assertNull($stored->payload);
        $this->assertNull($stored->decided_by);
    }

    public function test_nobody_changes_their_own_roles(): void
    {
        $user = User::factory()->create();
        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr(['target_user_id' => $user->id, 'requested_by' => $user->id])), 'requester = target accepted (SOD_OWN_ROLE)', 'role_change_requests_not_self_check');
    }

    public function test_confirmer_is_neither_requester_nor_target_unless_cancelled(): void
    {
        $target = User::factory()->create();
        $requester = User::factory()->create();
        $other = User::factory()->create();
        $base = ['target_user_id' => $target->id, 'requested_by' => $requester->id];

        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr($base + ['status' => 'applied', 'decided_by' => $requester->id])), 'requester confirmed own change', 'role_change_requests_confirmer_not_requester_check');
        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr($base + ['status' => 'rejected', 'decided_by' => $target->id])), 'target decided own change', 'role_change_requests_confirmer_not_target_check');

        // The requester may cancel their own request; a third party may confirm.
        DB::table('role_change_requests')->insert($this->rcr($base + ['status' => 'cancelled', 'decided_by' => $requester->id]));
        DB::table('role_change_requests')->insert($this->rcr($base + ['status' => 'applied', 'decided_by' => $other->id]));
        $this->assertSame(2, DB::table('role_change_requests')->count());
    }

    public function test_change_needing_confirmation_cannot_be_applied_without_a_confirmer(): void
    {
        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr(['requires_confirmation' => true, 'status' => 'applied'])), 'applied without confirmer', 'role_change_requests_confirmation_needed_check');

        DB::table('role_change_requests')->insert($this->rcr(['requires_confirmation' => true, 'status' => 'pending']));
        DB::table('role_change_requests')->insert($this->rcr(['requires_confirmation' => true, 'status' => 'applied', 'decided_by' => User::factory()->create()->id]));
        // Immediate change (no confirmation needed) is stored applied straight away.
        DB::table('role_change_requests')->insert($this->rcr(['requires_confirmation' => false, 'status' => 'applied']));
        $this->assertSame(3, DB::table('role_change_requests')->count());
    }

    public function test_only_one_pending_change_per_user(): void
    {
        $target = User::factory()->create();
        RoleChangeRequest::factory()->create(['target_user_id' => $target->id]);

        // Final states do not count; another target is unaffected.
        RoleChangeRequest::factory()->create(['target_user_id' => $target->id, 'status' => 'rejected']);
        RoleChangeRequest::factory()->create(['target_user_id' => $target->id, 'status' => 'expired']);
        RoleChangeRequest::factory()->create();

        $e = $this->assertRejected(fn () => RoleChangeRequest::factory()->create(['target_user_id' => $target->id]), 'second pending change accepted');
        $this->assertInstanceOf(UniqueConstraintViolationException::class, $e);
    }

    public function test_change_request_model_round_trips_json_and_relations(): void
    {
        $change = RoleChangeRequest::factory()->needsConfirmation()->create([
            'add_roles' => ['manager'], 'remove_roles' => ['supervisor'], 'payload' => ['reason_code' => 'left_company'],
        ])->fresh();

        $this->assertSame(['manager'], $change->add_roles);
        $this->assertSame(['supervisor'], $change->remove_roles);
        $this->assertSame(['reason_code' => 'left_company'], $change->payload);
        $this->assertTrue($change->requires_confirmation);
        $this->assertSame(RoleChangeRequest::STATUS_PENDING, $change->status);
        $this->assertNotNull($change->target->id);
        $this->assertNotSame($change->target->id, $change->requester->id);
        $this->assertNull($change->decider);
        $this->assertTrue($change->expires_at->isFuture());
    }

    public function test_change_request_user_fks_are_restrict(): void
    {
        $change = RoleChangeRequest::factory()->confirmed()->create();
        foreach (['target_user_id', 'requested_by', 'decided_by'] as $column) {
            $id = $change->{$column};
            $this->assertRejected(fn () => DB::table('users')->where('id', $id)->delete(), "deleting a user referenced by $column must be refused", 'foreign key');
            $this->assertSame(1, DB::table('users')->where('id', $id)->count());
        }
    }

    public function test_change_request_indexes_exist(): void
    {
        $indexes = collect(Schema::getIndexes('role_change_requests'))->map(fn ($i) => implode(',', $i['columns']))->all();
        $this->assertContains('status,expires_at', $indexes);
        $this->assertContains('target_user_id,created_at', $indexes);
        $this->assertContains('target_user_id', $indexes); // the partial unique
    }

    public function test_user_role_grant_columns_and_their_delete_rules(): void
    {
        $user = User::factory()->create();
        $granter = User::factory()->create();
        $role = $this->role();
        $change = RoleChangeRequest::factory()->create(['target_user_id' => $user->id, 'requested_by' => $granter->id]);

        $user->roles()->attach($role->id, ['granted_at' => now(), 'granted_by' => $granter->id, 'role_change_request_id' => $change->id]);

        $pivot = $role->users()->first()->pivot;
        $this->assertNotNull($pivot->granted_at);
        $this->assertSame($granter->id, $pivot->granted_by);
        $this->assertSame($change->id, $pivot->role_change_request_id);

        $this->assertRejected(fn () => DB::table('users')->where('id', $granter->id)->delete(), 'granter deletion must be refused', 'foreign key');
        $this->assertRejected(fn () => DB::table('role_change_requests')->where('id', $change->id)->delete(), 'change request deletion must be refused', 'not allowed');
        $this->assertSame(1, DB::table('user_role')->count());

        // T-046 (021): the old CASCADE on the user is RESTRICT now: a user with a plain grant cannot be deleted either.
        DB::table('user_role')->where('user_id', $user->id)->delete();
        $plain = User::factory()->create();
        $plain->roles()->attach($role->id);
        $this->assertSame(1, DB::table('user_role')->count());
        $this->assertRejected(fn () => DB::table('users')->where('id', $plain->id)->delete(), 'a user with a grant must not be deletable', 'foreign key');
        $this->assertSame(1, DB::table('user_role')->count());
    }

    public function test_batch_status_check(): void
    {
        foreach (['taken', 'applied', 'rolled_back', 'closed'] as $i => $status) {
            $status === 'applied'
                ? RoleMigrationBatch::factory()->applied()->create(['label' => "b$i"])
                : RoleMigrationBatch::factory()->create(['label' => "b$i", 'status' => $status]);
        }
        $this->assertSame(4, RoleMigrationBatch::count());

        $this->assertRejected(fn () => RoleMigrationBatch::factory()->create(['status' => 'done']), 'batch status accepted an unknown value', 'role_migration_batches_status_check');
    }

    public function test_batch_defaults_and_unique_label(): void
    {
        $id = (string) Str::uuid();
        DB::table('role_migration_batches')->insert(['id' => $id, 'label' => 'cr-0001-cutover']);
        $row = DB::table('role_migration_batches')->where('id', $id)->first();
        $this->assertSame('taken', $row->status);
        $this->assertNotNull($row->taken_at);
        $this->assertNull($row->applied_at);
        $this->assertNull($row->signed_off_by_manager);

        $e = $this->assertRejected(fn () => RoleMigrationBatch::factory()->create(['label' => 'cr-0001-cutover']), 'duplicate label accepted');
        $this->assertInstanceOf(UniqueConstraintViolationException::class, $e);
    }

    public function test_batch_cannot_be_applied_without_both_sign_offs(): void
    {
        $manager = User::factory()->create();
        $superAdmin = User::factory()->create();

        $this->assertRejected(fn () => RoleMigrationBatch::factory()->create(['applied_at' => now()]), 'applied with no sign-off', 'role_migration_batches_signoff_before_apply_check');
        $this->assertRejected(fn () => RoleMigrationBatch::factory()->create(['applied_at' => now(), 'signed_off_by_manager' => $manager->id]), 'applied with manager sign-off only', 'role_migration_batches_signoff_before_apply_check');
        $this->assertRejected(fn () => RoleMigrationBatch::factory()->create(['applied_at' => now(), 'signed_off_by_super_admin' => $superAdmin->id]), 'applied with super admin sign-off only', 'role_migration_batches_signoff_before_apply_check');

        RoleMigrationBatch::factory()->create(['signed_off_by_manager' => $manager->id]); // partial sign-off, not applied: allowed
        $batch = RoleMigrationBatch::factory()->applied()->create()->fresh();
        $this->assertNotNull($batch->applied_at);
        $this->assertSame(RoleMigrationBatch::STATUS_APPLIED, $batch->status);

        // The same CHECK holds for UPDATE.
        $open = RoleMigrationBatch::factory()->create();
        $this->assertRejected(fn () => DB::table('role_migration_batches')->where('id', $open->id)->update(['applied_at' => now()]), 'update to applied without sign-offs', 'role_migration_batches_signoff_before_apply_check');
    }

    public function test_batch_user_fks_are_restrict(): void
    {
        $batch = RoleMigrationBatch::factory()->applied()->create(['taken_by' => User::factory()->create()->id]);
        foreach (['taken_by', 'signed_off_by_manager', 'signed_off_by_super_admin'] as $column) {
            $id = $batch->{$column};
            $this->assertRejected(fn () => DB::table('users')->where('id', $id)->delete(), "deleting a user referenced by $column must be refused", 'foreign key');
        }
    }

    public function test_snapshot_tables_exist(): void
    {
        $expected = [
            'user_role_snapshots' => ['batch_id', 'user_id', 'role_id'],
            'user_status_snapshots' => ['batch_id', 'user_id', 'was_active'],
            'role_permission_snapshots' => ['batch_id', 'role_id', 'permission_id'],
            'role_migration_batches' => ['id', 'label', 'taken_at', 'taken_by', 'signed_off_by_manager', 'signed_off_by_super_admin', 'signed_off_at', 'applied_at', 'status', 'notes'],
        ];
        foreach ($expected as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), $table);
            $this->assertEqualsCanonicalizing($columns, Schema::getColumnListing($table), $table);
        }
    }

    public function test_snapshot_models_store_rows_and_primary_keys_are_composite(): void
    {
        $batch = RoleMigrationBatch::factory()->create();
        $user = User::factory()->create();
        $role = $this->role();
        $permission = Permission::create(['code' => 'p.test', 'description' => 'x']);

        UserRoleSnapshot::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        UserStatusSnapshot::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'was_active' => true]);
        RolePermissionSnapshot::create(['batch_id' => $batch->id, 'role_id' => $role->id, 'permission_id' => $permission->id]);

        $this->assertCount(1, $batch->userRoles);
        $this->assertCount(1, $batch->rolePermissions);
        $this->assertTrue($batch->userStatuses->first()->was_active);

        foreach ([
            fn () => UserRoleSnapshot::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'role_id' => $role->id]),
            fn () => UserStatusSnapshot::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'was_active' => false]),
            fn () => RolePermissionSnapshot::create(['batch_id' => $batch->id, 'role_id' => $role->id, 'permission_id' => $permission->id]),
        ] as $duplicate) {
            $e = $this->assertRejected($duplicate, 'duplicate snapshot row accepted');
            $this->assertInstanceOf(UniqueConstraintViolationException::class, $e);
        }
    }

    public function test_snapshot_fks_are_restrict_not_cascade(): void
    {
        $batch = RoleMigrationBatch::factory()->create();
        $user = User::factory()->create();
        $role = $this->role();
        $permission = Permission::create(['code' => 'p.test', 'description' => 'x']);
        UserRoleSnapshot::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        UserStatusSnapshot::create(['batch_id' => $batch->id, 'user_id' => $user->id, 'was_active' => true]);
        RolePermissionSnapshot::create(['batch_id' => $batch->id, 'role_id' => $role->id, 'permission_id' => $permission->id]);

        foreach (['role_migration_batches' => $batch->id, 'users' => $user->id, 'roles' => $role->id, 'permissions' => $permission->id] as $table => $id) {
            $this->assertRejected(fn () => DB::table($table)->where('id', $id)->delete(), "deleting from $table must be refused while a snapshot row references it", in_array($table, ['role_migration_batches', 'roles'], true) ? 'not allowed' : 'foreign key');
            $this->assertSame(1, DB::table($table)->where('id', $id)->count());
        }
        $this->assertSame(1, DB::table('user_role_snapshots')->count());
        $this->assertSame(1, DB::table('user_status_snapshots')->count());
        $this->assertSame(1, DB::table('role_permission_snapshots')->count());
    }

    public function test_snapshot_rows_need_a_real_batch_user_and_role(): void
    {
        $this->assertRejected(fn () => DB::table('user_status_snapshots')->insert([
            'batch_id' => (string) Str::uuid(), 'user_id' => User::factory()->create()->id, 'was_active' => true,
        ]), 'snapshot row without a batch accepted', 'foreign key');
        $this->assertRejected(fn () => DB::table('user_role_snapshots')->insert([
            'batch_id' => RoleMigrationBatch::factory()->create()->id, 'user_id' => (string) Str::uuid(), 'role_id' => $this->role()->id,
        ]), 'snapshot row without a user accepted', 'foreign key');
    }

    public function test_up_down_up_round_trip(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        $migration = $this->migration();

        $migration->down();
        foreach (['role_change_requests', 'role_migration_batches', 'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots'] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertFalse(Schema::hasColumn('roles', 'channel'));
        $this->assertFalse(Schema::hasColumn('roles', 'retired_at'));
        $this->assertFalse(Schema::hasColumns('user_role', ['granted_at']));
        $this->assertFalse(Schema::hasColumn('user_role', 'granted_by'));
        // The pre-019 pivot still works (composite PK kept).
        $user = User::factory()->create();
        $roleId = (string) Str::uuid();
        DB::table('roles')->insert(['id' => $roleId, 'code' => 'keep', 'name' => 'Keep', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $roleId]);
        $this->assertRejected(fn () => DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $roleId]), 'duplicate pivot row accepted');

        $migration->up();
        $this->assertSame(1, DB::table('user_role')->count());
        $this->assertSame('web', Role::where('code', 'keep')->value('channel'));
        RoleChangeRequest::factory()->create();
        RoleMigrationBatch::factory()->create();
        $this->assertRejected(fn () => DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $roleId]), 'duplicate pivot row accepted after up');
    }

    public function test_down_refuses_while_history_or_snapshots_exist(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        $batch = RoleMigrationBatch::factory()->create();
        $this->assertDownRefused('role_migration_batches');

        UserStatusSnapshot::create(['batch_id' => $batch->id, 'user_id' => User::factory()->create()->id, 'was_active' => true]);
        $this->assertDownRefused('user_status_snapshots');
        DB::table('user_status_snapshots')->delete();
        DB::table('role_migration_batches')->delete();

        RoleChangeRequest::factory()->create();
        $this->assertDownRefused('role_change_requests');
        DB::table('role_change_requests')->delete();

        $this->migration()->down();
        $this->migration()->up();
    }

    public function test_down_refuses_when_grant_metadata_or_retirement_would_be_lost(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        $user = User::factory()->create();
        $role = $this->role();
        $user->roles()->attach($role->id, ['granted_at' => now()]);
        $this->assertDownRefused('grant metadata');
        DB::table('user_role')->delete();

        $role->update(['retired_at' => now(), 'channel' => 'none']);
        $this->assertDownRefused('retired_at');
        $role->update(['retired_at' => null]);
        $this->assertDownRefused('non-web channel');
        $role->update(['channel' => 'web']);

        $this->migration()->down();
        $this->migration()->up();
    }

    public function test_cancel_is_requester_only(): void
    {
        $target = User::factory()->create();
        $requester = User::factory()->create();
        $other = User::factory()->create();
        $base = ['target_user_id' => $target->id, 'requested_by' => $requester->id, 'status' => 'cancelled'];

        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr($base + ['decided_by' => $target->id])), 'target cancelled', 'role_change_requests_cancel_by_requester_check');
        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($this->rcr($base + ['decided_by' => $other->id])), 'third party cancelled', 'role_change_requests_cancel_by_requester_check');
        DB::table('role_change_requests')->insert($this->rcr($base + ['decided_by' => $requester->id]));
        DB::table('role_change_requests')->insert($this->rcr(['status' => 'cancelled'])); // no decider recorded
        $this->assertSame(2, DB::table('role_change_requests')->count());
    }

    public function test_update_path_violations_are_rejected(): void
    {
        $change = RoleChangeRequest::factory()->create();
        $id = $change->id;
        $this->assertRejected(fn () => DB::table('role_change_requests')->where('id', $id)->update(['status' => 'applied', 'decided_by' => $change->requested_by]), 'requester confirmed via UPDATE', 'role_change_requests_confirmer_not_requester_check');
        $this->assertRejected(fn () => DB::table('role_change_requests')->where('id', $id)->update(['status' => 'applied', 'decided_by' => $change->target_user_id]), 'target confirmed via UPDATE', 'role_change_requests_confirmer_not_target_check');
        $this->assertRejected(fn () => DB::table('role_change_requests')->where('id', $id)->update(['status' => 'cancelled', 'decided_by' => $change->target_user_id]), 'target cancelled via UPDATE', 'role_change_requests_cancel_by_requester_check');

        $needs = RoleChangeRequest::factory()->needsConfirmation()->create();
        $this->assertRejected(fn () => DB::table('role_change_requests')->where('id', $needs->id)->update(['status' => 'applied']), 'applied without confirmer via UPDATE', 'role_change_requests_confirmation_needed_check');
        $this->assertSame('pending', DB::table('role_change_requests')->where('id', $id)->value('status'));
    }

    public function test_requires_confirmation_has_no_default(): void
    {
        $row = $this->rcr();
        unset($row['requires_confirmation']);
        $this->assertRejected(fn () => DB::table('role_change_requests')->insert($row), 'insert without requires_confirmation accepted', 'requires_confirmation');
    }

    public function test_batch_applied_status_needs_applied_at_and_both_sign_offs(): void
    {
        $this->assertRejected(fn () => RoleMigrationBatch::factory()->signedOff()->create(['status' => 'applied']), 'applied status without applied_at', 'role_migration_batches_applied_status_check');
        $this->assertRejected(fn () => RoleMigrationBatch::factory()->create(['status' => 'applied', 'applied_at' => now()]), 'applied status without sign-offs');
        $open = RoleMigrationBatch::factory()->create();
        $this->assertRejected(fn () => DB::table('role_migration_batches')->where('id', $open->id)->update(['status' => 'applied']), 'update to applied status alone', 'role_migration_batches_applied_status_check');
        $this->assertSame(RoleMigrationBatch::STATUS_APPLIED, RoleMigrationBatch::factory()->applied()->create()->fresh()->status);
    }

    public function test_decision_and_sign_off_columns_are_not_mass_assignable(): void
    {
        // This test asserts the silent drop itself; the app boots with the strict mode (T-044 review F1) on every test.
        Model::preventSilentlyDiscardingAttributes(false);
        $a = User::factory()->create();
        $b = User::factory()->create();
        $change = new RoleChangeRequest([
            'target_user_id' => $a->id, 'requested_by' => $b->id, 'requires_confirmation' => false, 'status' => 'applied',
            'decided_by' => $b->id, 'decided_at' => now(), 'change_type' => 'roles', 'reason' => 'x', 'expires_at' => now()->addDay(),
        ]);
        foreach (['requested_by', 'requires_confirmation', 'status', 'decided_by', 'decided_at'] as $attribute) {
            $this->assertNull($change->getAttribute($attribute), $attribute);
        }
        $this->assertSame($a->id, $change->target_user_id);

        $batch = new RoleMigrationBatch([
            'label' => 'x', 'status' => 'applied', 'applied_at' => now(), 'signed_off_by_manager' => $a->id,
            'signed_off_by_super_admin' => $b->id, 'signed_off_at' => now(),
        ]);
        foreach (['status', 'applied_at', 'signed_off_by_manager', 'signed_off_by_super_admin', 'signed_off_at'] as $attribute) {
            $this->assertNull($batch->getAttribute($attribute), $attribute);
        }
        $this->assertSame('x', $batch->label);
    }

    private function assertDownRefused(string $needle): void
    {
        try {
            $this->migration()->down();
            $this->fail("down() must refuse ($needle)");
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
        $this->assertTrue(Schema::hasTable('role_change_requests'));
        $this->assertTrue(Schema::hasColumn('roles', 'channel'));
    }
}
