<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Support\PlanFixtures;
use Tests\TestCase;

/** T-063, R-2: who may cancel a trip, by the status of its plan; started trips are 409. Also the trip assign route. */
class TripCancelTest extends TestCase
{
    use PlanFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function tripOf(string $planId): Trip
    {
        return Trip::where('plan_id', $planId)->firstOrFail();
    }

    private function cancel(Trip $trip, string $as): TestResponse
    {
        return $this->actingAs($this->seededUser($as))->postJson("/api/v1/trips/{$trip->id}/cancel", ['note' => 'Truk rusak']);
    }

    public function test_supervisor_draft_ok(): void
    {
        $plan = $this->draftPlan();
        $trip = $this->tripOf($plan['id']);

        $this->cancel($trip, 'supervisor@dms.local')->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(TripStatus::Cancelled, $trip->fresh()->status);
        $audit = AuditLog::where('action', 'plan.trip_cancelled')->where('entity_id', $plan['id'])->firstOrFail();
        $this->assertSame($trip->code, $audit->after['trip']);
        $this->assertNotSame($plan['updatedAt'], DistributionPlan::find($plan['id'])->updated_at->toIso8601String(), 'the approver token moved');
    }

    public function test_supervisor_pending_ok(): void
    {
        $plan = $this->submittedPlan();

        $this->cancel($this->tripOf($plan['id']), 'supervisor@dms.local')->assertOk();
    }

    public function test_supervisor_active_403(): void
    {
        $trip = $this->tripOf($this->activePlanId());

        $this->cancel($trip, 'supervisor@dms.local')->assertForbidden();
        $this->assertSame(TripStatus::Assigned, $trip->fresh()->status);
    }

    public function test_manager_active_ok(): void
    {
        $planId = $this->activePlanId();
        $trip = $this->tripOf($planId);
        $this->addLiveTrip($planId);
        $request = DistributionRequest::findOrFail(Shipment::where('plan_id', $planId)->value('distribution_request_id'));
        $this->assertSame('planned', $request->status->value);

        $this->cancel($trip, 'manager@dms.local')->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame('validated', $request->fresh()->status->value, 'the request with no live shipment goes back to the pool');
        $audit = AuditLog::where('action', 'plan.trip_cancelled')->where('entity_id', $planId)->firstOrFail();
        $this->assertSame([$request->code], $audit->after['requests_released']);
    }

    public function test_started_409(): void
    {
        $trip = $this->tripOf($this->activePlanId());
        $trip->update(['status' => TripStatus::InTransit]);

        $this->cancel($trip, 'manager@dms.local')->assertConflict()->assertJsonPath('error.code', 'TRIP_STARTED');
        $this->assertSame(TripStatus::InTransit, $trip->fresh()->status);
    }

    public function test_super_admin_403(): void
    {
        $trip = $this->tripOf($this->draftPlan()['id']);

        $this->cancel($trip, 'superadmin@dms.local')->assertForbidden();
        $this->cancel($trip, 'distadmin@dms.local')->assertForbidden();
        $this->cancel($trip, 'driver@dms.local')->assertForbidden();
        $this->assertSame(TripStatus::Draft, $trip->fresh()->status);
    }

    public function test_a_cancelled_trip_or_plan_is_a_conflict(): void
    {
        $plan = $this->draftPlan();
        $trip = $this->tripOf($plan['id']);
        $this->cancel($trip, 'supervisor@dms.local')->assertOk();

        $this->cancel($trip, 'supervisor@dms.local')->assertConflict()->assertJsonPath('error.code', 'TRIP_STATE_INVALID');
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$plan['id']}/cancel", ['note' => 'Batal total'])->assertOk();
        $this->cancel($trip, 'supervisor@dms.local')->assertConflict()->assertJsonPath('error.code', 'PLAN_STATE_INVALID');
    }

    public function test_cancel_on_an_active_plan_bumps_the_version_and_stales_pending_changes(): void
    {
        $planId = $this->activePlanId();
        $trip = $this->tripOf($planId);
        $change = $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$planId}/changes", [
            'kind' => 'vehicle', 'reason' => 'Truk masuk bengkel', 'base_version' => 1,
            'trips' => [['trip_id' => $trip->id, 'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 3000])->id]],
        ])->assertCreated()->json('data.id');
        $this->addLiveTrip($planId);

        $this->cancel($trip, 'manager@dms.local')->assertOk();

        $this->assertSame(2, DistributionPlan::find($planId)->version);
        $this->assertDatabaseHas('plan_versions', ['plan_id' => $planId, 'version' => 2]);
        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/plan-changes/{$change}/approve")
            ->assertConflict()->assertJsonPath('error.code', 'PLAN_CHANGE_STALE');
    }

    public function test_the_last_live_trip_of_an_active_plan_is_not_cancelled(): void
    {
        $planId = $this->activePlanId();
        $trip = $this->tripOf($planId);

        $this->cancel($trip, 'manager@dms.local')->assertConflict()->assertJsonPath('error.code', 'TRIP_STATE_INVALID');
        $this->assertSame(TripStatus::Assigned, $trip->fresh()->status);
        $this->assertSame(1, DistributionPlan::find($planId)->version);
    }

    public function test_assign_needs_the_plan_token(): void
    {
        $trip = $this->tripOf($this->draftPlan()['id']);

        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/trips/{$trip->id}/assign", ['shift' => 'malam'])
            ->assertUnprocessable()->assertJsonValidationErrors(['expected_updated_at']);
    }

    public function test_cancel_needs_a_note(): void
    {
        $trip = $this->tripOf($this->draftPlan()['id']);

        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/trips/{$trip->id}/cancel", [])->assertUnprocessable();
    }

    public function test_assign_updates_a_draft_trip_and_audits_it_on_the_plan(): void
    {
        $plan = $this->draftPlan();
        $trip = $this->tripOf($plan['id']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 3000]);
        $crew = CrewMember::factory()->create();
        $stops = $trip->stops()->pluck('id')->reverse()->values()->all();

        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/trips/{$trip->id}/assign", [
            'expected_updated_at' => $plan['updatedAt'],
            'vehicle_id' => $vehicle->id,
            'crew' => [['crew_member_id' => $crew->id, 'role' => 'driver']],
            'stop_order' => $stops,
        ])->assertOk()->assertJsonPath('data.vehicleId', $vehicle->id)->assertJsonPath('data.stops.0.id', $stops[0]);

        $this->assertSame($vehicle->id, $trip->fresh()->vehicle_id);
        $this->assertSame([$crew->id], $trip->crew()->pluck('crew_member_id')->all());
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.trip_assigned', 'entity_id' => $plan['id']]);
    }

    public function test_assign_is_refused_for_the_wrong_role_state_or_stale_token(): void
    {
        $plan = $this->draftPlan();
        $trip = $this->tripOf($plan['id']);
        $body = $this->reviewedToken($plan['id']) + ['vehicle_id' => Vehicle::factory()->create()->id];

        $this->actingAs($this->seededUser('superadmin@dms.local'))->postJson("/api/v1/trips/{$trip->id}/assign", $body)->assertForbidden();
        $this->actingAs($this->seededUser('distadmin@dms.local'))->postJson("/api/v1/trips/{$trip->id}/assign", $body)->assertForbidden();
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/trips/{$trip->id}/assign", array_replace($body, ['expected_updated_at' => '2020-01-01T00:00:00Z']))
            ->assertConflict()->assertJsonPath('error.code', 'CONFLICT');
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/trips/{$trip->id}/assign", $body + ['stop_order' => [$trip->stops()->value('id')]])
            ->assertUnprocessable();

        $active = $this->tripOf($this->activePlanId());
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/trips/{$active->id}/assign", $this->reviewedToken($active->plan_id) + $body)
            ->assertConflict()->assertJsonPath('error.code', 'PLAN_STATE_INVALID');
    }
}
