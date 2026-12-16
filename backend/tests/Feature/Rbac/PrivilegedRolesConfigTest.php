<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use Database\Seeders\RbacSeeder;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Auth\AuthTokenTestCase;
use Tests\Support\LegacyGrants;

/** T-049 (T-051 review F5, T-045 review F11): privileged_roles names only existing, active roles. */
class PrivilegedRolesConfigTest extends AuthTokenTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_every_configured_privileged_role_code_exists_and_is_active(): void
    {
        $configured = (array) config('sanctum.privileged_roles');

        $this->assertNotEmpty($configured);
        foreach ($configured as $code) {
            $role = Role::where('code', $code)->first();
            $this->assertNotNull($role, "privileged role '{$code}' must exist in roles");
            $this->assertNull($role->retired_at, "privileged role '{$code}' must not be retired");
        }
        $this->assertEqualsCanonicalizing([Role::SUPER_ADMIN, Role::MANAGER], $configured);
        $this->assertNotContains(RetiredRoles::ADMIN, $configured);
    }

    public function test_retired_role_is_not_treated_as_privileged(): void
    {
        // Even if a retired code were configured as privileged, its holder keeps the normal 60 min idle limit.
        config(['sanctum.privileged_roles' => [RetiredRoles::ADMIN]]);
        $token = $this->loginToken($this->userWithRole(RetiredRoles::ADMIN));

        $this->me($token)->assertOk();
        $this->travel(45)->minutes(); // over the privileged 30 min, under the normal 60 min
        $this->me($token)->assertOk();
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_retired_code_with_null_retired_at_and_unknown_code_are_not_privileged(): void
    {
        // An unseeded old database: the retired code exists without retired_at; and an unknown code.
        LegacyGrants::unretire(RetiredRoles::ADMIN);
        config(['sanctum.privileged_roles' => [RetiredRoles::ADMIN, 'ghost']]);

        foreach ([RetiredRoles::ADMIN, 'ghost'] as $code) {
            $token = $this->loginToken($this->userWithRole($code));
            $this->me($token)->assertOk();
            $this->travel(45)->minutes();
            $this->me($token)->assertOk();
            $this->travelBack();
        }
    }

    public function test_active_privileged_roles_still_idle_out_at_30_minutes(): void
    {
        foreach ([Role::SUPER_ADMIN, Role::MANAGER] as $code) {
            $token = $this->loginToken($this->userWithRole($code));
            $this->me($token)->assertOk();
            $this->travel(31)->minutes();
            $this->me($token)->assertStatus(401);
            $this->travelBack();
        }
    }
}
