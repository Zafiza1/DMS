<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\LegacyGrants;
use Tests\TestCase;

/**
 * T-090 (APR-0018, ST-01): per-user permission overrides reach the ROUTE layer, not only the model.
 * A `grant` opens a route that the role defaults keep closed; a `revoke` closes one the role normally reaches; both
 * apply to a token that was issued before the override (permissions are read from the tables, never from the token);
 * a grant opens only its own route, nothing next to it.
 * Probe routes (RbacMatrix): POST /requests (request:enter, dist_admin default, 422 on an empty body),
 * POST /plans (plan:build, manager and supervisor default), POST /vehicles (fleet:manage, super_admin and supervisor).
 */
class PermissionOverrideRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        LegacyGrants::attach($user, Role::where('code', $role)->firstOrFail());

        return $user;
    }

    private function override(User $user, string $code, string $effect): void
    {
        DB::table('user_permission_overrides')->insert([
            'user_id' => $user->id,
            'permission_id' => Permission::where('code', $code)->firstOrFail()->id,
            'effect' => $effect,
            'created_at' => now(),
        ]);
    }

    private function httpStatus(string $token, string $method, string $uri): int
    {
        $this->app['auth']->forgetGuards();
        Cache::flush();
        $this->flushHeaders();

        return $this->withToken($token)->json($method, '/api/v1'.$uri, [])->getStatusCode();
    }

    public function test_a_grant_opens_a_route_the_role_defaults_keep_closed_and_only_that_route(): void
    {
        $admin = $this->user(Role::DIST_ADMIN);
        $token = TokenIssuer::issueWeb($admin, 'override')->plainTextToken;
        $this->assertSame(403, $this->httpStatus($token, 'POST', '/plans'), 'baseline: dist_admin cannot build a plan');

        $this->override($admin, 'plan:build', 'grant');

        $this->assertNotContains($this->httpStatus($token, 'POST', '/plans'), [401, 403], 'the grant opens plan building on the old token');
        $this->assertSame(403, $this->httpStatus($token, 'POST', '/vehicles'), 'the grant of plan:build does not open fleet:manage');
    }

    public function test_a_revoke_closes_a_route_the_role_normally_reaches(): void
    {
        $admin = $this->user(Role::DIST_ADMIN);
        $token = TokenIssuer::issueWeb($admin, 'override')->plainTextToken;
        $this->assertSame(422, $this->httpStatus($token, 'POST', '/requests'), 'baseline: dist_admin reaches request entry (empty body is 422)');

        $this->override($admin, 'request:enter', 'revoke');

        $this->assertSame(403, $this->httpStatus($token, 'POST', '/requests'), 'the revoke closes request entry on the old token');
    }

    public function test_revoking_one_permission_leaves_the_other_routes_of_the_role_open(): void
    {
        $supervisor = $this->user(Role::SUPERVISOR);
        $token = TokenIssuer::issueWeb($supervisor, 'override')->plainTextToken;
        $this->assertNotContains($this->httpStatus($token, 'POST', '/plans'), [401, 403]);
        $this->assertNotContains($this->httpStatus($token, 'POST', '/vehicles'), [401, 403]);

        $this->override($supervisor, 'plan:build', 'revoke');

        $this->assertSame(403, $this->httpStatus($token, 'POST', '/plans'));
        $this->assertNotContains($this->httpStatus($token, 'POST', '/vehicles'), [401, 403], 'fleet:manage is untouched by the plan:build revoke');
    }

    public function test_an_override_on_one_user_does_not_leak_to_another_user_of_the_same_role(): void
    {
        $first = $this->user(Role::DIST_ADMIN);
        $second = $this->user(Role::DIST_ADMIN);
        $this->override($first, 'plan:build', 'grant');

        $secondToken = TokenIssuer::issueWeb($second, 'override')->plainTextToken;
        $this->assertSame(403, $this->httpStatus($secondToken, 'POST', '/plans'));
    }
}
