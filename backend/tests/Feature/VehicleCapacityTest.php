<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\Vehicle;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Database\Seeders\FleetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-091 (CR-0002): vehicle deck area, written with fleet:manage and audited. */
class VehicleCapacityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['plate_no' => 'B 7001 DCK', 'type' => 'box_truck', 'ownership' => 'own', 'capacity_weight_kg' => 4000,
            'capacity_volume_m3' => 12, 'eligible_cargo' => ['general']];
    }

    public function test_deck_area_saved(): void
    {
        $supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();

        $id = $this->actingAs($supervisor)->postJson('/api/v1/vehicles', $this->payload(['capacity_deck_area_m2' => 8.5]))
            ->assertCreated()->json('data.id');
        $this->actingAs($supervisor)->getJson("/api/v1/vehicles/{$id}")->assertJsonPath('data.capacityDeckAreaM2', '8.50')->assertJsonPath('data.capacity.deckAreaM2', '8.50');

        $this->actingAs($supervisor)->patchJson("/api/v1/vehicles/{$id}", ['capacity_deck_area_m2' => 9])->assertOk()->assertJsonPath('data.capacityDeckAreaM2', '9.00');
        $this->actingAs($supervisor)->patchJson("/api/v1/vehicles/{$id}", ['capacity_deck_area_m2' => 0])->assertStatus(422)->assertJsonValidationErrors(['capacity_deck_area_m2']);
        $this->actingAs($supervisor)->patchJson("/api/v1/vehicles/{$id}", ['capacity_deck_area_m2' => 'luas'])->assertStatus(422);
    }

    public function test_requires_fleet_manage(): void
    {
        $vehicle = Vehicle::factory()->create();
        foreach (['manager@dms.local', 'distadmin@dms.local'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())->patchJson("/api/v1/vehicles/{$vehicle->id}", ['capacity_deck_area_m2' => 5])->assertForbidden();
        }
        $this->assertSame('20.00', $vehicle->fresh()->capacity_deck_area_m2);
    }

    public function test_audited(): void
    {
        $supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $vehicle = Vehicle::factory()->create(['capacity_deck_area_m2' => 10]);

        $this->actingAs($supervisor)->patchJson("/api/v1/vehicles/{$vehicle->id}", ['capacity_deck_area_m2' => 12])->assertOk();

        $log = AuditLog::where('entity_id', $vehicle->id)->where('action', 'vehicle.updated')->latest('created_at')->firstOrFail();
        $this->assertEquals(['capacity_deck_area_m2' => '10.00'], $log->before);
        $this->assertEquals(['capacity_deck_area_m2' => 12], $log->after);
    }

    public function test_fleet_seeder_sets_a_deck_area_for_every_vehicle(): void
    {
        $this->seed(FleetSeeder::class);

        $this->assertGreaterThan(0, Vehicle::count());
        $this->assertSame(0, Vehicle::whereNull('capacity_deck_area_m2')->count());
    }
}
