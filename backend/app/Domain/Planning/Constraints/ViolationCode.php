<?php

namespace App\Domain\Planning\Constraints;

/** Stable codes returned by the constraint engine (API contract for the Plan Builder UI). */
final class ViolationCode
{
    // Hard constraints — errors (FR-013, FR-014, concept §7.3)
    // Capacity on weight, volume and floor area (CR-0002); `context.details[].dimension` names what is exceeded
    public const CAPACITY_EXCEEDED = 'CAPACITY_EXCEEDED';

    public const VEHICLE_CAPACITY_MISSING = 'VEHICLE_CAPACITY_MISSING';

    public const CARGO_NOT_ELIGIBLE = 'CARGO_NOT_ELIGIBLE';

    public const CARGO_INCOMPATIBLE = 'CARGO_INCOMPATIBLE';

    // FR-025 eligibility (T-066); VEHICLE_BLOCKED replaces the legacy VEHICLE_UNAVAILABLE
    public const VEHICLE_BLOCKED = 'VEHICLE_BLOCKED';

    public const VEHICLE_DOCUMENT_EXPIRED = 'VEHICLE_DOCUMENT_EXPIRED';

    public const CREW_DOCUMENT_EXPIRED = 'CREW_DOCUMENT_EXPIRED';

    public const CREW_ON_LEAVE = 'CREW_ON_LEAVE';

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

    // A request without weight, volume and area blocks: an overload must never pass unseen (APR-0006, CR-0002)
    public const CARGO_DIMENSIONS_REQUIRED = 'CARGO_DIMENSIONS_REQUIRED';

    // Soft constraints — warnings
    public const TIME_WINDOW_MISSED = 'TIME_WINDOW_MISSED';

    public const DEADLINE_MISSED = 'DEADLINE_MISSED';

    public const DOCUMENT_EXPIRING = 'DOCUMENT_EXPIRING';

    // Another draft plan uses the same vehicle/crew (APR-0007); first approved wins
    public const VEHICLE_TENTATIVELY_BOOKED = 'VEHICLE_TENTATIVELY_BOOKED';

    public const CREW_TENTATIVELY_BOOKED = 'CREW_TENTATIVELY_BOOKED';
}
