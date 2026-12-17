<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-053 on PostgreSQL: two confirmations at once apply once. Real concurrency: the data is committed, the parent holds
 * a row lock on the change, two child PHP processes (a Super Admin and a Manager) both call the service and queue behind
 * locks, then the parent releases. The loser must see `applied` and fail with ROLE_CHANGE_STALE.
 *
 * What each test proves (QA-09): the two-confirm test proves the privileged-role-row lock (the role lock serialises the
 * confirmers, so it would pass without the change-row lock); the cancel-versus-confirm test proves the `lockForUpdate`
 * on the change row in `decide()`, because `cancel()` takes no role lock and only the change-row lock orders it against
 * a confirm that has already read the change as pending.
 *
 * Also (SEC-T053 review): two concurrent removals that would breach LAST_PRIVILEGED_ROLE (one OK, one 409), and the lock
 * order of PATCH /admin/users (privileged role rows before the target row, SEC-T053-05).
 *
 * The children are never waited for with a fixed sleep: the parent polls `pg_locks` until the expected number of
 * backends of this database are blocked (waitForBlocked), so a slow host cannot make a test pass vacuously.
 */
#[Group('pgsql')]
class RoleAdminPgTest extends PgTestCase
{
    /** @var list<string> */
    private array $userIds = [];

    private bool $seededHere = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.four_eyes' => true]); // these races cover the four-eyes mode (APR-0018: off by default)
    }

    /** Committed data (the children need it): seed only when the roles are absent, and remove what we added afterwards. */
    private function seedRoles(): void
    {
        if (! DB::table('roles')->exists()) {
            $this->seededHere = true;
            $this->seed(RbacSeeder::class);
        }
    }

    /**
     * This class commits real rows (the child processes need them), so it must remove them again. T-046 protects four of
     * those tables, and the cleanup is the owner's, never the application's: audit_logs and role_change_requests go
     * through the retention path (horizon = this transaction's start, every row is older), pending_credentials has no
     * delete guard and goes first (FK RESTRICT to the request). `roles` and `setup_mode_closures` are never deletable,
     * not even for the owner, so their delete trigger is disabled for this one transaction (owner DDL, rolled back with it
     * on failure; the lock is released at commit).
     */
    protected function tearDown(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            parent::tearDown(); // skipped on SQLite: nothing was committed

            return;
        }

        $owner = DB::connection('pgsql_owner');
        $owner->transaction(function () use ($owner) {
            $owner->statement('ALTER TABLE setup_mode_closures DISABLE TRIGGER dms_setup_mode_closures_delete');
            $owner->table('setup_mode_closures')->delete(); // only this test class closes setup mode here
            $owner->statement('ALTER TABLE setup_mode_closures ENABLE TRIGGER dms_setup_mode_closures_delete');

            if ($this->userIds !== []) {
                $owner->selectOne("select set_config('dms.retention_horizon', to_char(now() at time zone 'UTC', 'YYYY-MM-DD HH24:MI:SS.US'), true)"); // full precision: at whole seconds a fast runner creates rows in the horizon's own second and the guard refuses them
                $owner->table('personal_access_tokens')->whereIn('tokenable_id', $this->userIds)->delete();
                $owner->table('notifications')->whereIn('notifiable_id', $this->userIds)->delete();
                $owner->table('user_role')->whereIn('user_id', $this->userIds)->delete();
                $owner->table('audit_logs')->whereIn('actor_user_id', $this->userIds)->delete();
                $changes = $owner->table('role_change_requests')->whereIn('target_user_id', $this->userIds)->pluck('id');
                $owner->table('pending_credentials')->whereIn('role_change_request_id', $changes)->delete(); // before the request
                $owner->table('role_change_requests')->whereIn('id', $changes)->delete();
                $owner->table('users')->whereIn('id', $this->userIds)->delete();
            }
            if ($this->seededHere) {
                $owner->statement('ALTER TABLE roles DISABLE TRIGGER dms_roles_delete');
                $owner->table('role_permission')->delete();
                $owner->table('permissions')->delete();
                $owner->table('roles')->delete();
                $owner->statement('ALTER TABLE roles ENABLE TRIGGER dms_roles_delete');
            }
        });
        parent::tearDown();
    }

    private function make(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', $role)->firstOrFail()->id);
        $this->userIds[] = $user->id;

        return $user;
    }

    /** Polls until at least `$count` backends of this database wait for a lock (a child is queued only once it is blocked). */
    private function waitForBlocked(int $count, ?callable $giveUp = null): void
    {
        $sql = 'select count(distinct l.pid) as n from pg_locks l join pg_stat_activity a on a.pid = l.pid where not l.granted and a.datname = current_database()';
        $deadline = microtime(true) + 60;
        do {
            DB::connection('pgsql_owner')->select('select pg_stat_clear_snapshot()'); // activity is cached per transaction, and the holder runs in one
            if ((int) DB::connection('pgsql_owner')->selectOne($sql)->n >= $count || ($giveUp !== null && $giveUp())) {
                return;
            }
            usleep(50_000);
        } while (microtime(true) < $deadline);
        $this->fail("fewer than {$count} backends became blocked within 60 s");
    }

    /** @return array{0: resource, 1: array<int, resource>} */
    private function spawn(string $actorId, string $changeId, string $script = 'confirm_child.php', string $action = 'confirm')
    {
        $cfg = config('database.connections.'.config('database.default'));
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_HOST' => (string) $cfg['host'], 'DB_PORT' => (string) $cfg['port'],
            'DB_DATABASE' => (string) $cfg['database'], 'DB_USERNAME' => (string) $cfg['username'], 'DB_PASSWORD' => (string) $cfg['password'],
            'DMS_ADMIN_FOUR_EYES' => 'true',
        ]);
        $proc = proc_open([PHP_BINARY, base_path('tests/Support/'.$script), $actorId, $changeId, $action], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(), $env);
        $this->assertIsResource($proc);

        return [$proc, $pipes];
    }

    public function test_concurrent_confirm_applies_once(): void
    {
        $this->seedRoles();
        $requester = $this->make(Role::SUPER_ADMIN);
        $confirmerA = $this->make(Role::SUPER_ADMIN);
        $confirmerB = $this->make(Role::MANAGER);
        $target = $this->make(Role::SUPERVISOR);

        $id = $this->actingAs($requester)->postJson("/api/v1/admin/users/{$target->id}/roles", ['add' => ['manager'], 'reason' => 'Uji paralel'])
            ->assertStatus(202)->json('changeId');

        // Hold the row lock in this connection, start both children, let them queue on it, then release.
        $holder = DB::connection('pgsql_owner');
        $holder->beginTransaction();
        $holder->selectOne('select id from role_change_requests where id = ? for update', [$id]);

        [$procA, $pipesA] = $this->spawn($confirmerA->id, $id);
        [$procB, $pipesB] = $this->spawn($confirmerB->id, $id);
        $this->waitForBlocked(2); // both children are booted and blocked: one on the change row, one on the role rows
        $holder->commit();

        $out = [trim((string) stream_get_contents($pipesA[1])), trim((string) stream_get_contents($pipesB[1]))];
        proc_close($procA);
        proc_close($procB);
        sort($out);

        $this->assertSame(['OK applied', 'PROBLEM ROLE_CHANGE_STALE'], $out, implode(' | ', $out));
        $this->assertSame(1, DB::table('user_role')->where('role_change_request_id', $id)->count(), 'role granted once');
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'role.applied')->where('entity_id', $id)->count());
        $this->assertSame('applied', RoleChangeRequest::findOrFail($id)->status);
    }

    /** @return list<string> the outputs of two children that both wait for `$lockSql` to be released, sorted */
    private function race(string $lockSql, array $lockBindings, array $jobs): array
    {
        $holder = DB::connection('pgsql_owner');
        $holder->beginTransaction();
        $holder->select($lockSql, $lockBindings);
        $procs = array_map(fn (array $job) => $this->spawn($job[0], $job[1], $job[2] ?? 'confirm_child.php', $job[3] ?? 'confirm'), $jobs);
        $this->waitForBlocked(count($jobs));
        $holder->commit();
        $out = [];
        foreach ($procs as [$proc, $pipes]) {
            $out[] = trim((string) stream_get_contents($pipes[1]));
            proc_close($proc);
        }
        sort($out);

        return $out;
    }

    public function test_concurrent_removals_cannot_breach_last_privileged_role(): void
    {
        $this->seedRoles();
        $requester = $this->make(Role::SUPER_ADMIN);
        $confirmerSa = $this->make(Role::SUPER_ADMIN);
        $confirmerMg = $this->make(Role::MANAGER);
        $targetA = $this->make(Role::MANAGER);
        $targetB = $this->make(Role::MANAGER);
        // 3 Managers, so removing both targets would leave 1: exactly one of the two removals may apply.

        $idA = $this->actingAs($requester)->postJson("/api/v1/admin/users/{$targetA->id}/roles", ['remove' => ['manager'], 'reason' => 'Uji paralel A'])->assertStatus(202)->json('changeId');
        $idB = $this->actingAs($requester)->postJson("/api/v1/admin/users/{$targetB->id}/roles", ['remove' => ['manager'], 'reason' => 'Uji paralel B'])->assertStatus(202)->json('changeId');

        // Close setup mode (committed): LAST_PRIVILEGED_ROLE is now a hard 409.
        DB::connection('pgsql_owner')->table('setup_mode_closures')->insert([
            'id' => 1, 'closed_at' => now(), 'manager_signoff_id' => $confirmerMg->id, 'super_admin_signoff_id' => $confirmerSa->id,
            'super_admin_count' => 2, 'manager_count' => 3,
        ]);

        $out = $this->race("select id from roles where code in ('manager','super_admin') order by code for update", [], [[$confirmerSa->id, $idA], [$confirmerMg->id, $idB]]);

        $this->assertSame(['OK applied', 'PROBLEM LAST_PRIVILEGED_ROLE'], $out, implode(' | ', $out));
        $managers = DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')->join('users', 'users.id', '=', 'user_role.user_id')
            ->where('roles.code', 'manager')->where('users.is_active', true)->count();
        $this->assertGreaterThanOrEqual(2, $managers, 'two active Managers remain');
    }

    public function test_update_locks_privileged_roles_before_the_target(): void
    {
        $this->seedRoles();
        $admin = $this->make(Role::SUPER_ADMIN);
        $target = $this->make(Role::SUPERVISOR);

        $holder = DB::connection('pgsql_owner');
        $holder->beginTransaction();
        $holder->select("select id from roles where code in ('manager','super_admin') order by code for update");
        [$proc, $pipes] = $this->spawn($admin->id, $target->id, 'update_child.php');
        $this->waitForBlocked(1); // the child is booted and queued behind the role rows
        try {
            // Roles first, then target: the child holds nothing on the user row yet, so NOWAIT succeeds. The old order (target first) fails here.
            $holder->select('select id from users where id = ? for update nowait', [$target->id]);
        } finally {
            $holder->commit();
        }
        $out = trim((string) stream_get_contents($pipes[1]));
        proc_close($proc);

        $this->assertSame('OK Renamed by child', $out);
    }

    /** @return array{0: User, 1: User, 2: User, 3: string} requester (Super Admin), confirmer (Manager), target, pending change id */
    private function pendingGrant(): array
    {
        $requester = $this->make(Role::SUPER_ADMIN);
        $confirmer = $this->make(Role::MANAGER);
        $target = $this->make(Role::SUPERVISOR);
        $id = $this->actingAs($requester)->postJson("/api/v1/admin/users/{$target->id}/roles", ['add' => ['manager'], 'reason' => 'Uji paralel'])
            ->assertStatus(202)->json('changeId');

        return [$requester, $confirmer, $target, $id];
    }

    /** QA-09 (a): fails when `decide()` stops taking `lockForUpdate` on the change row (a cancel would slip in after the confirm read "pending"). */
    public function test_a_cancel_cannot_slip_in_after_a_confirm_has_read_the_change(): void
    {
        $this->seedRoles();
        [$requester, $confirmer, $target, $id] = $this->pendingGrant();

        // The confirm child takes the role lock and the change-row lock, then blocks on the target row held here.
        $holder = DB::connection('pgsql_owner');
        $holder->beginTransaction();
        $holder->selectOne('select id from users where id = ? for update', [$target->id]);
        [$confirmProc, $confirmPipes] = $this->spawn($confirmer->id, $id);
        $this->waitForBlocked(1);

        // The cancel child must queue behind the confirm's lock on the change row. Without that lock it would cancel at once and exit.
        [$cancelProc, $cancelPipes] = $this->spawn($requester->id, $id, 'confirm_child.php', 'cancel');
        $this->waitForBlocked(2, fn () => ! proc_get_status($cancelProc)['running']);
        $holder->commit();

        $confirmOut = trim((string) stream_get_contents($confirmPipes[1]));
        $cancelOut = trim((string) stream_get_contents($cancelPipes[1]));
        proc_close($confirmProc);
        proc_close($cancelProc);

        $this->assertSame('OK applied', $confirmOut);
        $this->assertSame('PROBLEM ROLE_CHANGE_STALE', $cancelOut, 'the cancel saw the applied change');
        $this->assertSame('applied', RoleChangeRequest::findOrFail($id)->status);
        $this->assertSame(1, DB::table('user_role')->where('role_change_request_id', $id)->count());
    }

    /** QA-09 (b): confirm and cancel queued on the same change: exactly one wins and the stored state matches the winner. */
    public function test_confirm_and_cancel_racing_for_one_change_have_one_winner(): void
    {
        $this->seedRoles();
        [$requester, $confirmer, $target, $id] = $this->pendingGrant();

        $out = $this->race('select id from role_change_requests where id = ? for update', [$id], [[$confirmer->id, $id, 'confirm_child.php', 'confirm'], [$requester->id, $id, 'confirm_child.php', 'cancel']]);

        $this->assertContains('PROBLEM ROLE_CHANGE_STALE', $out, implode(' | ', $out));
        $winner = array_values(array_diff($out, ['PROBLEM ROLE_CHANGE_STALE']));
        $this->assertCount(1, $winner, implode(' | ', $out));
        $this->assertContains($winner[0], ['OK applied', 'OK cancelled']);
        $status = RoleChangeRequest::findOrFail($id)->status;
        $this->assertSame('OK '.$status, $winner[0]);
        $this->assertSame($status === 'applied' ? 1 : 0, DB::table('user_role')->where('role_change_request_id', $id)->count());
    }

    public function test_non_uuid_route_params_are_404_not_500(): void
    {
        $this->seedRoles();
        $sa = $this->make(Role::SUPER_ADMIN);
        foreach (['not-a-uuid', '123', str_repeat('a', 80)] as $bad) {
            $this->actingAs($sa)->getJson("/api/v1/admin/users/{$bad}")->assertNotFound();
            $this->actingAs($sa)->patchJson("/api/v1/admin/users/{$bad}", ['name' => 'x'])->assertNotFound();
            $this->actingAs($sa)->postJson("/api/v1/admin/users/{$bad}/roles", [])->assertNotFound();
            $this->actingAs($sa)->postJson("/api/v1/admin/role-changes/{$bad}/confirm")->assertNotFound();
        }
    }

    public function test_search_and_filters_run_on_postgres(): void
    {
        $this->seedRoles();
        $sa = $this->make(Role::SUPER_ADMIN);
        $this->make(Role::SUPERVISOR);
        $this->actingAs($sa)->getJson('/api/v1/admin/users?role=supervisor&active=true&q=50%25_')->assertOk();
        $this->actingAs($sa)->getJson('/api/v1/admin/role-changes?status=pending')->assertOk();
    }
}
