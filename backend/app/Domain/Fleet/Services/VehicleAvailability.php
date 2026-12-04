<?php

namespace App\Domain\Fleet\Services;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use Illuminate\Support\Collection;

/**
 * Single source of truth for "can this vehicle take a trip on this date/shift?" — used by the
 * availability endpoint (T-024), the constraint engine (T-025) and plan assignment (T-026).
 *
 * Rules: the vehicle's own status must be available or assigned (assigned is system-derived and
 * only means "has trips"; real clashes come from trips); trips in cancelled/closed status do not
 * occupy it; a trip without a shift occupies the whole day, and so does a query without a shift.
 */
class VehicleAvailability
{
    public const INACTIVE_TRIP_STATUSES = [TripStatus::Cancelled, TripStatus::Closed];

    public function statusAllowsAssignment(Vehicle $vehicle): bool
    {
        return in_array($vehicle->status, [VehicleStatus::Available, VehicleStatus::Assigned], true);
    }

    /**
     * Trips already holding the vehicle on that date/shift.
     *
     * @param  string[]  $excludeTripIds  trips of the plan being checked (they are not clashes with themselves)
     * @return Collection<int, Trip>
     */
    public function conflicts(Vehicle $vehicle, string $date, ?string $shift = null, array $excludeTripIds = []): Collection
    {
        return Trip::query()
            ->with('plan:id,code')
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('trip_date', $date)
            ->whereNotIn('status', array_map(fn (TripStatus $s) => $s->value, self::INACTIVE_TRIP_STATUSES))
            ->when($excludeTripIds !== [], fn ($q) => $q->whereNotIn('id', $excludeTripIds))
            ->when($shift !== null, fn ($q) => $q->where(fn ($w) => $w->where('shift', $shift)->orWhereNull('shift')))
            ->orderBy('scheduled_depart_at')
            ->get();
    }

    public function isAvailable(Vehicle $vehicle, string $date, ?string $shift = null, array $excludeTripIds = []): bool
    {
        return $this->statusAllowsAssignment($vehicle) && $this->conflicts($vehicle, $date, $shift, $excludeTripIds)->isEmpty();
    }
}
