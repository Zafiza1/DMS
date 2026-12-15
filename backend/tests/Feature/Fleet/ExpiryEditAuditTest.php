<?php

namespace Tests\Feature\Fleet;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Models\User;

/** T-064, SOD-16: document expiry edits are audited with old and new value and warn the Manager near a trip. */
class ExpiryEditAuditTest extends VehicleTestCase
{
    public function test_audited_with_old_and_new(): void
    {
        $vehicle = Vehicle::factory()->create(['stnk_expires_on' => '2026-01-31']);

        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['stnk_expires_on' => '2027-01-31', 'brand' => 'Hino'])->assertOk();

        $log = AuditLog::where('action', 'vehicle.expiry_edited')->firstOrFail();
        $this->assertSame(['stnk_expires_on' => '2026-01-31'], $log->before);
        $this->assertSame('2027-01-31', $log->after['stnk_expires_on']);
        $this->assertArrayNotHasKey('brand', $log->after);
        $this->assertSame($vehicle->id, $log->entity_id);
    }

    public function test_unchanged_expiry_is_not_an_expiry_edit(): void
    {
        $vehicle = Vehicle::factory()->create(['kir_expires_on' => '2026-01-31']);

        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['kir_expires_on' => '2026-01-31'])->assertOk();

        $this->assertSame(0, AuditLog::where('action', 'vehicle.expiry_edited')->count());
    }

    public function test_notifies_manager_within_7_days(): void
    {
        $vehicle = Vehicle::factory()->create(['kir_expires_on' => '2026-01-31']);
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => now()->addDays(3)->toDateString()]);

        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['kir_expires_on' => '2027-01-31'])->assertOk();

        $manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $note = $manager->notifications()->firstOrFail();
        $this->assertSame('EXPIRY_EDIT_NEAR_TRIP', $note->data['event']);
        $this->assertSame($vehicle->id, $note->data['vehicle_id']);
        $this->assertTrue(AuditLog::where('action', 'vehicle.expiry_edited')->firstOrFail()->after['near_trip']);
    }

    public function test_no_notification_when_far(): void
    {
        $vehicle = Vehicle::factory()->create(['kir_expires_on' => '2026-01-31']);
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => now()->addDays(20)->toDateString()]);

        $this->as('supervisor')->patchJson("/api/v1/vehicles/{$vehicle->id}", ['kir_expires_on' => '2027-01-31'])->assertOk();

        $this->assertSame(0, User::where('email', 'manager@dms.local')->firstOrFail()->notifications()->count());
        $this->assertSame(1, AuditLog::where('action', 'vehicle.expiry_edited')->count());
    }
}
