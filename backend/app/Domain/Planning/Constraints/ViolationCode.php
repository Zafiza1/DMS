<?php

namespace App\Domain\Planning\Constraints;

/** Stable codes returned by the constraint engine (API contract for the Plan Builder UI). */
final class ViolationCode
{
    // Hard constraints — errors (FR-013, FR-014, concept §7.3)
    public const CAPACITY_WEIGHT = 'CAPACITY_WEIGHT';

    public const CAPACITY_VOLUME = 'CAPACITY_VOLUME';

    public const CARGO_NOT_ELIGIBLE = 'CARGO_NOT_ELIGIBLE';

    public const CARGO_INCOMPATIBLE = 'CARGO_INCOMPATIBLE';

    public const VEHICLE_UNAVAILABLE = 'VEHICLE_UNAVAILABLE';

    public const VEHICLE_DOUBLE_BOOKED = 'VEHICLE_DOUBLE_BOOKED';

    public const CREW_DOUBLE_BOOKED = 'CREW_DOUBLE_BOOKED';

    public const CREW_INACTIVE = 'CREW_INACTIVE';

    // No unassigned job (FR-011, FR-018) — errors
    public const TRIP_NO_VEHICLE = 'TRIP_NO_VEHICLE';

    public const TRIP_NO_DRIVER = 'TRIP_NO_DRIVER';

    public const TRIP_MULTIPLE_DRIVERS = 'TRIP_MULTIPLE_DRIVERS';

    public const TRIP_NO_SCHEDULE = 'TRIP_NO_SCHEDULE';

    public const TRIP_NO_JOBS = 'TRIP_NO_JOBS';

    public const SHIPMENT_NOT_ON_TRIP = 'SHIPMENT_NOT_ON_TRIP';

    public const SHIPMENT_ON_MULTIPLE_TRIPS = 'SHIPMENT_ON_MULTIPLE_TRIPS';

    // Split integrity (FR-016) — errors
    public const QTY_MISMATCH = 'QTY_MISMATCH';

    public const INVALID_SHIPMENT_LINE = 'INVALID_SHIPMENT_LINE';

    // Unknown weight blocks: an overload must never pass unseen (APR-0006)
    public const WEIGHT_UNKNOWN = 'WEIGHT_UNKNOWN';

    // Soft constraints — warnings
    public const TIME_WINDOW_MISSED = 'TIME_WINDOW_MISSED';

    public const DEADLINE_MISSED = 'DEADLINE_MISSED';

    public const VOLUME_UNKNOWN = 'VOLUME_UNKNOWN';

    // Another draft plan uses the same vehicle/crew (APR-0007); first approved wins
    public const VEHICLE_TENTATIVELY_BOOKED = 'VEHICLE_TENTATIVELY_BOOKED';

    public const CREW_TENTATIVELY_BOOKED = 'CREW_TENTATIVELY_BOOKED';
}
