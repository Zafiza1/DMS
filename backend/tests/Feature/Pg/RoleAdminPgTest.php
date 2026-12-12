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
 * a row lock on the change, two child PHP processes (a Super Admin and a Manager) both call the service and block on its
 * `lockForUpdate`, then the parent releases. The loser must see `applied` and fail with ROLE_CHANGE_STALE.
 */
#[Group('pgsql')]
class RoleAdminPgTest extends PgTestCase
{
    /** @var list<string> */
    private array $userIds = [];

    private bool $seededHere = false;

    /** Committed data (the children need it): seed only when the roles are absent, and remove what we added afterwards. */
    private function seedRoles(): void
    {
        if (! DB::table('roles')->exists()) {
            $this->seededHere = true;
            $this->seed(RbacSeeder::class);
        }
    }

    protected function tearDown(): void
    {
        if ($this->userIds !== []) {
            DB::table('personal_access_tokens')->whereIn('tokenable_id', $this->userIds)->delete();
            DB::table('notifications')->whereIn('notifiable_id', $this->userIds)->delete();
            DB::table('user_role')->whereIn('user_id', $this->userIds)->delete();
            DB::table('audit_logs')->whereIn('actor_user_id', $this->userIds)->delete();
            DB::table('role_change_requests')->whereIn('target_user_id', $this->userIds)->delete();
            DB::table('users')->whereIn('id', $this->userIds)->delete();
        }
        if ($this->seededHere) {
            DB::table('role_permission')->delete();
            DB::table('permissions')->delete();
            DB::table('roles')->delete();
        }
        parent::tearDown();
    }

    private function make(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', $role)->firstOrFail()->id);
        $this->userIds[] = $user->id;

        return $user;
    }

    /** @return array{0: resource, 1: array<int, resource>} */
    private function spawn(string $actorId, string $changeId)
    {
        $cfg = config('database.connections.'.config('database.default'));
        $env = array_merge(getenv(), [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_HOST' => (string) $cfg['host'], 'DB_PORT' => (string) $cfg['port'],
            'DB_DATABASE' => (string) $cfg['database'], 'DB_USERNAME' => (string) $cfg['username'], 'DB_PASSWORD' => (string) $cfg['password'],
        ]);
        $proc = proc_open([PHP_BINARY, base_path('tests/Support/confirm_child.php'), $actorId, $changeId], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path(), $env);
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
        usleep(2_500_000); // both children are booted and blocked on the lock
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
