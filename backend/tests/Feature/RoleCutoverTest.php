<?php

namespace Tests\Feature;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutover;
use App\Domain\Identity\Cutover\RoleMapping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\CutoverScenario;
use Tests\TestCase;

/** T-054: migration 020, the role cutover (CR-0001 3b, DATABASE-SCHEMA 13.3; ST-70..72), on SQLite. PostgreSQL parts: Pg/RoleCutoverPgTest. */
class RoleCutoverTest extends TestCase
{
    use CutoverScenario, RefreshDatabase;

    private function run020(?array $list = null): array
    {
        return app(RoleCutover::class)->run(self::LABEL, $list ?? $this->signedList());
    }

    private function refused(callable $fn, string $needle): void
    {
        $before = $this->state();
        try {
            $fn();
            $this->fail('expected the cutover to be refused');
        } catch (CutoverRefused $e) {
            $this->assertStringContainsString($needle, $e->getMessage());
        }
        $this->assertSame($before, $this->state(), 'a refused cutover changes nothing');
    }

    public function test_refuses_without_signoffs(): void
    {
        $this->buildScenario(signedOff: false);
        $this->refused(fn () => $this->run020(), 'both sign-offs');
    }

    public function test_refuses_when_both_signoffs_are_the_same_person(): void
    {
        $this->buildScenario(managerSignoff: 'adminA');
        $this->refused(fn () => $this->run020(), 'two different people');
    }

    public function test_refuses_below_two_managers_two_super_admins(): void
    {
        $this->buildScenario();
        DB::table('user_role')->where('user_id', $this->u['mgr2']->id)->delete();
        $this->refused(fn () => $this->run020(), 'two active Managers');

        DB::table('user_role')->insert(['user_id' => $this->u['mgr2']->id, 'role_id' => $this->roleIds['manager']]);
        $this->refused(fn () => $this->run020(['adminA@dms.test']), 'two active Super Admins');
    }

    public function test_refuses_outside_maintenance_mode(): void
    {
        $this->buildScenario();
        $this->setMaintenance(false);
        $this->refused(fn () => $this->run020(), 'not in maintenance mode');
    }

    public function test_refuses_a_signed_user_who_is_not_an_admin_and_an_unknown_email(): void
    {
        $this->buildScenario();
        $this->refused(fn () => $this->run020(['adminA@dms.test', 'driver1@dms.test']), 'does not hold the admin or super_admin role');
        $this->refused(fn () => $this->run020(['adminA@dms.test', 'ghost@dms.test']), 'does not exist');
        $this->refused(fn () => $this->run020([]), 'list is empty');
    }

    public function test_refuses_when_super_admin_signoff_is_not_on_the_signed_list(): void
    {
        $this->buildScenario();
        $this->refused(fn () => $this->run020(['adminB@dms.test', 'adminC@dms.test']), 'sign-off must be an active user on the signed');
    }

    public function test_maps_users_per_table(): void
    {
        $this->buildScenario();
        $report = $this->run020();

        $this->assertSame(['super_admin'], $this->codes('adminA'));
        $this->assertSame(['super_admin'], $this->codes('adminB'));
        $this->assertSame([], $this->codes('adminC'), 'admin not on the signed list gets nothing');
        $this->assertSame(['manager'], $this->codes('mgr1'));
        $this->assertSame(['driver'], $this->codes('driver1'));
        $this->assertSame([], $this->codes('requester1'), 'requester and approver rows are removed');
        $this->assertNotContains('dist_admin', DB::table('roles')->join('user_role', 'user_role.role_id', '=', 'roles.id')->pluck('roles.code')->all(), 'dist_admin is never assigned by the cutover');

        $applied = DB::table('role_migration_batches')->where('id', $this->batchId)->first();
        $this->assertSame('applied', $applied->status);
        $this->assertNotNull($applied->applied_at);
        $this->assertSame(3, $report['grants'], 'adminA, adminB (super_admin) and multi (supervisor)');

        foreach (['adminA', 'adminB', 'multi'] as $key) {
            $row = DB::table('user_role')->where('user_id', $this->u[$key]->id)->first();
            $this->assertNotNull($row->granted_at, "$key has granted_at");
            $this->assertNotNull($row->granted_by, "$key has granted_by");
            $this->assertNotSame($this->u[$key]->id, $row->granted_by, 'never a self grant');
            $this->assertSame(1, DB::table('audit_logs')->where('action', 'migration.role_mapped')->where('entity_id', $this->u[$key]->id)->count(), "$key has an audit row");
        }
        foreach (['migration.tokens_revoked', 'migration.users_deactivated', 'migration.role_cutover'] as $action) {
            $this->assertSame(1, DB::table('audit_logs')->where('action', $action)->count(), $action);
        }
        $summary = DB::table('audit_logs')->where('action', 'migration.role_cutover')->value('after');
        $this->assertStringNotContainsString('@dms.test', $summary, 'the audit summary holds ids, not emails');
    }

    public function test_planner_and_fleet_get_one_supervisor_row(): void
    {
        $this->buildScenario();
        $this->run020();

        $this->assertSame(['supervisor'], $this->codes('multi'));
        $this->assertSame(1, DB::table('user_role')->where('user_id', $this->u['multi']->id)->count());
        $this->assertSame(['supervisor'], RoleMapping::map(['fleet_coordinator', 'planner'], false));
        $this->assertSame(['manager', 'supervisor'], RoleMapping::map(['manager', 'planner'], false));
    }

    public function test_deactivates_roleless_users(): void
    {
        $this->buildScenario();
        $report = $this->run020();

        foreach (['adminC', 'requester1', 'none'] as $key) {
            $this->assertFalse((bool) DB::table('users')->where('id', $this->u[$key]->id)->value('is_active'), "$key is deactivated");
        }
        foreach (['adminA', 'adminB', 'mgr1', 'mgr2', 'multi', 'driver1'] as $key) {
            $this->assertTrue((bool) DB::table('users')->where('id', $this->u[$key]->id)->value('is_active'), "$key stays active");
        }
        $this->assertEqualsCanonicalizing([$this->u['adminC']->id, $this->u['requester1']->id, $this->u['none']->id], $report['deactivated']);
        $this->assertSame(10, DB::table('user_status_snapshots')->count(), 'every user has a status snapshot');
    }

    public function test_admin_role_has_no_permissions(): void
    {
        $this->buildScenario();
        $this->run020();

        $this->assertSame(0, DB::table('role_permission')->where('role_id', $this->roleIds['admin'])->count());
        $this->assertNotNull(DB::table('roles')->where('id', $this->roleIds['admin'])->value('retired_at'), 'the admin row stays, retired');
        $this->assertSame(0, DB::table('role_permission')->whereIn('role_id', [$this->roleIds['planner'], $this->roleIds['requester']])->count());
        // the snapshot kept what was stripped (needed by the rollback)
        $this->assertSame(2, DB::table('role_permission_snapshots')->where('role_id', $this->roleIds['admin'])->count());
    }

    public function test_tokens_revoked(): void
    {
        $this->buildScenario();
        $this->assertSame(2, DB::table('personal_access_tokens')->count());
        $report = $this->run020();

        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->assertSame(0, DB::table('sessions')->count());
        $this->assertSame(2, $report['tokens_deleted']);
        $this->assertSame(1, $report['sessions_deleted']);
    }

    public function test_report_lists_multi_role_users(): void
    {
        $this->buildScenario();
        $report = $this->run020();

        $this->assertEqualsCanonicalizing([$this->u['multi']->id, $this->u['requester1']->id], $report['multi_role_users']);
        $row = collect($report['users'])->firstWhere('id', $this->u['multi']->id);
        $this->assertSame(['fleet_coordinator', 'planner'], $row['old']);
        $this->assertSame(['supervisor'], $row['new']);
    }

    public function test_second_run_refused(): void
    {
        $this->buildScenario();
        $this->run020();
        $after = $this->state();

        $this->refused(fn () => $this->run020(), 'already applied');
        $this->assertSame($after, $this->state());
    }

    public function test_failure_at_step_5_rolls_everything_back(): void
    {
        $this->buildScenario();
        $before = $this->state();
        $cutover = app(RoleCutover::class);
        $cutover->stepHook = fn (int $step) => $step === 5 ? throw new RuntimeException('injected failure at step 5') : null;

        try {
            $cutover->run(self::LABEL, $this->signedList());
            $this->fail('the injected failure must surface');
        } catch (RuntimeException $e) {
            $this->assertSame('injected failure at step 5', $e->getMessage());
        }
        $this->assertSame($before, $this->state());
        $this->assertSame('taken', DB::table('role_migration_batches')->where('id', $this->batchId)->value('status'));
    }

    public function test_postcheck_failure_leaves_nothing_applied(): void
    {
        $this->buildScenario();
        $before = $this->state();
        // a token created while the cutover runs (step 6) would survive: ST-71 must catch it
        $cutover = app(RoleCutover::class);
        $cutover->stepHook = fn (int $step) => $step === 6 ? $this->u['mgr2']->createToken('late', ['web']) : null;

        $this->expectException(CutoverRefused::class);
        try {
            $cutover->run(self::LABEL, $this->signedList());
        } finally {
            $this->assertSame($before, $this->state());
        }
    }
}
