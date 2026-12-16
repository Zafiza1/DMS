<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutover;
use App\Domain\Identity\Cutover\RoleCutoverRollback;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\CutoverScenario;
use Tests\Support\PgTestCase;

/**
 * T-060 (independent QA, T-054): cutover and rollback on PostgreSQL with the real triggers. The scenario rows come
 * from CutoverScenario (data only); the snapshot of "what must not change", the failure matrix and every assertion
 * are written here. Each run is nested in the test transaction (a savepoint): a failure must restore it exactly.
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class T060CutoverPgTest extends PgTestCase
{
    use CutoverScenario, DatabaseTransactions;

    /** Everything the cutover or the rollback touches, as one comparable value (hand-picked, not the builder's state()). */
    private function fingerprint(): array
    {
        $col = fn (string $sql) => array_map(fn ($r) => implode('|', (array) $r), DB::select($sql));
        $sorted = function (array $a) {
            sort($a);

            return $a;
        };

        return [
            'user_role' => $sorted($col('select user_id, role_id from user_role')),
            'active' => $sorted($col('select id, is_active::int from users')),
            'retired' => $sorted($col('select code, retired_at is not null from roles')),
            'perms' => $sorted($col('select role_id, permission_id from role_permission')),
            'tokens' => (int) DB::selectOne('select count(*) c from personal_access_tokens')->c,
            'sessions' => (int) DB::selectOne('select count(*) c from sessions')->c,
            'resets' => (int) DB::selectOne('select count(*) c from password_reset_tokens')->c,
            'batch' => $col("select status, signed_off_at is not null, coalesce(notes::text, '') from role_migration_batches where id = '{$this->batchId}'"),
            'snapshots' => $col('select (select count(*) from user_role_snapshots), (select count(*) from user_status_snapshots), (select count(*) from role_permission_snapshots)'),
            'audit' => (int) DB::selectOne('select count(*) c from audit_logs')->c,
        ];
    }

    private function run7(?callable $hook = null): array
    {
        $service = app(RoleCutover::class);
        $service->stepHook = $hook ? \Closure::fromCallable($hook) : null;

        return $service->run(self::LABEL, $this->signedList());
    }

    /** @return array<string, array{0:int}> */
    public static function steps(): array
    {
        return array_combine(array_map(fn ($n) => "step {$n}", range(1, 7)), array_map(fn ($n) => [$n], range(1, 7)));
    }

    #[DataProvider('steps')]
    public function test_failure_injected_at_a_step_leaves_the_database_exactly_as_before(int $step): void
    {
        $this->buildScenario();
        $before = $this->fingerprint();

        try {
            $this->run7(fn (int $n) => $n === $step ? throw new RuntimeException("boom {$step}") : null);
            $this->fail("the failure at step {$step} must surface");
        } catch (RuntimeException $e) {
            $this->assertSame("boom {$step}", $e->getMessage());
        }

        $this->assertSame($before, $this->fingerprint());
        // Append-only snapshot rows written by the failed run cannot be deleted by anyone: only the rollback removed them.
        $this->assertSame(0, (int) DB::selectOne('select count(*) c from user_role_snapshots')->c);
    }

    public function test_a_clean_run_still_works_after_every_failed_one(): void
    {
        $this->buildScenario();
        foreach (range(1, 7) as $step) {
            try {
                $this->run7(fn (int $n) => $n === $step ? throw new RuntimeException('x') : null);
            } catch (RuntimeException) {
            }
        }

        $report = $this->run7();

        $this->assertSame('applied', DB::selectOne("select status from role_migration_batches where id = '{$this->batchId}'")->status);
        $this->assertSame(2, $report['tokens_deleted']);
        $this->assertSame(0, (int) DB::selectOne('select count(*) c from personal_access_tokens')->c);
        $this->assertSame(0, (int) DB::selectOne("select count(*) c from role_permission rp join roles r on r.id = rp.role_id where r.code = 'admin'")->c, 'admin holds no permission');
    }

    public function test_maintenance_mode_refusal_touches_nothing_and_writes_no_audit_row(): void
    {
        $this->buildScenario();
        $this->setMaintenance(false);
        $before = $this->fingerprint();

        try {
            $this->run7();
            $this->fail('must be refused');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('maintenance', $e->getMessage());
        }

        $this->assertSame($before, $this->fingerprint());
    }

    public function test_rollback_refuses_outside_maintenance_mode_too(): void
    {
        $this->buildScenario();
        $this->run7();
        $applied = $this->fingerprint();
        $this->setMaintenance(false);

        try {
            app(RoleCutoverRollback::class)->run(self::LABEL, 'T-060');
            $this->fail('must be refused');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString('maintenance', $e->getMessage());
        }
        $this->assertSame($applied, $this->fingerprint());
    }

    public function test_rollback_restores_the_pre_cutover_roles_and_handles_a_user_created_after_the_cutover(): void
    {
        $this->buildScenario();
        $before = $this->fingerprint();
        $this->run7();

        $late = User::factory()->create(['is_active' => true]);
        DB::table('user_role')->insert([
            'user_id' => $late->id, 'role_id' => DB::table('roles')->where('code', 'dist_admin')->value('id'),
            'granted_at' => now(), 'granted_by' => $this->u['adminA']->id,
        ]);
        $late->createToken('web', ['web']);

        $out = app(RoleCutoverRollback::class)->run(self::LABEL, 'T-060 rehearsal');

        $after = $this->fingerprint();
        $this->assertSame($before['perms'], $after['perms'], 'role_permission');
        // The cutover creates the new roles and roles are append-only (no DELETE, even for the owner): they stay, and every
        // role that existed before is active again.
        $afterRetired = array_values(array_filter($after['retired'], fn ($r) => in_array($r, $before['retired'], true)));
        $this->assertSame($before['retired'], $afterRetired, 'pre-existing roles are un-retired');
        $this->assertSame([$late->id], array_column($out['post_cutover_users'], 'id'), 'the post-cutover user is reported');
        $this->assertFalse((bool) DB::table('users')->where('id', $late->id)->value('is_active'), 'and deactivated, not deleted');
        $this->assertSame(0, DB::table('user_role')->where('user_id', $late->id)->count());
        $this->assertSame(0, DB::table('personal_access_tokens')->count(), 'no token survives a rollback');
        $this->assertSame('rolled_back', DB::table('role_migration_batches')->where('id', $this->batchId)->value('status'));
        $this->assertGreaterThan(0, (int) DB::selectOne('select count(*) c from user_role_snapshots')->c, 'the evidence snapshots are append-only and stay');
    }

    public function test_the_roles_trigger_refuses_unretiring_a_role_while_the_cutover_is_applied(): void
    {
        $this->buildScenario();
        $this->run7();

        DB::beginTransaction();
        try {
            DB::table('roles')->where('code', 'admin')->update(['retired_at' => null]);
            $this->fail('the trigger must refuse');
        } catch (QueryException $e) {
            $this->assertSame('DM001', $e->errorInfo[0] ?? null);
        } finally {
            DB::rollBack();
        }
    }

    public function test_a_failure_inside_the_rollback_changes_nothing(): void
    {
        $this->buildScenario();
        $this->run7();
        $applied = $this->fingerprint();

        foreach (range(1, 6) as $step) {
            $rollback = app(RoleCutoverRollback::class);
            $rollback->stepHook = fn (int $n) => $n === $step ? throw new RuntimeException("rb {$step}") : null;
            try {
                $rollback->run(self::LABEL, 'T-060');
                $this->fail("rollback failure at {$step} must surface");
            } catch (RuntimeException $e) {
                $this->assertSame("rb {$step}", $e->getMessage());
            }
            $this->assertSame($applied, $this->fingerprint(), "rollback failed at step {$step}");
        }
    }

    public function test_the_cutover_cannot_be_run_by_dms_app(): void
    {
        $this->buildScenario();
        $before = $this->fingerprint();
        $default = DB::getDefaultConnection();
        DB::setDefaultConnection('pgsql_app');
        try {
            try {
                $this->run7();
                $this->fail('dms_app must be refused');
            } catch (CutoverRefused $e) {
                $this->assertStringContainsString('owner', $e->getMessage());
            }
        } finally {
            DB::setDefaultConnection($default);
        }
        $this->assertSame($before, $this->fingerprint());
    }
}
