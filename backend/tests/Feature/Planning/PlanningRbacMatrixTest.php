<?php

namespace Tests\Feature\Planning;

use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Rbac\RbacMatrix;
use Tests\Feature\Rbac\RunsRbacMatrix;
use Tests\TestCase;

/**
 * T-034 -> T-050: HTTP-level RBAC matrix for the planning, fleet, cargo-rule and plan-change endpoints, rewritten for
 * the six roles of CR-0001 (SECURITY-PLAN §5.1: `plan:*`, `plan_change:*`, `fleet:*`, `cargo_rules:*`).
 *
 * The allowed roles come from the single matrix, RbacMatrix::routes() (rows of group `planning`), and each row names
 * the EXACT success status, so a role that is allowed must reach the action and succeed, everyone else 403
 * (401 without a token, the seven retired roles 403, deactivated users 401 or 403). Calls carry real Bearer web
 * tokens. The generic coverage (every route has a row) lives in RouteRbacMatrixTest.
 *
 * Rewritten for the new roles: planner and fleet_coordinator became supervisor, approver/warehouse/admin/auditor/
 * requester are retired and now asserted denied, driver and helper (field roles) are asserted denied on every
 * office route, dist_admin reads plans and fleet but builds nothing.
 */
class PlanningRbacMatrixTest extends TestCase
{
    use RefreshDatabase;
    use RunsRbacMatrix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPrincipals();
    }

    /** @return array<string, array{0: string, 1: int}> */
    public static function endpoints(): array
    {
        $out = [];
        foreach (RbacMatrix::routes() as $key => $row) {
            if ($row['group'] !== 'planning') {
                continue;
            }
            foreach ($row['cases'] as $i => $case) {
                $out["{$key} [{$case['label']}]"] = [$key, $i];
            }
        }

        return $out;
    }

    #[DataProvider('endpoints')]
    public function test_every_principal_gets_the_expected_status(string $key, int $caseIndex): void
    {
        $row = RbacMatrix::routes()[$key];
        $case = $row['cases'][$caseIndex];

        $this->assertNotNull($case['ok'], "{$key}: planning rows must name the exact success status");
        $this->assertMatrixCase($this->runCase($key, $row['kind'], $case), $case['gap']);
    }

    public function test_the_field_roles_and_retired_roles_reach_nothing_in_planning(): void
    {
        $this->assertNotSame([], self::endpoints());
        foreach (RbacMatrix::routes() as $key => $row) {
            if ($row['group'] !== 'planning') {
                continue;
            }
            foreach ($row['cases'] as $case) {
                $this->assertNotContains(Role::DRIVER, $case['roles'], "{$key}: driver is a field role");
                $this->assertNotContains(Role::HELPER, $case['roles'], "{$key}: helper is a field role");
            }
        }
    }

    public function test_deactivated_users_are_denied_even_where_their_role_is_allowed(): void
    {
        $plan = $this->buildPlan('draft', false)['plan'];

        foreach (['inactive_manager', 'inactive_supervisor', 'inactive_super_admin'] as $name) {
            foreach (['/plans', "/plans/{$plan->id}", '/vehicles', '/cargo-rules'] as $uri) {
                $status = $this->callAs($name, 'GET', $uri)->getStatusCode();
                $this->assertContains($status, [401, 403], "GET {$uri} as {$name}");
            }
        }
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function routesThatDoNotExist(): array
    {
        return [
            'delete vehicle' => ['DELETE', '/vehicles/{vehicle}'],
            'delete crew member' => ['DELETE', '/crew/{crewMember}'],
            'delete plan' => ['DELETE', '/plans/{plan}'],
            'create cargo rule' => ['POST', '/cargo-rules'],
            'delete cargo rule' => ['DELETE', '/cargo-rules/{rule}'],
            'delete plan change' => ['DELETE', '/plan-changes/{planChange}'],
        ];
    }

    #[DataProvider('routesThatDoNotExist')]
    public function test_destructive_routes_do_not_exist_for_any_role(string $method, string $path): void
    {
        $fixture = $this->build(['plan' => 'active', 'change' => true], $path.'/{plan}/{planChange}/{vehicle}/{crewMember}/{rule}');
        $uri = $this->fill($path, $fixture);

        foreach ([Role::MANAGER, Role::SUPER_ADMIN, Role::SUPERVISOR] as $role) {
            $this->assertSame(405, $this->callAs($role, $method, $uri)->getStatusCode(), "{$method} {$uri} as {$role}");
        }
        $this->assertNotNull(DistributionPlan::find($fixture['plan']));
        $this->assertSame(10, CargoCompatibilityRule::count());
    }
}
