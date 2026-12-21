<?php

namespace Tests\Feature\Fleet;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;

/** T-084 AL-05 (review T084-03): a SIM expiry edit is audited with `near_trip` when the crew member has a trip within 7 days. */
class CrewExpiryNearTripTest extends CrewTestCase
{
    private function lastUpdate(): AuditLog
    {
        return AuditLog::query()->where('action', 'crew.updated')->latest('created_at')->firstOrFail();
    }

    public function test_expiry_edit_with_a_trip_in_three_days_is_near_trip(): void
    {
        $crew = $this->crew();
        $trip = Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'trip_date' => now()->addDays(3)->toDateString()]);
        TripCrew::query()->forceCreate(['trip_id' => $trip->id, 'crew_member_id' => $crew->id, 'role' => 'driver']);

        $this->as('supervisor')->patchJson("/api/v1/crew/{$crew->id}", ['license_expires_on' => now()->addDays(400)->toDateString()])->assertOk();

        $this->assertTrue($this->lastUpdate()->after['near_trip']);
    }

    public function test_expiry_edit_without_a_near_trip_and_other_edits_carry_no_flag(): void
    {
        $crew = $this->crew();

        $this->as('supervisor')->patchJson("/api/v1/crew/{$crew->id}", ['license_expires_on' => now()->addDays(400)->toDateString()])->assertOk();
        $this->assertFalse($this->lastUpdate()->after['near_trip']);

        $this->travel(1)->seconds();
        $this->as('supervisor')->patchJson("/api/v1/crew/{$crew->id}", ['name' => 'Budi Baru'])->assertOk();
        $this->assertArrayNotHasKey('near_trip', $this->lastUpdate()->after);
    }
}
