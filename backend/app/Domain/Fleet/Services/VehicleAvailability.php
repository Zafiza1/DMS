<?php

namespace App\Domain\Fleet\Services;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for "can this vehicle take a trip on this date/shift?" — used by the
 * availability endpoint (T-024), the constraint engine (T-025) and plan assignment (T-026/T-027).
 *
 * Rules: the vehicle's own status must be available or assigned (assigned is system-derived and only
 * means "has trips"); trips in cancelled/closed status do not occupy it; a trip without a shift occupies
 * the whole day, and so does a query without a shift. When both trips have a departure and a return time those times
 * decide instead: a vehicle back at 15:00 can leave again at 15:00 on the same day and shift.
 *
 * Booking strength (APR-0007): trips of submitted or active plans are **committed** bookings and block;
 * trips of other plans still in draft are **tentative** — reported, but they do not block, so an
 * abandoned draft cannot hold a vehicle hostage. Trips of cancelled/superseded plans hold nothing.
 */
class VehicleAvailability
{
    public const INACTIVE_TRIP_STATUSES = [TripStatus::Cancelled, TripStatus::Closed];

    public const COMMITTED_PLAN_STATUSES = [PlanStatus::PendingApproval, PlanStatus::Active];

    public const TENTATIVE_PLAN_STATUSES = [PlanStatus::Draft];

    /**
     * Eligibility reads the active `vehicle_blocks` set, not `vehicles.status` (FR-025, DATABASE-SCHEMA 5.1):
     * `retired` stays global, maintenance/downtime are date-scoped blocks. With a date only blocks overlapping that
     * day count; without one every uncleared block counts (conservative).
     */
    public function statusAllowsAssignment(Vehicle $vehicle, ?string $date = null): bool
    {
        if ($vehicle->status === VehicleStatus::Retired) {
            return false;
        }

        return ! $this->blocksOn($vehicle, $date)->exists();
    }

    /** @return Builder<VehicleBlock> */
    public function blocksOn(Vehicle $vehicle, ?string $date = null)
    {
        $query = VehicleBlock::query()->where('vehicle_id', $vehicle->id);
        if ($date === null) {
            return $query->active();
        }
        $from = Carbon::parse($date)->startOfDay();

        return $query->overlapping($from, $from->copy()->addDay());
    }

    /**
     * Trips of live plans (committed or tentative) holding the vehicle on that date/shift.
     *
     * @param  string[]  $excludeTripIds  trips of the plan being checked (they are not clashes with themselves)
     * @return Collection<int, Trip>
     */
    public function conflicts(Vehicle $vehicle, string $date, ?string $shift = null, array $excludeTripIds = []): Collection
    {
        return $this->liveTrips()
            ->with('plan:id,code,status')
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('trip_date', $date)
            ->when($excludeTripIds !== [], fn ($q) => $q->whereNotIn('id', $excludeTripIds))
            ->when($shift !== null, fn ($q) => $q->where(fn ($w) => $w->where('shift', $shift)->orWhereNull('shift')))
            ->orderBy('scheduled_depart_at')
            ->orderBy('code')
            ->get();
    }

    /**
     * Live trips that clash with this trip, out of the ones the caller narrowed to one vehicle or crew member.
     *
     * @param  Builder<Trip>  $sameResource
     * @param  string[]  $excludeTripIds
     * @return Collection<int, Trip>
     */
    public function clashesWith(Trip $trip, Builder $sameResource, array $excludeTripIds = []): Collection
    {
        return $sameResource
            ->with('plan:id,code,status')
            ->whereNotIn('id', [...$excludeTripIds, $trip->id])
            // Same date, or (for a timed trip that runs into another day) overlapping times.
            ->where(fn ($q) => $q->whereDate('trip_date', $trip->trip_date->toDateString())
                ->when(self::isTimed($trip), fn ($q) => $q->orWhere(fn ($w) => $w
                    ->where('scheduled_depart_at', '<', $trip->planned_return_at->copy()->utc())
                    ->where('planned_return_at', '>', $trip->scheduled_depart_at->copy()->utc()))))
            ->orderBy('scheduled_depart_at')
            ->orderBy('code')
            ->get()
            ->filter(fn (Trip $other) => self::tripsClash($trip, $other))
            ->values();
    }

    /**
     * Trips that hold a resource (APR-0007): not cancelled or closed, in a committed or tentative plan.
     * Cancelled and superseded plans hold nothing (SYSTEM-FLOW §7.1 rule 6).
     *
     * @return Builder<Trip>
     */
    public function liveTrips(): Builder
    {
        $planStatuses = array_map(fn (PlanStatus $s) => $s->value, [...self::COMMITTED_PLAN_STATUSES, ...self::TENTATIVE_PLAN_STATUSES]);

        return Trip::query()
            ->whereNotIn('status', array_map(fn (TripStatus $s) => $s->value, self::INACTIVE_TRIP_STATUSES))
            ->whereHas('plan', fn ($q) => $q->whereIn('status', $planStatuses));
    }

    /**
     * Same-date shifts overlap when the labels are equal or either is empty (no shift = the whole day). The plan
     * validator and the schedule board both use this, so the picture and the rule cannot differ (SYSTEM-FLOW §7.1 rule 8).
     */
    public static function shiftsOverlap(?string $a, ?string $b): bool
    {
        return $a === null || $b === null || $a === $b;
    }

    /** Both ends of the trip are planned, so it occupies its vehicle and crew for that time only. */
    public static function isTimed(Trip $trip): bool
    {
        return $trip->scheduled_depart_at !== null && $trip->planned_return_at !== null
            && $trip->planned_return_at->greaterThan($trip->scheduled_depart_at);
    }

    /**
     * Two trips of the same resource clash: overlapping times when both are timed (touching ends do not overlap),
     * otherwise the same trip date and overlapping shifts.
     */
    public static function tripsClash(Trip $a, Trip $b): bool
    {
        if (self::isTimed($a) && self::isTimed($b)) {
            return $a->scheduled_depart_at->lessThan($b->planned_return_at) && $b->scheduled_depart_at->lessThan($a->planned_return_at);
        }

        return $a->trip_date->isSameDay($b->trip_date) && self::shiftsOverlap($a->shift, $b->shift);
    }

    public static function isCommitted(Trip $trip): bool
    {
        return in_array($trip->plan?->status, self::COMMITTED_PLAN_STATUSES, true);
    }

    public function isAvailable(Vehicle $vehicle, string $date, ?string $shift = null, array $excludeTripIds = []): bool
    {
        return $this->statusAllowsAssignment($vehicle, $date)
            && $this->conflicts($vehicle, $date, $shift, $excludeTripIds)->filter(fn (Trip $t) => self::isCommitted($t))->isEmpty();
    }
}
