<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use PHPUnit\Framework\Attributes\DataProvider;

/** T-064, SEC-04 / D-S7-9: viewers who do not build plans never see other plans' trip and plan codes. */
class AvailabilityRedactionTest extends VehicleTestCase
{
    /** @return array<string, array{string, bool}> */
    public static function roles(): array
    {
        return ['supervisor' => ['supervisor', false], 'manager' => ['manager', false], 'super_admin' => ['superadmin', true], 'dist_admin' => ['distadmin', true]];
    }

    #[DataProvider('roles')]
    public function test_codes_are_redacted_for_non_builders(string $role, bool $redacted): void
    {
        $vehicle = Vehicle::factory()->create();
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'code' => 'TRIP-SECRET']);

        $response = $this->as($role)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10")->assertOk()
            ->assertJsonPath('data.available', false)->assertJsonPath('data.conflicts.0.committed', true);

        $conflict = $response->json('data.conflicts.0');
        if ($redacted) {
            $this->assertNull($conflict['tripCode']);
            $this->assertNull($conflict['planCode']);
            $this->assertNull($conflict['tripId']);
            $this->assertStringNotContainsString('TRIP-SECRET', $response->getContent());
        } else {
            $this->assertSame('TRIP-SECRET', $conflict['tripCode']);
            $this->assertNotNull($conflict['planCode']);
        }
    }
}
