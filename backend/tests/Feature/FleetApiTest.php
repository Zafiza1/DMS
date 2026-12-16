<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Services\VehicleAvailability;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-024: fleet master data API (API-SPEC §5.4, FR-020..FR-022, SECURITY-PLAN §5). */
class FleetApiTest extends TestCase
{
    use RefreshDatabase;

    private User $fleet;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->fleet = User::where('email', 'supervisor@dms.local')->firstOrFail();
        // Read-only fleet user (fleet:view without fleet:manage): the Manager.
        $this->planner = User::where('email', 'manager@dms.local')->firstOrFail();
    }

    private function vehiclePayload(array $overrides = []): array
    {
        return array_merge([
            'plate_no' => 'B 1234 GAS',
            'type' => 'cylinder_truck',
            'ownership' => 'own',
            'capacity_weight_kg' => 4000,
            'capacity_volume_m3' => 18,
            'capacity_dims' => ['length_m' => 6, 'width_m' => 2.3, 'height_m' => 2.4],
            'equipment' => ['cylinder_rack', 'strap'],
            'eligible_cargo' => ['general', 'pressurized_gas'],
        ], $overrides);
    }

    public function test_fleet_coordinator_registers_a_vehicle_and_it_is_audited(): void
    {
        $this->actingAs($this->fleet)->postJson('/api/v1/vehicles', $this->vehiclePayload())
            ->assertCreated()
            ->assertJsonPath('data.plateNo', 'B 1234 GAS')
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.eligibleCargo', ['general', 'pressurized_gas']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.created', 'actor_user_id' => $this->fleet->id]);
    }

    public function test_planner_cannot_register_but_can_list_vehicles(): void
    {
        $this->actingAs($this->planner)->postJson('/api/v1/vehicles', $this->vehiclePayload())->assertForbidden();

        Vehicle::factory()->count(2)->create();
        $this->actingAs($this->planner)->getJson('/api/v1/vehicles')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_requester_cannot_read_fleet_data(): void
    {
        $requester = User::where('email', 'driver@dms.local')->firstOrFail(); // field roles hold no fleet:view

        $this->actingAs($requester)->getJson('/api/v1/vehicles')->assertForbidden();
        $this->actingAs($requester)->getJson('/api/v1/crew')->assertForbidden();
    }

    public function test_duplicate_plate_and_unknown_cargo_class_are_rejected(): void
    {
        Vehicle::factory()->create(['plate_no' => 'B 1234 GAS']);

        $this->actingAs($this->fleet)
            ->postJson('/api/v1/vehicles', $this->vehiclePayload(['eligible_cargo' => ['general', 'explosive']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['plate_no', 'eligible_cargo.1']);

        $this->actingAs($this->fleet)
            ->postJson('/api/v1/vehicles', $this->vehiclePayload(['plate_no' => 'B 9 X', 'eligible_cargo' => [], 'capacity_weight_kg' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['eligible_cargo', 'capacity_weight_kg']);
    }

    public function test_status_is_not_mass_assignable_and_changes_only_via_status_endpoint(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($this->fleet)
            ->patchJson("/api/v1/vehicles/{$vehicle->id}", ['status' => 'retired', 'type' => 'pickup'])
            ->assertOk()
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.type', 'pickup');

        $this->actingAs($this->fleet)
            ->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'assigned'])
            ->assertUnprocessable();

        $this->actingAs($this->fleet)
            ->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'maintenance', 'note' => 'Servis rem'])
            ->assertOk()
            ->assertJsonPath('data.status', 'maintenance');

        $log = AuditLog::where('action', 'vehicle.status_changed')->firstOrFail();
        $this->assertSame('available', $log->before['status']);
        $this->assertSame('Servis rem', $log->after['note']);

        $this->actingAs($this->planner)
            ->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'available'])
            ->assertForbidden();
    }

    public function test_vehicle_in_maintenance_is_unavailable(): void
    {
        $vehicle = Vehicle::factory()->maintenance()->create();

        $this->actingAs($this->planner)
            ->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10&shift=pagi")
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.vehicleStatus', 'maintenance')
            ->assertJsonCount(0, 'data.conflicts');
    }

    public function test_availability_lists_conflicting_trips_by_date_and_shift(): void
    {
        $vehicle = Vehicle::factory()->create();
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'code' => 'TRIP-PAGI']);
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'status' => 'cancelled']);
        Trip::factory()->create(['vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'code' => 'TRIP-DRAFT']); // other plan still a draft: tentative
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-11', 'shift' => null, 'code' => 'TRIP-ALLDAY']);

        $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10&shift=pagi")
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.conflicts.0.tripCode', 'TRIP-DRAFT')
            ->assertJsonPath('data.conflicts.0.committed', false)
            ->assertJsonPath('data.conflicts.1.tripCode', 'TRIP-PAGI')
            ->assertJsonPath('data.conflicts.1.committed', true)
            ->assertJsonCount(2, 'data.conflicts');

        $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10&shift=siang")
            ->assertJsonPath('data.available', true);

        $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-11&shift=siang")
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.conflicts.0.tripCode', 'TRIP-ALLDAY');

        $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    public function test_vehicles_and_crew_cannot_be_deleted_through_the_api(): void
    {
        $vehicle = Vehicle::factory()->create();
        $crew = CrewMember::factory()->create();

        $this->actingAs($this->fleet)->deleteJson("/api/v1/vehicles/{$vehicle->id}")->assertMethodNotAllowed();
        $this->actingAs($this->fleet)->deleteJson("/api/v1/crew/{$crew->id}")->assertMethodNotAllowed();
    }

    public function test_crew_lifecycle_with_driver_licence_and_unique_login_link(): void
    {
        $this->actingAs($this->fleet)->postJson('/api/v1/crew', ['name' => 'Budi', 'role' => 'driver'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['license_no']);

        $login = $this->userWithRole(Role::DRIVER);
        $id = $this->actingAs($this->fleet)->postJson('/api/v1/crew', [
            'name' => 'Budi', 'role' => 'driver', 'license_no' => 'SIM-B2-1', 'license_class' => 'B2', 'phone' => '0811', 'user_id' => $login->id,
        ])->assertCreated()->assertJsonPath('data.hasLogin', true)->json('data.id');

        $this->actingAs($this->fleet)->postJson('/api/v1/crew', ['name' => 'Andi', 'role' => 'helper', 'user_id' => $login->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);

        $this->actingAs($this->fleet)->patchJson("/api/v1/crew/{$id}", ['is_active' => false, 'phone' => '0812'])
            ->assertOk()
            ->assertJsonPath('data.isActive', false);

        $this->actingAs($this->planner)->getJson('/api/v1/crew?active=0')->assertOk()->assertJsonPath('data.0.name', 'Budi');
        $this->actingAs($this->planner)->patchJson("/api/v1/crew/{$id}", ['name' => 'X'])->assertForbidden();

        $updated = AuditLog::where('action', 'crew.updated')->firstOrFail();
        $this->assertArrayNotHasKey('phone', $updated->after, 'no PII in audit payload');
        $this->assertTrue($updated->after['pii_changed']);
    }

    public function test_inactive_fleet_coordinator_is_denied(): void
    {
        $this->fleet->update(['is_active' => false]);

        $this->actingAs($this->fleet)->postJson('/api/v1/vehicles', $this->vehiclePayload())->assertForbidden();
        $this->actingAs($this->fleet)->getJson('/api/v1/vehicles')->assertForbidden();
    }

    private function userWithRole(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        $user->roles()->attach(Role::where('code', $role)->firstOrFail());

        return $user;
    }

    public function test_crew_pii_is_visible_only_to_fleet_maintainers(): void
    {
        $crew = CrewMember::factory()->create(['phone' => '0811111', 'license_no' => 'SIM-1', 'license_class' => 'B1', 'user_id' => $this->userWithRole(Role::DRIVER)->id]);

        $this->actingAs($this->fleet)->getJson("/api/v1/crew/{$crew->id}")
            ->assertOk()
            ->assertJsonPath('data.phone', '0811111')
            ->assertJsonPath('data.licenseNoMasked', '**** IM-1')
            ->assertJsonMissingPath('data.licenseNo');

        foreach ([$this->planner, $this->userWithRole(Role::DIST_ADMIN)] as $reader) {
            $this->actingAs($reader)->getJson("/api/v1/crew/{$crew->id}")
                ->assertOk()
                ->assertJsonPath('data.hasLogin', true)
                ->assertJsonMissingPath('data.phone')
                ->assertJsonMissingPath('data.licenseNo')
                ->assertJsonMissingPath('data.licenseNoMasked')
                ->assertJsonMissingPath('data.userId');
        }
    }

    public function test_login_link_must_be_an_active_driver(): void
    {
        foreach ([User::where('email', 'superadmin@dms.local')->firstOrFail(), $this->userWithRole(Role::DRIVER, active: false)] as $login) {
            $this->actingAs($this->fleet)
                ->postJson('/api/v1/crew', ['name' => 'X', 'role' => 'helper', 'user_id' => $login->id])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['user_id']);
        }

        $driver = $this->userWithRole(Role::DRIVER);
        $crew = CrewMember::factory()->create(['user_id' => $driver->id, 'license_class' => 'B1']);
        $this->actingAs($this->fleet)->patchJson("/api/v1/crew/{$crew->id}", ['user_id' => $driver->id, 'name' => 'Same link'])
            ->assertOk(); // uniqueness ignores the record itself
    }

    public function test_making_someone_a_driver_requires_a_licence(): void
    {
        $helper = CrewMember::factory()->helper()->create();

        $this->actingAs($this->fleet)->patchJson("/api/v1/crew/{$helper->id}", ['role' => 'driver'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['license_no']);

        $this->actingAs($this->fleet)->patchJson("/api/v1/crew/{$helper->id}", ['role' => 'driver', 'license_no' => 'SIM-B1-9', 'license_class' => 'B1'])
            ->assertOk()
            ->assertJsonPath('data.role', 'driver');

        $this->assertDatabaseHas('audit_logs', ['action' => 'crew.updated', 'entity_id' => $helper->id]);
    }

    public function test_vehicle_update_validation(): void
    {
        $vehicle = Vehicle::factory()->create(['plate_no' => 'B 5 SELF']);
        Vehicle::factory()->create(['plate_no' => 'B 6 OTHER']);

        $this->actingAs($this->fleet)->patchJson("/api/v1/vehicles/{$vehicle->id}", ['plate_no' => 'B 5 SELF'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.updated', 'entity_id' => $vehicle->id]);

        $this->actingAs($this->fleet)->patchJson("/api/v1/vehicles/{$vehicle->id}", [
            'plate_no' => 'B 6 OTHER',
            'capacity_dims' => ['length_m' => 4, 'depth_m' => 1],
            'equipment' => ['strap', 'strap'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['plate_no', 'capacity_dims', 'equipment.0']);
    }

    public function test_list_filters_and_limits_are_validated(): void
    {
        Vehicle::factory()->create(['ownership' => 'rental']);
        Vehicle::factory()->create(['ownership' => 'own']);
        Vehicle::factory()->maintenance()->create();

        $this->actingAs($this->planner)->getJson('/api/v1/vehicles?ownership=rental')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->planner)->getJson('/api/v1/vehicles?status=available,maintenance&limit=2')
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.per_page', 2);

        foreach (['limit=0', 'limit=-5', 'limit=500', 'status=flying', 'ownership=borrowed'] as $query) {
            $this->actingAs($this->planner)->getJson("/api/v1/vehicles?{$query}")->assertUnprocessable();
        }
        $this->actingAs($this->planner)->getJson('/api/v1/crew?role=pilot')->assertUnprocessable();
        $this->actingAs($this->planner)->getJson('/api/v1/crew?limit=0')->assertUnprocessable();
    }

    public function test_auditor_reads_show_and_unknown_or_anonymous_requests_fail(): void
    {
        $vehicle = Vehicle::factory()->create();
        $auditor = $this->userWithRole(Role::MANAGER); // read-only fleet role

        $this->actingAs($auditor)->getJson("/api/v1/vehicles/{$vehicle->id}")->assertOk()->assertJsonPath('data.id', $vehicle->id);
        $this->actingAs($auditor)->postJson('/api/v1/vehicles', $this->vehiclePayload())->assertForbidden();
        $this->actingAs($auditor)->getJson('/api/v1/vehicles/'.str()->uuid())->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/vehicles')->assertUnauthorized();
    }

    public function test_availability_by_vehicle_status(): void
    {
        foreach (['retired' => false, 'downtime' => false, 'assigned' => true, 'available' => true] as $status => $expected) {
            $vehicle = $status === 'downtime' ? Vehicle::factory()->downtime()->create() : Vehicle::factory()->create(['status' => $status]);

            $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10")
                ->assertOk()
                ->assertJsonPath('data.available', $expected);
        }
    }

    public function test_availability_service_ignores_the_plans_own_trips(): void
    {
        $vehicle = Vehicle::factory()->create();
        $own = Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi']);
        $service = app(VehicleAvailability::class);

        $this->assertFalse($service->isAvailable($vehicle, '2026-12-10', 'pagi'));
        $this->assertTrue($service->isAvailable($vehicle, '2026-12-10', 'pagi', [$own->id]));
        $this->assertFalse($service->isAvailable($vehicle, '2026-12-10'), 'no shift = whole day');
    }

    public function test_admin_maintains_fleet_too(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', Role::SUPER_ADMIN)->firstOrFail());

        $this->actingAs($admin)->postJson('/api/v1/vehicles', $this->vehiclePayload())->assertCreated();
    }
}
