<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LegacyGrants;
use Tests\TestCase;

/**
 * T-034: HTTP-level RBAC matrix (SECURITY-PLAN §5; backlog §7a "every controller action calls authorize").
 * Every planning, fleet, cargo-rule and plan-change endpoint is called by every role, by deactivated users
 * and anonymously. Allowed principals must reach the action (exact success status); everyone else gets 403
 * (401 without a session). Each call runs in a savepoint that is rolled back, so one fixture serves all principals.
 */
class PlanningRbacMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** Six active roles plus the seven retired ones (a retired role must be denied everywhere). T-050 rewrites this matrix. */
    private const ALL_ROLES = [
        Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN, Role::DRIVER, Role::HELPER,
        RetiredRoles::REQUESTER, RetiredRoles::APPROVER, RetiredRoles::PLANNER, RetiredRoles::FLEET_COORDINATOR,
        RetiredRoles::WAREHOUSE, RetiredRoles::ADMIN, RetiredRoles::AUDITOR,
    ];

    /** Roles that read plans / changes (DistributionPlanPolicy::VIEWERS). */
    private const PLAN_VIEWERS = [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN];

    private const BUILDERS = [Role::SUPERVISOR, Role::MANAGER];

    private const FLEET_READERS = [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN];

    private const FLEET_MAINTAINERS = [Role::SUPER_ADMIN, Role::SUPERVISOR];

    private const RULE_READERS = [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN];

    /** @var array<string, User|null> role code, "inactive_<role>" or "anonymous" => principal */
    private array $principals = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);

        foreach (self::ALL_ROLES as $role) {
            $this->principals[$role] = $this->userWithRole($role);
        }
        foreach ([Role::MANAGER, Role::SUPERVISOR, Role::SUPER_ADMIN] as $role) {
            $this->principals["inactive_{$role}"] = $this->userWithRole($role, false);
        }
        $this->principals['anonymous'] = null;
    }

    private function userWithRole(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        LegacyGrants::attach($user, Role::where('code', $role)->firstOrFail());

        return $user;
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: string, 4: string[], 5: int}> */
    public static function endpoints(): array
    {
        $rows = [
            // [name, plan state, method, uri, payload key, allowed roles, success status]
            ['list vehicles', 'draft', 'GET', '/vehicles', 'none', self::FLEET_READERS, 200],
            ['show vehicle', 'draft', 'GET', '/vehicles/{vehicle}', 'none', self::FLEET_READERS, 200],
            ['vehicle availability', 'draft', 'GET', '/vehicles/{vehicle}/availability?date=2026-12-10', 'none', self::FLEET_READERS, 200],
            ['create vehicle', 'draft', 'POST', '/vehicles', 'vehicle_create', self::FLEET_MAINTAINERS, 201],
            ['update vehicle', 'draft', 'PATCH', '/vehicles/{vehicle}', 'vehicle_patch', self::FLEET_MAINTAINERS, 200],
            ['change vehicle status', 'draft', 'POST', '/vehicles/{vehicle}/status', 'vehicle_status', self::FLEET_MAINTAINERS, 200],
            ['list crew', 'draft', 'GET', '/crew', 'none', self::FLEET_READERS, 200],
            ['show crew member', 'draft', 'GET', '/crew/{crew}', 'none', self::FLEET_READERS, 200],
            ['create crew member', 'draft', 'POST', '/crew', 'crew_create', self::FLEET_MAINTAINERS, 201],
            ['update crew member', 'draft', 'PATCH', '/crew/{crew}', 'crew_patch', self::FLEET_MAINTAINERS, 200],

            ['list plans', 'draft', 'GET', '/plans', 'none', self::PLAN_VIEWERS, 200],
            ['show plan', 'draft', 'GET', '/plans/{plan}', 'none', self::PLAN_VIEWERS, 200],
            ['create plan', 'draft', 'POST', '/plans', 'plan_create', self::BUILDERS, 201],
            ['update draft plan', 'draft', 'PATCH', '/plans/{plan}', 'plan_patch', self::BUILDERS, 200],
            ['validate draft plan', 'draft', 'POST', '/plans/{plan}/validate', 'none', self::BUILDERS, 200],
            ['validate pending plan', 'pending', 'POST', '/plans/{plan}/validate', 'none', self::BUILDERS, 200],
            ['submit draft plan', 'draft', 'POST', '/plans/{plan}/submit', 'none', self::BUILDERS, 200],
            ['approve pending plan', 'pending', 'POST', '/plans/{plan}/approve', 'approve', [Role::MANAGER], 200],
            ['reject pending plan', 'pending', 'POST', '/plans/{plan}/reject', 'note', [Role::MANAGER], 200],
            ['cancel draft plan', 'draft', 'POST', '/plans/{plan}/cancel', 'note', self::BUILDERS, 200],
            ['cancel pending plan', 'pending', 'POST', '/plans/{plan}/cancel', 'note', self::BUILDERS, 200],
            ['cancel active plan', 'active', 'POST', '/plans/{plan}/cancel', 'note', [Role::MANAGER], 200],
            ['plan versions', 'active', 'GET', '/plans/{plan}/versions', 'none', self::PLAN_VIEWERS, 200],

            ['list plan changes', 'active', 'GET', '/plans/{plan}/changes', 'none', self::PLAN_VIEWERS, 200],
            ['request plan change', 'active', 'POST', '/plans/{plan}/changes', 'change_create', self::BUILDERS, 201],
            ['show plan change', 'active', 'GET', '/plan-changes/{change}', 'none', self::PLAN_VIEWERS, 200],
            ['approve plan change', 'active', 'POST', '/plan-changes/{change}/approve', 'none', [Role::MANAGER], 200],
            ['reject plan change', 'active', 'POST', '/plan-changes/{change}/reject', 'note', [Role::MANAGER], 200],
            ['cancel plan change (requester only)', 'active', 'POST', '/plan-changes/{change}/cancel', 'none', [Role::SUPERVISOR], 200],

            ['list cargo rules', 'draft', 'GET', '/cargo-rules', 'none', self::RULE_READERS, 200],
            ['update cargo rule', 'draft', 'PATCH', '/cargo-rules/{rule}', 'rule_patch', [Role::MANAGER], 200],
        ];

        $cases = [];
        foreach ($rows as [$name, $state, $method, $uri, $payload, $allowed, $ok]) {
            $cases[$name] = [$state, $method, $uri, $payload, $allowed, $ok];
        }

        return $cases;
    }

    /** @param  string[]  $allowed */
    #[DataProvider('endpoints')]
    public function test_every_principal_gets_the_expected_status(string $state, string $method, string $uri, string $payloadKey, array $allowed, int $ok): void
    {
        $fixture = $this->fixture($state, str_contains($uri, '{change}'));
        $uri = str_replace(
            ['{plan}', '{vehicle}', '{crew}', '{rule}', '{change}'],
            [$fixture['plan']->id, $fixture['vehicle']->id, $fixture['crew']->id, $fixture['rule']->id, $fixture['change']?->id ?? 'none'],
            $uri
        );
        $payload = $this->payload($payloadKey, $fixture);

        foreach ($this->principals as $name => $user) {
            $expected = match (true) {
                $user === null => 401,
                in_array($name, $allowed, true) => $ok,
                default => 403,
            };

            DB::beginTransaction();
            try {
                $this->app['auth']->forgetGuards();
                if ($user !== null) {
                    $this->actingAs($user);
                }
                $response = $this->json($method, '/api/v1'.$uri, $payload);

                $this->assertSame($expected, $response->getStatusCode(), "{$method} {$uri} as {$name}: ".$response->getContent());
            } finally {
                DB::rollBack();
            }
        }
    }

    public function test_deactivated_users_are_denied_even_where_their_role_is_allowed(): void
    {
        $fixture = $this->fixture('draft');

        foreach (['inactive_manager', 'inactive_supervisor', 'inactive_super_admin'] as $name) {
            $this->actingAs($this->principals[$name]);
            $this->getJson('/api/v1/plans')->assertForbidden();
            $this->getJson("/api/v1/plans/{$fixture['plan']->id}")->assertForbidden();
            $this->getJson('/api/v1/vehicles')->assertForbidden();
            $this->getJson('/api/v1/cargo-rules')->assertForbidden();
        }
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function routesThatDoNotExist(): array
    {
        return [
            'delete vehicle' => ['DELETE', '/vehicles/{vehicle}'],
            'delete crew member' => ['DELETE', '/crew/{crew}'],
            'delete plan' => ['DELETE', '/plans/{plan}'],
            'create cargo rule' => ['POST', '/cargo-rules'],
            'delete cargo rule' => ['DELETE', '/cargo-rules/{rule}'],
            'delete plan change' => ['DELETE', '/plan-changes/{change}'],
        ];
    }

    #[DataProvider('routesThatDoNotExist')]
    public function test_destructive_routes_do_not_exist_for_any_role(string $method, string $uri): void
    {
        $fixture = $this->fixture('active', true);
        $uri = str_replace(
            ['{plan}', '{vehicle}', '{crew}', '{rule}', '{change}'],
            [$fixture['plan']->id, $fixture['vehicle']->id, $fixture['crew']->id, $fixture['rule']->id, $fixture['change']->id],
            $uri
        );

        foreach ([Role::MANAGER, Role::SUPER_ADMIN, Role::SUPERVISOR] as $role) {
            $this->actingAs($this->principals[$role])->json($method, '/api/v1'.$uri)->assertStatus(405);
        }
        $this->assertNotNull(DistributionPlan::find($fixture['plan']->id));
        $this->assertSame(10, CargoCompatibilityRule::count());
    }

    /**
     * Plan in the requested state, built by the planner principal (so the other manager approves,
     * and the planner is the requester of the change).
     *
     * @return array{plan: DistributionPlan, vehicle: Vehicle, crew: CrewMember, rule: CargoCompatibilityRule, change: ?PlanChangeRequest, request: DistributionRequest, spare: DistributionRequest, replacement: Vehicle}
     */
    private function fixture(string $state, bool $withChange = false): array
    {
        $planner = $this->principals[Role::SUPERVISOR];
        $manager = $this->principals[Role::MANAGER];
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $spare = DistributionRequest::factory()->withCargo(10, 'general', 50)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $replacement = Vehicle::factory()->create(['capacity_weight_kg' => 3000]);

        $id = $this->actingAs($planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        if ($state !== 'draft') {
            $this->actingAs($planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        }
        if ($state === 'active') {
            $this->actingAs($manager)->postJson("/api/v1/plans/{$id}/approve", [
                'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
            ])->assertOk();
        }

        $plan = DistributionPlan::findOrFail($id);
        $change = null;
        if ($withChange) {
            $changeId = $this->actingAs($planner)->postJson("/api/v1/plans/{$id}/changes", [
                'kind' => 'vehicle', 'reason' => 'Truk utama masuk bengkel', 'base_version' => $plan->version,
                'trips' => [['trip_id' => $plan->trips()->firstOrFail()->id, 'vehicle_id' => $replacement->id]],
            ])->assertCreated()->json('data.id');
            $change = PlanChangeRequest::findOrFail($changeId);
        }

        return [
            'plan' => $plan, 'vehicle' => $vehicle, 'crew' => CrewMember::factory()->create(),
            'rule' => CargoCompatibilityRule::query()->orderBy('id')->firstOrFail(),
            'change' => $change, 'request' => $request, 'spare' => $spare, 'replacement' => $replacement,
        ];
    }

    /** @param  array<string, mixed>  $fixture */
    private function payload(string $key, array $fixture): array
    {
        $spare = $fixture['spare'];
        $own = $fixture['request'];

        return match ($key) {
            'none' => [],
            'note' => ['note' => 'Catatan uji matriks RBAC'],
            'approve' => ['expected_updated_at' => $fixture['plan']->updated_at->toIso8601String()],
            'vehicle_create' => [
                'plate_no' => 'B 9999 RBAC', 'type' => 'box_truck', 'ownership' => 'own',
                'capacity_weight_kg' => 2000, 'eligible_cargo' => ['general'],
            ],
            'vehicle_patch' => ['capacity_weight_kg' => 2500],
            'vehicle_status' => ['status' => 'maintenance'],
            'crew_create' => ['name' => 'Matriks Helper', 'role' => 'helper'],
            'crew_patch' => ['phone' => '0812000111'],
            'rule_patch' => ['note' => 'Catatan uji matriks RBAC'],
            'plan_create' => [
                'shipments' => [['key' => 's1', 'distribution_request_id' => $spare->id, 'planned_qty' => [['request_item_id' => $spare->items->first()->id, 'qty' => 10]]]],
                'trips' => [],
            ],
            'plan_patch' => [
                'expected_updated_at' => $fixture['plan']->updated_at->toIso8601String(),
                'shipments' => [['key' => 's1', 'distribution_request_id' => $own->id, 'planned_qty' => [['request_item_id' => $own->items->first()->id, 'qty' => 100]]]],
                'trips' => [],
            ],
            'change_create' => [
                'kind' => 'vehicle', 'reason' => 'Truk utama masuk bengkel', 'base_version' => $fixture['plan']->version,
                'trips' => [['trip_id' => $fixture['plan']->trips()->firstOrFail()->id, 'vehicle_id' => $fixture['replacement']->id]],
            ],
        };
    }
}
