<?php

namespace Tests\Feature;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutover;
use App\Domain\Identity\Cutover\RoleCutoverRollback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\CutoverScenario;
use Tests\TestCase;

/** T-054: `dms:role-cutover --rollback` (DATABASE-SCHEMA 13.3, SECURITY-PLAN ST-73) and the command itself, on SQLite. */
#[Group('pg-owner')]
class RoleCutoverRollbackTest extends TestCase
{
    use CutoverScenario, RefreshDatabase;

    private function cutover(): void
    {
        app(RoleCutover::class)->run(self::LABEL, $this->signedList());
    }

    private function rollback(): array
    {
        return app(RoleCutoverRollback::class)->run(self::LABEL, 'rehearsal failed');
    }

    /** A user created after the cutover and given dist_admin (and a token), as a Super Admin would do. */
    private function postCutoverUser(): User
    {
        $user = User::factory()->create(['email' => 'late@dms.test', 'is_active' => true]);
        DB::table('user_role')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'dist_admin')->value('id'),
            'granted_at' => now(), 'granted_by' => $this->u['adminA']->id,
        ]);
        $user->createToken('web', ['web']);

        return $user;
    }

    public function test_restores_snapshot(): void
    {
        $this->buildScenario();
        $before = $this->state();
        $this->cutover();
        $this->rollback();
        $after = $this->state();

        foreach (['user_role', 'users', 'role_permission'] as $key) {
            $this->assertSame($before[$key], $after[$key], $key);
        }
        $this->assertSame(['admin'], $this->codes('adminA'));
        $this->assertSame(['fleet_coordinator', 'planner'], $this->codes('multi'));
        $this->assertTrue((bool) DB::table('users')->where('id', $this->u['adminC']->id)->value('is_active'));
        $this->assertFalse((bool) DB::table('users')->where('id', $this->u['dormant']->id)->value('is_active'), 'a user inactive before stays inactive');
        $this->assertSame(['old.everything', 'old.users'], DB::table('role_permission')->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
            ->where('role_id', $this->roleIds['admin'])->orderBy('code')->pluck('code')->all());
        $this->assertSame(0, DB::table('roles')->whereNotNull('retired_at')->count(), 'retired_at cleared');
        $this->assertSame('rolled_back', DB::table('role_migration_batches')->where('id', $this->batchId)->value('status'));
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        // snapshots are kept (append-only), the new role rows stay, empty
        $this->assertSame(10, DB::table('user_status_snapshots')->count());
        $this->assertSame(0, DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')->where('roles.code', 'super_admin')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'migration.rollback')->count());
    }

    public function test_dist_admin_granted_after_cutover_has_no_rights(): void
    {
        $this->buildScenario();
        $this->cutover();
        $late = $this->postCutoverUser();
        $this->assertTrue($late->fresh()->hasRole('dist_admin'));

        $this->rollback();

        $late = $late->fresh();
        $this->assertSame(0, DB::table('user_role')->where('user_id', $late->id)->count());
        $this->assertFalse($late->hasRole('dist_admin'));
        $this->assertSame(0, $late->tokens()->count());
        $this->assertSame([], $late->roles()->pluck('code')->all());
    }

    public function test_post_cutover_user_deactivated_and_listed(): void
    {
        $this->buildScenario();
        $this->cutover();
        $late = $this->postCutoverUser();
        // cannot log in after the rollback
        $late->update(['password' => Hash::make('secret-pass-123')]);

        $report = $this->rollback();

        $this->assertFalse((bool) DB::table('users')->where('id', $late->id)->value('is_active'));
        $this->assertSame([$late->id], array_column($report['post_cutover_users'], 'id'));
        $this->assertSame($late->id, json_decode(DB::table('audit_logs')->where('action', 'migration.rollback.post_cutover_users')->value('after'), true)['user_ids'][0]);
        $this->assertNotNull(DB::table('users')->where('id', $late->id)->first(), 'never deleted');
        $this->setMaintenance(false); // php artisan up
        $this->postJson('/api/v1/auth/login', ['email' => 'late@dms.test', 'password' => 'secret-pass-123'])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_pending_role_changes_are_cancelled(): void
    {
        $this->buildScenario();
        $this->cutover();
        $id = (string) Str::uuid();
        DB::table('role_change_requests')->insert([
            'id' => $id, 'target_user_id' => $this->u['driver1']->id, 'requested_by' => $this->u['adminA']->id, 'change_type' => 'roles',
            'reason' => 'x', 'requires_confirmation' => false, 'expires_at' => now()->addDay(),
        ]);
        $this->rollback();

        $this->assertSame('cancelled', DB::table('role_change_requests')->where('id', $id)->value('status'));
    }

    public function test_refuses_unless_the_batch_is_applied_or_outside_maintenance(): void
    {
        $this->buildScenario();
        $before = $this->state();
        try {
            $this->rollback();
            $this->fail('a taken batch cannot be rolled back');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('only an applied batch', $e->getMessage());
        }
        $this->assertSame($before, $this->state());

        $this->cutover();
        $this->setMaintenance(false);
        $applied = $this->state();
        try {
            $this->rollback();
            $this->fail('maintenance mode is required');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('not in maintenance mode', $e->getMessage());
        }
        $this->assertSame($applied, $this->state());
        $this->setMaintenance(true);
        try {
            app(RoleCutoverRollback::class)->run(self::LABEL, '  ');
            $this->fail('a reason is required');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('--reason', $e->getMessage());
        }
        $this->assertSame($applied, $this->state());
    }

    public function test_second_rollback_refused_and_rerun_needs_a_new_batch(): void
    {
        $this->buildScenario();
        $this->cutover();
        $this->rollback();

        $this->expectException(CutoverRefused::class);
        $this->expectExceptionMessage('only an applied batch');
        $this->rollback();
    }

    public function test_failure_mid_rollback_changes_nothing(): void
    {
        $this->buildScenario();
        $this->cutover();
        $this->postCutoverUser();
        $applied = $this->state();

        foreach ([1, 2, 3, 4, 5, 6] as $step) {
            $rollback = app(RoleCutoverRollback::class);
            $rollback->stepHook = fn (int $n) => $n === $step ? throw new RuntimeException("injected at {$step}") : null;
            try {
                $rollback->run(self::LABEL, 'rehearsal failed');
                $this->fail("failure at step {$step} must surface");
            } catch (RuntimeException $e) {
                $this->assertSame("injected at {$step}", $e->getMessage());
            }
            $this->assertSame($applied, $this->state(), "failure at step {$step} left a change");
        }
    }

    public function test_command_runs_cutover_and_rollback_and_refuses_cleanly(): void
    {
        $this->buildScenario();
        $this->artisan('dms:role-cutover', ['--batch' => self::LABEL, '--super-admins' => implode(',', $this->signedList()), '--force' => true])
            ->expectsOutputToContain('Role cutover applied')->assertExitCode(0);
        $this->artisan('dms:role-cutover', ['--batch' => self::LABEL, '--super-admins' => implode(',', $this->signedList()), '--force' => true])
            ->expectsOutputToContain('already applied')->assertExitCode(1);
        $this->artisan('dms:role-cutover', ['--rollback' => true, '--batch' => self::LABEL, '--force' => true])
            ->expectsOutputToContain('--reason')->assertExitCode(1);
        $this->artisan('dms:role-cutover', ['--rollback' => true, '--batch' => self::LABEL, '--reason' => 'rehearsal', '--force' => true])
            ->expectsOutputToContain('rolled back')->assertExitCode(0);
    }

    public function test_rollback_deletes_tokens_of_snapshot_users_and_counts_grants(): void
    {
        $this->buildScenario();
        $this->cutover();
        $this->u['mgr2']->createToken('after', ['web']);
        $late = $this->postCutoverUser();
        $this->assertSame(2, DB::table('personal_access_tokens')->count());

        $report = $this->rollback();

        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->assertSame(2, $report['tokens_deleted']);
        // step (a) alone: every super_admin/supervisor/dist_admin row made since (adminA, adminB, multi, late)
        $this->assertSame(4, $report['grants_removed']);
        $this->assertSame(0, $late->tokens()->count());
    }

    public function test_post_cutover_manager_grant_is_removed_by_the_post_cutover_step(): void
    {
        $this->buildScenario();
        $this->cutover();
        $late = User::factory()->create(['email' => 'latemgr@dms.test', 'is_active' => true]);
        DB::table('user_role')->insert(['user_id' => $late->id, 'role_id' => $this->roleIds['manager'], 'granted_at' => now(), 'granted_by' => $this->u['adminA']->id]);

        $this->rollback();

        $this->assertSame(0, DB::table('user_role')->where('user_id', $late->id)->count());
        $this->assertFalse((bool) DB::table('users')->where('id', $late->id)->value('is_active'));
        $this->assertFalse($late->fresh()->hasRole('manager'));
    }

    public function test_pre_existing_new_role_holders_keep_and_regain_exactly_their_rows(): void
    {
        $this->buildScenario();
        $roles = [];
        foreach (['dist_admin', 'supervisor', 'helper'] as $code) {
            $roles[$code] = DB::table('roles')->where('code', $code)->value('id') ?? tap((string) Str::uuid(), fn ($id) => DB::table('roles')->insert(['id' => $id, 'code' => $code, 'name' => $code, 'created_at' => now(), 'updated_at' => now()]));
            $user = User::factory()->create(['email' => "pre-{$code}@dms.test", 'is_active' => true]);
            DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $roles[$code]]);
            $this->u["pre-{$code}"] = $user;
        }
        $before = DB::table('user_role')->whereIn('user_id', array_map(fn ($c) => $this->u["pre-{$c}"]->id, array_keys($roles)))->get(['user_id', 'role_id'])->map(fn ($r) => "$r->user_id|$r->role_id")->sort()->values()->all();
        $this->cutover();
        foreach ($roles as $code => $_) {
            $this->assertSame([$code], $this->codes("pre-{$code}"), 'the cutover keeps an existing grant of a new role');
        }

        $this->rollback();

        $after = DB::table('user_role')->whereIn('user_id', array_map(fn ($c) => $this->u["pre-{$c}"]->id, array_keys($roles)))->get(['user_id', 'role_id'])->map(fn ($r) => "$r->user_id|$r->role_id")->sort()->values()->all();
        $this->assertSame($before, $after);
    }

    public function test_leavers_stay_inactive_and_the_report_lists_who_was_reactivated(): void
    {
        $this->buildScenario();
        $this->cutover();
        // a leaver: active at the snapshot, active after the cutover, deactivated since by the organisation
        DB::table('users')->where('id', $this->u['mgr2']->id)->update(['is_active' => false]);

        $report = $this->rollback();

        $this->assertFalse((bool) DB::table('users')->where('id', $this->u['mgr2']->id)->value('is_active'), 'a leaver is not silently reactivated');
        $this->assertSame([$this->u['mgr2']->id], $report['leavers_kept_inactive']);
        $this->assertEqualsCanonicalizing([$this->u['adminC']->id, $this->u['requester1']->id, $this->u['none']->id], $report['reactivated']);
        $this->assertSame(['manager'], $this->codes('mgr2'), 'roles are restored even for a leaver');
        $audit = json_decode(DB::table('audit_logs')->where('action', 'migration.rollback.snapshot_restored')->value('after'), true);
        $this->assertSame([$this->u['mgr2']->id], $audit['leavers_kept_inactive_user_ids']);
    }

    public function test_restored_rows_that_lose_grant_metadata_are_counted(): void
    {
        $this->buildScenario();
        // a snapshot user holding a role with grant metadata at rollback time: manager mgr2 re-granted after the cutover
        $this->cutover();
        DB::table('user_role')->where('user_id', $this->u['mgr2']->id)->update(['granted_at' => now(), 'granted_by' => $this->u['adminA']->id]);

        $report = $this->rollback();

        $this->assertSame(1, $report['restored_rows_losing_grant_metadata']);
        $this->assertNull(DB::table('user_role')->where('user_id', $this->u['mgr2']->id)->value('granted_at'));
    }
}
