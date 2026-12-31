<?php

namespace App\Domain\Planning\Services;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;

/** Keeps `trips.driver_id` (the login that may start the trip) equal to the login of the crew member who drives it. */
final class TripLogins
{
    private const NOT_STARTED = [TripStatus::Draft, TripStatus::Planned, TripStatus::Assigned, TripStatus::Ready];

    /** The login of the trip's driver; null when there is no driver or the driver has no login. */
    public static function driverOf(Trip $trip): ?string
    {
        return CrewMember::query()
            ->whereIn('id', $trip->crew()->where('role', CrewRole::Driver->value)->select('crew_member_id'))
            ->value('user_id');
    }

    /**
     * Call when the login of a crew member changed, in the same transaction: trips that have not departed follow it.
     * Every trip is touched, a helper's too, so the field app picks it up in its next incremental sync.
     */
    public static function follow(CrewMember $crew): void
    {
        Trip::query()->whereIn('status', self::NOT_STARTED)->whereNull('actual_depart_at')
            ->whereHas('crew', fn ($q) => $q->where('crew_member_id', $crew->id))
            ->orderBy('id')->lockForUpdate()->get()
            ->each(function (Trip $trip): void {
                $trip->update(['driver_id' => self::driverOf($trip)]);
                $trip->touch();
            });
    }
}
