<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Models\User;

/**
 * Start-trip gate (AD-03, FR-025a, SOD-11). A `trip.start` event is accepted only when all of these hold; the field
 * event pipeline (T-074) calls `evaluate()` under the trip row lock and answers with the first reasons it returns.
 *
 *  - the actor is the trip's driver (a helper gets ONLY_DRIVER_CAN_START);
 *  - the vehicle is not retired and has no active block (VEHICLE_DOWNTIME);
 *  - the checklist of this trip and vehicle is submitted with no failed critical item (CHECKLIST_INCOMPLETE);
 *  - every assigned crew member has checked in (CREW_NOT_CHECKED_IN);
 *  - trips with any cargo class except general/fragile have a loading check `ok` (LOADING_CHECK_MISSING),
 *    unless the plan's submitter is exempt from it (TripCargo);
 *  - goods leaving a warehouse are in stock and fully loaded (LOADING_INCOMPLETE, TripLoadingService).
 *
 * A failed non-critical item is a warning (`CHECKLIST_NONCRITICAL_FAILED`), never a reason.
 */
class StartGate
{
    public const WARNING_NONCRITICAL = 'CHECKLIST_NONCRITICAL_FAILED';

    public function __construct(private readonly TripCargo $cargo, private readonly TripLoadingService $loading) {}

    /** @param  ?User  $actor  the user who tries to start; null when only the readiness picture is wanted */
    public function evaluate(Trip $trip, ?User $actor = null): StartGateResult
    {
        $reasons = [];
        $warnings = [];

        if ($actor !== null && ($trip->driver_id === null || $trip->driver_id !== $actor->id)) {
            $reasons[] = 'ONLY_DRIVER_CAN_START';
        }

        if ($this->vehicleBlocked($trip)) {
            $reasons[] = 'VEHICLE_DOWNTIME';
        }

        $checklist = $trip->vehicle_id === null ? null
            : TripChecklist::query()->where('trip_id', $trip->id)->where('vehicle_id', $trip->vehicle_id)->first();
        if ($checklist === null || $checklist->has_failed_critical) {
            $reasons[] = 'CHECKLIST_INCOMPLETE';
        } elseif ($checklist->has_failed_noncritical) {
            $warnings[] = self::WARNING_NONCRITICAL;
        }

        $crewIds = TripCrew::query()->where('trip_id', $trip->id)->pluck('crew_member_id');
        $checkedIn = TripCheckIn::query()->where('trip_id', $trip->id)->pluck('crew_member_id');
        if ($crewIds->isEmpty() || $crewIds->diff($checkedIn)->isNotEmpty()) {
            $reasons[] = 'CREW_NOT_CHECKED_IN';
        }

        if (! $this->loading->complete($trip)) {
            $reasons[] = 'LOADING_INCOMPLETE';
        }

        $loadingRequired = $this->cargo->requiresLoadingCheck($trip);
        if ($loadingRequired && ! TripLoadingCheck::query()->where('trip_id', $trip->id)->where('result', 'ok')->exists()) {
            $reasons[] = 'LOADING_CHECK_MISSING';
        }

        return new StartGateResult($reasons, $warnings, $loadingRequired);
    }

    private function vehicleBlocked(Trip $trip): bool
    {
        $vehicle = $trip->vehicle;
        if ($vehicle === null) {
            return false; // a trip without a vehicle already fails CHECKLIST_INCOMPLETE
        }
        if ($vehicle->status === VehicleStatus::Retired) {
            return true;
        }

        return VehicleBlock::query()->where('vehicle_id', $vehicle->id)->overlapping(now(), now()->addSecond())->exists();
    }
}
