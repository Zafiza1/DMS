<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\LegacyGrants;
use Tests\TestCase;

/** T-023: RBAC for plans, plan changes, fleet master data and cargo rules (SECURITY-PLAN §5, APR-0005 D-04/D-05). */
class PlanningAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** The six active roles plus the seven retired ones: a retired role must never authorize anything. */
    private const ROLES = [
        Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN, Role::DRIVER, Role::HELPER,
        RetiredRoles::REQUESTER, RetiredRoles::APPROVER, RetiredRoles::PLANNER, RetiredRoles::FLEET_COORDINATOR,
        RetiredRoles::WAREHOUSE, RetiredRoles::ADMIN, RetiredRoles::AUDITOR,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        LegacyGrants::attach($user, Role::where('code', $role)->firstOrFail());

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
        $viewers = [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN];
        $builders = [Role::SUPERVISOR, Role::MANAGER];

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
        $plan = $this->plan($status);

        $this->assertOnlyRoles($allowed, fn (User $user) => $user->can($ability, $plan), $ability);
    }

    /** A plan in the given status; submitted plans always record their submitter (set by the submit action). */
    private function plan(string $status): DistributionPlan
    {
        $submitted = in_array($status, ['pending_approval', 'active', 'superseded'], true);

        return DistributionPlan::factory()->create([
            'status' => $status,
            'submitted_by' => $submitted ? User::factory()->create()->id : null,
        ]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function everyPlanAbility(): array
    {
        return [
            'view' => ['view', 'draft'], 'update' => ['update', 'draft'], 'submit' => ['submit', 'draft'],
            'validate' => ['validate', 'draft'], 'approve' => ['approve', 'pending_approval'],
            'reject' => ['reject', 'pending_approval'], 'cancel draft' => ['cancel', 'draft'],
            'cancel active' => ['cancel', 'active'], 'requestChange' => ['requestChange', 'active'],
        ];
    }

    #[DataProvider('everyPlanAbility')]
    public function test_inactive_users_are_denied_every_plan_ability(string $ability, string $status): void
    {
        $plan = $this->plan($status);

        $this->assertOnlyRoles([], function (User $user) use ($ability, $plan) {
            $user->update(['is_active' => false]);

            return $user->can($ability, $plan);
        }, "inactive {$ability}");
    }

    public function test_inactive_users_are_denied_fleet_rules_and_change_abilities(): void
    {
        $vehicle = Vehicle::factory()->create();
        $rule = CargoCompatibilityRule::query()->firstOrFail();
        $requester = $this->userWithRole(Role::SUPERVISOR);
        $change = PlanChangeRequest::create([
            'plan_id' => DistributionPlan::factory()->active()->create()->id, 'kind' => 'qty', 'reason' => 'x',
            'proposed_change' => [], 'requested_by' => $requester->id, 'requested_at' => now(),
        ])->fresh();

        $this->assertOnlyRoles([], function (User $user) use ($vehicle, $rule, $change) {
            $user->update(['is_active' => false]);

            return $user->can('create', DistributionPlan::class) || $user->can('viewAny', Vehicle::class)
                || $user->can('create', Vehicle::class) || $user->can('update', $vehicle)
                || $user->can('viewAny', CargoCompatibilityRule::class) || $user->can('update', $rule)
                || $user->can('decide', $change) || $user->can('view', $change);
        }, 'inactive fleet/rules/change');

        $requester->update(['is_active' => false]);
        $this->assertFalse($requester->can('cancel', $change), 'inactive requester cannot cancel');
    }

    /** @return array<string, array{0: string}> */
    public static function closedPlanStatuses(): array
    {
        return ['superseded' => ['superseded'], 'cancelled' => ['cancelled']];
    }

    #[DataProvider('closedPlanStatuses')]
    public function test_closed_plans_allow_nothing_but_viewing(string $status): void
    {
        $plan = $this->plan($status);

        foreach (['update', 'submit', 'validate', 'approve', 'reject', 'cancel', 'requestChange'] as $ability) {
            $this->assertOnlyRoles([], fn (User $user) => $user->can($ability, $plan), "{$ability} on {$status}");
        }
    }

    public function test_builders_may_withdraw_a_pending_plan_and_validate_it_but_not_an_active_one(): void
    {
        $pending = $this->plan('pending_approval');
        $active = $this->plan('active');

        $this->assertOnlyRoles([Role::SUPERVISOR, Role::MANAGER], fn (User $user) => $user->can('cancel', $pending), 'cancel pending');
        $this->assertOnlyRoles([], fn (User $user) => $user->can('validate', $active), 'validate active');
    }

    public function test_pending_plan_without_recorded_submitter_cannot_be_approved(): void
    {
        $plan = DistributionPlan::factory()->create(['status' => 'pending_approval', 'submitted_by' => null]);

        $this->assertFalse($this->userWithRole(Role::MANAGER)->can('approve', $plan));
    }

    public function test_user_with_supervisor_and_manager_roles_approves_only_plans_of_others(): void
    {
        // Decision (T-023): SoD is per plan, not per role combination.
        $dual = $this->userWithRole(Role::SUPERVISOR);
        $dual->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());

        $theirs = $this->plan('pending_approval');
        $ownBuilt = DistributionPlan::factory()->create(['status' => 'pending_approval', 'created_by' => $dual->id, 'submitted_by' => User::factory()->create()->id]);
        $ownSubmitted = DistributionPlan::factory()->create(['status' => 'pending_approval', 'submitted_by' => $dual->id]);

        $this->assertTrue($dual->can('approve', $theirs));
        $this->assertFalse($dual->can('approve', $ownBuilt));
        $this->assertFalse($dual->can('approve', $ownSubmitted));
    }

    public function test_decided_or_withdrawn_change_requests_are_final(): void
    {
        $requester = $this->userWithRole(Role::SUPERVISOR);

        foreach (['rejected', 'cancelled'] as $status) {
            $change = PlanChangeRequest::create([
                'plan_id' => DistributionPlan::factory()->active()->create()->id, 'kind' => 'qty', 'reason' => 'x',
                'proposed_change' => [], 'requested_by' => $requester->id, 'requested_at' => now(), 'status' => $status,
            ]);

            $this->assertOnlyRoles([], fn (User $user) => $user->can('decide', $change), "decide {$status}");
            $this->assertFalse($requester->can('cancel', $change), "cancel {$status}");
        }
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_demo_accounts_are_not_seeded_in_production(): void
    {
        DB::table('user_role')->delete();
        User::query()->delete();
        $this->app['env'] = 'production';

        $this->withSuperAdminPassword(fn () => $this->app->make(DmsSeeder::class)->run()); // direct call: db:seed would prompt in production

        // APR-0018: only the primary Super Admin, no demo account.
        $this->assertSame(['superadmin'], User::pluck('username')->all());
        $this->assertSame(13, Role::count(), 'reference data is still seeded: six active and seven retired roles');
    }

    public function test_plan_create_matrix(): void
    {
        $this->assertOnlyRoles([Role::SUPERVISOR, Role::MANAGER], fn (User $user) => $user->can('create', DistributionPlan::class), 'create');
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
        $planner = $this->userWithRole(Role::SUPERVISOR);
        $plan = DistributionPlan::factory()->active()->create();
        $change = PlanChangeRequest::create([
            'plan_id' => $plan->id, 'kind' => 'vehicle', 'reason' => 'Truk mogok', 'proposed_change' => [],
            'requested_by' => $planner->id, 'requested_at' => now(),
        ])->fresh();

        $this->assertOnlyRoles([Role::MANAGER], fn (User $user) => $user->can('decide', $change), 'decide');
        $this->assertTrue($planner->can('cancel', $change));
        $this->assertFalse($this->userWithRole(Role::SUPERVISOR)->can('cancel', $change), 'only the requester cancels');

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
        $readers = [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN];
        $maintainers = [Role::SUPER_ADMIN, Role::SUPERVISOR];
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
            [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN],
            fn (User $user) => $user->can('viewAny', CargoCompatibilityRule::class),
            'viewAny rules'
        );
        $this->assertOnlyRoles([Role::MANAGER], fn (User $user) => $user->can('update', $rule), 'update rule');
        $this->assertOnlyRoles([], fn (User $user) => $user->can('create', CargoCompatibilityRule::class), 'create rule');
        $this->assertOnlyRoles([], fn (User $user) => $user->can('delete', $rule), 'delete rule');
    }

    public function test_permission_catalog_keeps_manager_only_decisions_away_from_super_admin(): void
    {
        $admin = Role::where('code', Role::SUPER_ADMIN)->firstOrFail()->permissions()->pluck('code')->all();
        $manager = Role::where('code', Role::MANAGER)->firstOrFail()->permissions()->pluck('code')->all();

        foreach (['plan:approve', 'plan_change:approve', 'cargo_rules:manage'] as $code) {
            $this->assertNotContains($code, $admin);
            $this->assertContains($code, $manager);
        }
        $this->assertContains('fleet:manage', $admin);
    }
}
