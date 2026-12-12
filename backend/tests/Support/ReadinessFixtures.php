<?php

namespace Tests\Support;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Models\TripChecklistResult;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Models\User;

/** Deterministic rows for the readiness tables (T-043). Models have guarded columns, so rows go in through forceCreate like the services. */
trait ReadinessFixtures
{
    private function tripChecklist(array $override = []): TripChecklist
    {
        $trip = $override['trip_id'] ?? Trip::factory()->create()->id;

        return TripChecklist::forceCreate(array_merge([
            'trip_id' => $trip, 'vehicle_id' => Vehicle::factory()->create()->id, 'submitted_by' => User::factory()->create()->id,
            'client_at' => now(), 'received_at' => now(),
        ], $override));
    }

    private function checklistResult(string $checklistId, array $override = []): TripChecklistResult
    {
        return TripChecklistResult::forceCreate(array_merge([
            'trip_checklist_id' => $checklistId, 'item_key' => 'tyres', 'label' => 'Ban', 'critical' => true, 'ok' => true,
        ], $override));
    }

    private function checklistChange(array $override = []): ChecklistItemChange
    {
        return ChecklistItemChange::forceCreate(array_merge([
            'kind' => 'update', 'proposed' => ['critical' => true], 'status' => 'pending',
            'requested_by' => User::factory()->create()->id, 'requested_at' => now(),
        ], $override));
    }

    private function checkIn(array $override = []): TripCheckIn
    {
        return TripCheckIn::forceCreate(array_merge([
            'trip_id' => Trip::factory()->create()->id, 'crew_member_id' => CrewMember::factory()->create()->id,
            'recorded_by' => User::factory()->create()->id, 'received_at' => now(),
        ], $override));
    }

    private function loadingCheck(array $override = []): TripLoadingCheck
    {
        $trip = Trip::factory()->create();

        return TripLoadingCheck::forceCreate(array_merge([
            'trip_id' => $trip->id, 'plan_id' => $trip->plan_id, 'result' => 'ok',
            'checked_by' => User::factory()->create()->id, 'checked_at' => now(),
        ], $override));
    }
}
