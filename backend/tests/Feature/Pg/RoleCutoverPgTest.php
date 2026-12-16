<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutover;
use App\Domain\Identity\Cutover\RoleCutoverRollback;
use App\Domain\Identity\Cutover\RoleCutoverSignoff;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\CutoverScenario;
use Tests\Support\PgTestCase;

/**
 * T-054 on PostgreSQL 17: the cutover and its rollback with the real triggers (self-grant and retired-role guards,
 * `retired_at` only cleared while a batch is rolled_back), real row locks, and failure injection (DATABASE-SCHEMA 13.3).
 * The test transaction wraps each run in a savepoint: a failed run must restore exactly the state before it.
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class RoleCutoverPgTest extends PgTestCase
{
    use CutoverScenario, DatabaseTransactions;

    private function cutover(?callable $hook = null): array
    {
        $service = app(RoleCutover::class);
        $service->stepHook = $hook ? \Closure::fromCallable($hook) : null;

        return $service->run(self::LABEL, $this->signedList());
    }

    public function test_failure_at_step_5_rolls_everything_back(): void
    {
        $this->buildScenario();
        $before = $this->state();

        try {
            $this->cutover(fn (int $step) => $step === 5 ? throw new RuntimeException('injected failure at step 5') : null);
            $this->fail('the injected failure must surface');
        } catch (RuntimeException $e) {
            $this->assertSame('injected failure at step 5', $e->getMessage());
        }

        $this->assertSame($before, $this->state(), 'user_role, is_active, role_permission, tokens and the batch row are as before');
        $this->assertSame('taken', DB::table('role_migration_batches')->where('id', $this->batchId)->value('status'));
        $this->assertSame(2, DB::table('personal_access_tokens')->count());
        // and a clean run is still possible afterwards
        $this->cutover();
        $this->assertSame('applied', DB::table('role_migration_batches')->where('id', $this->batchId)->value('status'));
    }

    public function test_failure_at_every_step_changes_nothing(): void
    {
        $this->buildScenario();
        $before = $this->state();
        foreach ([1, 2, 3, 4, 5, 6, 7] as $failAt) {
            try {
                $this->cutover(fn (int $step) => $step === $failAt ? throw new RuntimeException("injected {$failAt}") : null);
                $this->fail("failure at step {$failAt} must surface");
            } catch (RuntimeException $e) {
                $this->assertSame("injected {$failAt}", $e->getMessage());
            }
            $this->assertSame($before, $this->state(), "failure at step {$failAt}");
        }
    }

    public function test_refuses_outside_maintenance_mode(): void
    {
        $this->buildScenario();
        $this->setMaintenance(false);
        $before = $this->state();

        $this->expectException(CutoverRefused::class);
        try {
            $this->cutover();
        } finally {
            $this->assertSame($before, $this->state());
        }
    }

    public function test_cutover_and_rollback_with_the_real_triggers(): void
    {
        $this->buildScenario();
        $before = $this->state();

        $report = $this->cutover();
        $this->assertSame(['super_admin'], $this->codes('adminA'));
        $this->assertSame(['supervisor'], $this->codes('multi'));
        $this->assertSame(0, DB::table('role_permission')->where('role_id', $this->roleIds['admin'])->count());
        $this->assertSame(2, $report['tokens_deleted']);

        $late = User::factory()->create(['is_active' => true]);
        DB::table('user_role')->insert([
            'user_id' => $late->id, 'role_id' => DB::table('roles')->where('code', 'dist_admin')->value('id'),
            'granted_at' => now(), 'granted_by' => $this->u['adminA']->id,
        ]);
        $late->createToken('web', ['web']);

        $out = app(RoleCutoverRollback::class)->run(self::LABEL, 'rehearsal');

        foreach (['user_role', 'role_permission'] as $key) {
            $this->assertSame($before[$key], $this->state()[$key], $key);
        }
        $this->assertSame($before['users'], array_values(array_filter($this->state()['users'], fn ($row) => ! str_starts_with($row, $late->id))), 'every pre-cutover user is as before');
        $this->assertSame([$late->id], array_column($out['post_cutover_users'], 'id'));
        $this->assertSame(0, DB::table('user_role')->where('user_id', $late->id)->count());
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->assertFalse((bool) DB::table('users')->where('id', $late->id)->value('is_active'));
        $this->assertSame(0, DB::table('roles')->whereNotNull('retired_at')->count());
    }

    public function test_failure_mid_rollback_changes_nothing_pg(): void
    {
        $this->buildScenario();
        $this->cutover();
        $applied = $this->state();

        foreach ([1, 2, 3, 4, 5, 6] as $failAt) {
            $rollback = app(RoleCutoverRollback::class);
            $rollback->stepHook = fn (int $n) => $n === $failAt ? throw new RuntimeException("injected {$failAt}") : null;
            try {
                $rollback->run(self::LABEL, 'rehearsal');
                $this->fail("failure at step {$failAt} must surface");
            } catch (RuntimeException $e) {
                $this->assertSame("injected {$failAt}", $e->getMessage());
            }
            $this->assertSame($applied, $this->state(), "rollback failure at step {$failAt}");
        }
    }

    public function test_second_run_refused_and_roles_trigger_blocks_clearing_retired_at_outside_a_rollback(): void
    {
        $this->buildScenario();
        $this->cutover();
        try {
            $this->cutover();
            $this->fail('second run must be refused');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('already applied', $e->getMessage());
        }
        try {
            DB::transaction(fn () => DB::table('roles')->where('code', 'admin')->update(['retired_at' => null]));
            $this->fail('the trigger must refuse clearing retired_at while the batch is applied');
        } catch (QueryException $e) {
            $this->assertSame('DM001', $e->errorInfo[0] ?? null);
        }
    }

    public function test_signoff_binds_the_list_and_cutover_refuses_a_different_one(): void
    {
        $this->buildScenario();
        app(RoleCutoverSignoff::class)->run('cr-0001-pgsign', 'mgr1@dms.test', 'adminA@dms.test', $this->signedList());

        try {
            app(RoleCutover::class)->run('cr-0001-pgsign', ['adminA@dms.test', 'adminB@dms.test', 'adminC@dms.test']);
            $this->fail('a different list must be refused');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('SHA-256 mismatch', $e->getMessage());
        }
        app(RoleCutover::class)->run('cr-0001-pgsign', $this->signedList());
        $this->assertSame('applied', DB::table('role_migration_batches')->where('label', 'cr-0001-pgsign')->value('status'));
    }

    public function test_refuses_up_front_when_not_run_as_the_table_owner(): void
    {
        $this->buildScenario();
        $default = DB::getDefaultConnection();
        DB::setDefaultConnection('pgsql_app'); // dms_app: DML on some tables, SELECT only on roles and role_permission
        try {
            $this->assertSame('dms_app', DB::selectOne('select current_user as u')->u);
            foreach ([fn () => app(RoleCutover::class)->run(self::LABEL, $this->signedList()), fn () => app(RoleCutoverRollback::class)->run(self::LABEL, 'x'),
                fn () => app(RoleCutoverSignoff::class)->run('x', 'a', 'b', ['b'])] as $run) {
                try {
                    $run();
                    $this->fail('must refuse');
                } catch (CutoverRefused $e) {
                    $this->assertStringContainsString('table owner', $e->getMessage());
                }
            }
        } finally {
            DB::setDefaultConnection($default);
        }
        $this->assertSame('taken', DB::table('role_migration_batches')->where('id', $this->batchId)->value('status'));
    }
}
