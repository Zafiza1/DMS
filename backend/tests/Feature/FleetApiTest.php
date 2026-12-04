<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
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
        $this->fleet = User::where('email', 'fleet@dms.local')->firstOrFail();
        $this->planner = User::where('email', 'planner@dms.local')->firstOrFail();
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
        $requester = User::where('email', 'sales@dms.local')->firstOrFail();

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
        Trip::factory()->create(['vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'code' => 'TRIP-PAGI']);
        Trip::factory()->create(['vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'status' => 'cancelled']);
        Trip::factory()->create(['vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-11', 'shift' => null, 'code' => 'TRIP-ALLDAY']);

        $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10&shift=pagi")
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.conflicts.0.tripCode', 'TRIP-PAGI')
            ->assertJsonCount(1, 'data.conflicts');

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

        $login = User::factory()->create();
        $id = $this->actingAs($this->fleet)->postJson('/api/v1/crew', [
            'name' => 'Budi', 'role' => 'driver', 'license_no' => 'SIM-B2-1', 'phone' => '0811', 'user_id' => $login->id,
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

    public function test_admin_maintains_fleet_too(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', Role::ADMIN)->firstOrFail());

        $this->actingAs($admin)->postJson('/api/v1/vehicles', $this->vehiclePayload())->assertCreated();
    }
}
