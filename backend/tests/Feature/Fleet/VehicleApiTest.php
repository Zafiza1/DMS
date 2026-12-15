<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use PHPUnit\Framework\Attributes\DataProvider;

/** T-064: vehicle detail fields and the API-side versions of the PostgreSQL-only CHECKs (T-040 QA review F4). */
class VehicleApiTest extends VehicleTestCase
{
    public function test_create_with_documents(): void
    {
        $depot = Location::factory()->warehouse()->create();

        $this->as('supervisor')->postJson('/api/v1/vehicles', $this->payload([
            'brand' => 'Hino', 'model' => 'Dutro', 'year' => 2022, 'colour' => 'Putih', 'chassis_no' => 'CH123', 'engine_no' => 'EN456',
            'stnk_no' => 'STNK-1', 'stnk_expires_on' => now()->addYear()->toDateString(), 'kir_no' => 'KIR-1', 'kir_expires_on' => now()->addDays(10)->toDateString(),
            'insurance_policy_no' => 'POL-1', 'insurance_expires_on' => now()->subDay()->toDateString(), 'odometer_km' => 1200, 'home_depot_id' => $depot->id,
        ]))->assertCreated()
            ->assertJsonPath('data.brand', 'Hino')
            ->assertJsonPath('data.homeDepotId', $depot->id)
            ->assertJsonPath('data.documents.0.type', 'stnk')
            ->assertJsonPath('data.documents.0.status', 'valid')
            ->assertJsonPath('data.documents.1.status', 'expiring')
            ->assertJsonPath('data.documents.2.status', 'expired')
            ->assertJsonPath('data.warningWindowDays', 30);

        $id = Vehicle::firstOrFail()->id;
        $this->as('manager')->getJson("/api/v1/vehicles/{$id}")->assertOk()
            ->assertJsonPath('data.identity.brand', 'Hino')
            ->assertJsonStructure(['data' => ['identity', 'documents', 'capacity', 'history' => ['trips', 'statusChanges'], 'warningWindowDays']]);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidInput(): array
    {
        return [
            'year too low' => [['year' => 1979], 'year'],
            'year too high' => [['year' => 2101], 'year'],
            'negative odometer' => [['odometer_km' => -1], 'odometer_km'],
            'bad expiry date' => [['stnk_expires_on' => '31-12-2026'], 'stnk_expires_on'],
            'contract to before from' => [['ownership' => 'rental', 'contract_from' => '2026-06-01', 'contract_to' => '2026-05-31'], 'contract_to'],
            'rental without contract dates' => [['ownership' => 'vendor'], 'contract_from'],
        ];
    }

    #[DataProvider('invalidInput')]
    public function test_expiry_validation(array $input, string $field): void
    {
        $this->as('supervisor')->postJson('/api/v1/vehicles', $this->payload($input))
            ->assertUnprocessable()->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.field', $field);
    }

    public function test_contract_order_is_checked_against_stored_values_on_patch(): void
    {
        $vehicle = Vehicle::factory()->create(['ownership' => 'rental', 'contract_from' => '2026-06-01', 'contract_to' => '2026-12-31']);

        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['contract_to' => '2026-05-01'])->assertUnprocessable();
        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['contract_to' => '2027-01-31'])->assertOk()->assertJsonPath('data.contractTo', '2027-01-31');
    }

    public function test_patch_to_rental_requires_contract_dates(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['ownership' => 'rental'])->assertUnprocessable()->assertJsonPath('error.details.0.field', 'contract_from');
        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['ownership' => 'rental', 'contract_from' => '2026-01-01', 'contract_to' => '2026-12-31'])->assertOk();
    }

    public function test_history_trips_are_redacted_for_non_plan_builders(): void
    {
        $vehicle = Vehicle::factory()->create();
        Trip::factory()->create(['vehicle_id' => $vehicle->id, 'code' => 'TRIP-HIST']);

        $this->assertSame('TRIP-HIST', $this->as('supervisor')->getJson("/api/v1/vehicles/{$vehicle->id}")->json('data.history.trips.0.code'));
        $this->assertNull($this->as('distadmin')->getJson("/api/v1/vehicles/{$vehicle->id}")->json('data.history.trips.0.code'));
    }

    public function test_depot_must_be_an_active_warehouse_and_exist(): void
    {
        $customer = Location::factory()->create(['type' => 'customer']);
        $inactive = Location::factory()->warehouse()->inactive()->create();

        foreach ([$customer->id, $inactive->id, fake()->uuid(), 'not-a-uuid'] as $bad) {
            $this->as('supervisor')->postJson('/api/v1/vehicles', $this->payload(['home_depot_id' => $bad]))
                ->assertUnprocessable()->assertJsonPath('error.details.0.field', 'home_depot_id');
        }
    }

    public function test_reading_roles_cannot_write(): void
    {
        foreach (['manager', 'distadmin'] as $role) {
            $this->as($role)->postJson('/api/v1/vehicles', $this->payload())->assertForbidden();
        }
    }

    public function test_list_filters(): void
    {
        $depot = Location::factory()->warehouse()->create();
        $expired = Vehicle::factory()->create(['plate_no' => 'B 1 EXP', 'brand' => 'Isuzu', 'stnk_expires_on' => now()->subDay(), 'home_depot_id' => $depot->id]);
        $expiring = Vehicle::factory()->create(['plate_no' => 'B 2 SOON', 'kir_expires_on' => now()->addDays(5)]);
        $fine = Vehicle::factory()->create(['plate_no' => 'B 3 OKE']);
        $blocked = Vehicle::factory()->maintenance()->create(['plate_no' => 'B 4 MNT']);

        $ids = fn (string $query) => collect($this->as('manager')->getJson("/api/v1/vehicles?{$query}")->assertOk()->json('data'))->pluck('id')->sort()->values()->all();

        $this->assertSame([$expired->id], $ids('documentStatus=expired'));
        $this->assertSame([$expiring->id], $ids('documentStatus=expiring'));
        $this->assertSame([$expired->id], $ids("depotId={$depot->id}"));
        $this->assertSame([$expired->id], $ids('q=isuzu'));
        $this->assertSame([$blocked->id], $ids('readiness=blocked'));
        $this->assertSame([$expired->id], $ids('readiness=not_ready'));
        $this->assertSame(collect([$fine->id, $expiring->id])->sort()->values()->all(), $ids('readiness=ready'));
        $this->as('manager')->getJson('/api/v1/vehicles?readiness=maybe')->assertUnprocessable();
        $this->as('manager')->getJson('/api/v1/vehicles?depotId=nope')->assertUnprocessable();
    }
}
