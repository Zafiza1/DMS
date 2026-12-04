<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-023: RBAC for plans, plan changes, fleet master data and cargo rules (SECURITY-PLAN §5, APR-0005 D-04/D-05). */
class PlanningAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = [
        Role::REQUESTER, Role::APPROVER, Role::PLANNER, Role::FLEET_COORDINATOR,
        Role::WAREHOUSE, Role::DRIVER, Role::ADMIN, Role::MANAGER, Role::AUDITOR,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', $role)->firstOrFail());

        return $user;
    }

    /** @param  string[]  $allowed */
    private function assertOnlyRoles(array $allowed, callable $check, string $ability): void
    {
        foreach (self::ROLES as $role) {
            $this->assertSame(
                in_array($role, $allowed, true),
                $check($this->userWithRole($role)),
                "role {$role} on {$ability}"
            );
        }
    }

    /** @return array<string, array{0: string, 1: string[], 2: string}> */
    public static function planAbilities(): array
    {
        $viewers = [Role::PLANNER, Role::MANAGER, Role::ADMIN, Role::AUDITOR, Role::FLEET_COORDINATOR, Role::WAREHOUSE];
        $builders = [Role::PLANNER, Role::MANAGER];

        return [
            'view draft' => ['view', $viewers, 'draft'],
            'update draft' => ['update', $builders, 'draft'],
            'submit draft' => ['submit', $builders, 'draft'],
            'validate pending' => ['validate', $builders, 'pending_approval'],
            'approve pending' => ['approve', [Role::MANAGER], 'pending_approval'],
            'reject pending' => ['reject', [Role::MANAGER], 'pending_approval'],
            'cancel draft' => ['cancel', $builders, 'draft'],
            'cancel active' => ['cancel', [Role::MANAGER], 'active'],
            'request change on active' => ['requestChange', $builders, 'active'],
            'update active (immutable)' => ['update', [], 'active'],
            'approve draft (not submitted)' => ['approve', [], 'draft'],
            'request change on draft' => ['requestChange', [], 'draft'],
        ];
    }

    /** @param  string[]  $allowed */
    #[DataProvider('planAbilities')]
    public function test_plan_ability_matrix(string $ability, array $allowed, string $status): void
    {
        $plan = DistributionPlan::factory()->create(['status' => $status]);

        $this->assertOnlyRoles($allowed, fn (User $user) => $user->can($ability, $plan), $ability);
    }

    public function test_plan_create_matrix(): void
    {
        $this->assertOnlyRoles([Role::PLANNER, Role::MANAGER], fn (User $user) => $user->can('create', DistributionPlan::class), 'create');
    }

    public function test_manager_cannot_approve_a_plan_they_built_or_submitted(): void
    {
        $manager = $this->userWithRole(Role::MANAGER);

        $built = DistributionPlan::factory()->create(['status' => 'pending_approval', 'created_by' => $manager->id]);
        $submitted = DistributionPlan::factory()->create(['status' => 'pending_approval', 'submitted_by' => $manager->id]);

        $this->assertFalse($manager->can('approve', $built));
        $this->assertFalse($manager->can('approve', $submitted));
        $this->assertFalse($manager->can('reject', $built));
    }

    public function test_inactive_manager_cannot_approve(): void
    {
        $manager = $this->userWithRole(Role::MANAGER);
        $manager->update(['is_active' => false]);

        $this->assertFalse($manager->can('approve', DistributionPlan::factory()->create(['status' => 'pending_approval'])));
    }

    public function test_change_request_decided_by_manager_other_than_requester(): void
    {
        $planner = $this->userWithRole(Role::PLANNER);
        $plan = DistributionPlan::factory()->active()->create();
        $change = PlanChangeRequest::create([
            'plan_id' => $plan->id, 'kind' => 'vehicle', 'reason' => 'Truk mogok', 'proposed_change' => [],
            'requested_by' => $planner->id, 'requested_at' => now(),
        ])->fresh();

        $this->assertOnlyRoles([Role::MANAGER], fn (User $user) => $user->can('decide', $change), 'decide');
        $this->assertTrue($planner->can('cancel', $change));
        $this->assertFalse($this->userWithRole(Role::PLANNER)->can('cancel', $change), 'only the requester cancels');

        $managerRequester = $this->userWithRole(Role::MANAGER);
        $own = PlanChangeRequest::create([
            'plan_id' => $plan->id, 'kind' => 'qty', 'reason' => 'Stok kurang', 'proposed_change' => [],
            'requested_by' => $managerRequester->id, 'requested_at' => now(),
        ])->fresh();
        $this->assertFalse($managerRequester->can('decide', $own));

        $change->update(['status' => 'approved']);
        $this->assertFalse($this->userWithRole(Role::MANAGER)->can('decide', $change->fresh()), 'decided once');
    }

    public function test_fleet_master_data_matrix(): void
    {
        $readers = [Role::FLEET_COORDINATOR, Role::ADMIN, Role::PLANNER, Role::MANAGER, Role::AUDITOR];
        $maintainers = [Role::FLEET_COORDINATOR, Role::ADMIN];
        $vehicle = Vehicle::factory()->create();
        $crew = CrewMember::factory()->create();

        foreach ([[Vehicle::class, $vehicle], [CrewMember::class, $crew]] as [$class, $record]) {
            $this->assertOnlyRoles($readers, fn (User $user) => $user->can('viewAny', $class), "viewAny {$class}");
            $this->assertOnlyRoles($maintainers, fn (User $user) => $user->can('create', $class), "create {$class}");
            $this->assertOnlyRoles($maintainers, fn (User $user) => $user->can('update', $record), "update {$class}");
            $this->assertOnlyRoles([], fn (User $user) => $user->can('delete', $record), "delete {$class}");
        }
    }

    public function test_cargo_rules_are_edited_by_manager_only_and_never_added_or_removed(): void
    {
        $rule = CargoCompatibilityRule::query()->firstOrFail();

        $this->assertOnlyRoles(
            [Role::PLANNER, Role::MANAGER, Role::ADMIN, Role::AUDITOR, Role::FLEET_COORDINATOR],
            fn (User $user) => $user->can('viewAny', CargoCompatibilityRule::class),
            'viewAny rules'
        );
        $this->assertOnlyRoles([Role::MANAGER], fn (User $user) => $user->can('update', $rule), 'update rule');
        $this->assertOnlyRoles([], fn (User $user) => $user->can('create', CargoCompatibilityRule::class), 'create rule');
        $this->assertOnlyRoles([], fn (User $user) => $user->can('delete', $rule), 'delete rule');
    }

    public function test_permission_catalog_keeps_manager_only_decisions_away_from_admin(): void
    {
        $admin = Role::where('code', Role::ADMIN)->firstOrFail()->permissions()->pluck('code')->all();
        $manager = Role::where('code', Role::MANAGER)->firstOrFail()->permissions()->pluck('code')->all();

        foreach (['plan:approve', 'plan_change:approve', 'cargo_rules:manage'] as $code) {
            $this->assertNotContains($code, $admin);
            $this->assertContains($code, $manager);
        }
        $this->assertContains('fleet:manage', $admin);
    }
}
