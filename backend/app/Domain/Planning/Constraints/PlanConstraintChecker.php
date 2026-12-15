<?php

namespace App\Domain\Planning\Constraints;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Services\VehicleAvailability;
use App\Domain\Planning\Enums\RuleSeverity;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\RequestItem;
use Illuminate\Support\Collection;

/**
 * Constraint engine for a Distribution Plan (T-025; FR-011, FR-013, FR-014, FR-016; concept §7.3;
 * APR-0005 D-02/D-05, APR-0006).
 *
 * Deny by default: cargo pairs use the fail-closed matrix (a missing pair is forbidden), vehicle
 * availability the shared VehicleAvailability rules, crew clashes `trip_crew` (authoritative for
 * driver and crew, incl. external crew without a login). Unknown cargo weight is an error (APR-0006).
 *
 * Load model: `request_items.weight_kg` / `volume_m3` are line totals for the requested `qty`;
 * a shipment carrying part of a line carries the same share of its weight and volume.
 * Cancelled/closed trips and cancelled shipments take no part in the plan.
 */
class PlanConstraintChecker
{
    private const INACTIVE_TRIP_STATUSES = [TripStatus::Cancelled, TripStatus::Closed];

    /** @var array<string, CargoCompatibilityRule>|null matrix keyed "a|b" (a < b), loaded once per check */
    private ?array $matrix = null;

    public function __construct(private readonly VehicleAvailability $availability) {}

    /** @return Collection<int, ConstraintViolation> */
    public function check(DistributionPlan $plan): Collection
    {
        $plan->load([
            'shipments.request.items',
            'shipments.tripJobs.trip',
            'trips.vehicle',
            'trips.crew.member',
            'trips.stops.location',
            'trips.jobs.shipment.request.items',
        ]);
        $this->matrix = CargoCompatibilityRule::query()->get()
            ->keyBy(fn (CargoCompatibilityRule $r) => $r->class_a->value.'|'.$r->class_b->value)->all();

        $violations = collect();
        $ownTripIds = $plan->trips->pluck('id')->all();
        $trips = $plan->trips
            ->reject(fn (Trip $t) => in_array($t->status, self::INACTIVE_TRIP_STATUSES, true))
            ->sortBy(fn (Trip $t) => [$t->trip_date->toDateString(), $t->scheduled_depart_at?->toDateTimeString() ?? '', $t->code])
            ->values();

        $this->checkShipments($plan, $violations);

        foreach ($trips as $trip) {
            $this->checkAssignment($trip, $violations);
            $this->checkVehicle($trip, $ownTripIds, $violations);
            $this->checkLoad($trip, $violations);
            $this->checkCrew($trip, $ownTripIds, $violations);
            $this->checkSchedule($trip, $violations);
        }

        $this->checkClashesInsidePlan($trips, $violations);
        $this->matrix = null;

        return $violations->values();
    }

    /** @return array{errors: int, warnings: int, violations: list<array<string, mixed>>} */
    public function summary(DistributionPlan $plan): array
    {
        $violations = $this->check($plan);

        return [
            'errors' => $violations->filter->isError()->count(),
            'warnings' => $violations->reject->isError()->count(),
            'violations' => $violations->map->toArray()->all(),
        ];
    }

    /** Split integrity and "no unassigned job" for shipments (FR-011, FR-016). */
    private function checkShipments(DistributionPlan $plan, Collection $violations): void
    {
        $shipments = $plan->shipments->reject(fn (Shipment $s) => $s->status === ShipmentStatus::Cancelled);

        foreach ($shipments as $shipment) {
            $activeTrips = $shipment->tripJobs
                ->filter(fn ($job) => $job->trip && ! in_array($job->trip->status, self::INACTIVE_TRIP_STATUSES, true));

            if ($activeTrips->isEmpty()) {
                $violations->push(ConstraintViolation::error(ViolationCode::SHIPMENT_NOT_ON_TRIP,
                    "Shipment {$shipment->code} is not assigned to a trip.", 'shipment', $shipment->id, $shipment->code));
            } elseif ($activeTrips->count() > 1) {
                $violations->push(ConstraintViolation::error(ViolationCode::SHIPMENT_ON_MULTIPLE_TRIPS,
                    "Shipment {$shipment->code} is on {$activeTrips->count()} trips; split it into separate shipments instead.",
                    'shipment', $shipment->id, $shipment->code, ['trips' => $activeTrips->pluck('trip.code')->values()->all()]));
            }

            $this->checkLines($shipment, $violations);
        }

        // Per request line, the active shipments of this plan must carry exactly the requested quantity.
        foreach ($shipments->groupBy('distribution_request_id') as $group) {
            $request = $group->first()->request;
            foreach ($request->items as $item) {
                if ($item->qty === null) {
                    continue; // activity without a quantity (e.g. service, document)
                }
                $planned = $group->sum(fn (Shipment $s) => $this->lineQty($s, $item->id));
                if (abs($planned - (float) $item->qty) > 0.0005) {
                    $violations->push(ConstraintViolation::error(ViolationCode::QTY_MISMATCH,
                        "Request {$request->code} line {$item->line_no}: planned {$planned} of {$item->qty} {$item->uom}.",
                        'request', $request->id, $request->code,
                        ['request_item_id' => $item->id, 'requested' => (float) $item->qty, 'planned' => $planned]));
                }
            }
        }
    }

    /** Each line must be {request_item_id of this request, qty > 0}, at most once per request line. */
    private function checkLines(Shipment $shipment, Collection $violations): void
    {
        $itemIds = $shipment->request->items->pluck('id')->all();
        $seen = [];

        foreach ($shipment->planned_qty ?? [] as $line) {
            $itemId = is_array($line) ? ($line['request_item_id'] ?? null) : null;
            $qty = is_array($line) ? ($line['qty'] ?? null) : null;
            $valid = is_string($itemId) && in_array($itemId, $itemIds, true) && is_numeric($qty) && $qty > 0 && ! isset($seen[$itemId]);

            if (! $valid) {
                $violations->push(ConstraintViolation::error(ViolationCode::INVALID_SHIPMENT_LINE,
                    "Shipment {$shipment->code} has a line that is not a single positive quantity of its request's cargo.",
                    'shipment', $shipment->id, $shipment->code, ['line' => $line]));
            }
            if (is_string($itemId)) {
                $seen[$itemId] = true;
            }
        }
    }

    /** Valid lines only (first occurrence of a request line, positive numeric qty). */
    private function validLines(Shipment $shipment): array
    {
        $items = $shipment->request->items->keyBy('id');
        $lines = [];

        foreach ($shipment->planned_qty ?? [] as $line) {
            $itemId = is_array($line) ? ($line['request_item_id'] ?? null) : null;
            $qty = is_array($line) ? ($line['qty'] ?? null) : null;
            if (is_string($itemId) && $items->has($itemId) && is_numeric($qty) && $qty > 0 && ! isset($lines[$itemId])) {
                $lines[$itemId] = ['item' => $items->get($itemId), 'qty' => (float) $qty];
            }
        }

        return $lines;
    }

    private function lineQty(Shipment $shipment, string $itemId): float
    {
        return $this->validLines($shipment)[$itemId]['qty'] ?? 0.0;
    }

    private function checkAssignment(Trip $trip, Collection $violations): void
    {
        if ($trip->jobs->isEmpty()) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_JOBS, 'has no shipments'));
        }
        if ($trip->vehicle_id === null) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_VEHICLE, 'has no vehicle'));
        }
        if ($trip->scheduled_depart_at === null) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_SCHEDULE, 'has no departure time'));
        }

        $drivers = $trip->crew->filter(fn (TripCrew $c) => $c->role->value === 'driver')->count();
        if ($drivers === 0) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_DRIVER, 'has no driver'));
        } elseif ($drivers > 1) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_MULTIPLE_DRIVERS, "has {$drivers} drivers"));
        }
    }

    /** Why the vehicle cannot take the trip: `retired`, or the type of the block overlapping the trip date. */
    private function unavailableReason(Vehicle $vehicle, Trip $trip): string
    {
        if ($vehicle->status === VehicleStatus::Retired) {
            return $vehicle->status->value;
        }
        $block = $this->availability->blocksOn($vehicle, $trip->trip_date->toDateString())->orderBy('starts_at')->first();

        return $block?->block_type->value ?? $vehicle->status->value;
    }

    /** @param  string[]  $ownTripIds */
    private function checkVehicle(Trip $trip, array $ownTripIds, Collection $violations): void
    {
        $vehicle = $trip->vehicle;
        if ($vehicle === null) {
            return;
        }

        if (! $this->availability->statusAllowsAssignment($vehicle, $trip->trip_date->toDateString())) {
            $violations->push($this->tripError($trip, ViolationCode::VEHICLE_UNAVAILABLE,
                "uses {$vehicle->plate_no}, which is ".$this->unavailableReason($vehicle, $trip), ['vehicle_id' => $vehicle->id]));
        }

        foreach ($this->availability->conflicts($vehicle, $trip->trip_date->toDateString(), $trip->shift, $ownTripIds) as $other) {
            $context = ['vehicle_id' => $vehicle->id, 'other_trip' => $other->code];
            $violations->push(VehicleAvailability::isCommitted($other)
                ? $this->tripError($trip, ViolationCode::VEHICLE_DOUBLE_BOOKED,
                    "uses {$vehicle->plate_no}, already booked on a submitted or active plan the same date/shift", $context)
                : ConstraintViolation::warning(ViolationCode::VEHICLE_TENTATIVELY_BOOKED,
                    "Trip {$trip->code} uses {$vehicle->plate_no}, also used in another draft plan the same date/shift; whichever is approved first gets it.",
                    'trip', $trip->id, $trip->code, $context));
        }
    }

    /** Capacity and cargo safety of everything loaded on the trip (FR-013, FR-014). */
    private function checkLoad(Trip $trip, Collection $violations): void
    {
        $weight = 0.0;
        $volume = 0.0;
        $classes = [];
        $weightUnknown = false;
        $volumeUnknown = false;

        foreach ($trip->jobs as $job) {
            if ($job->shipment->status === ShipmentStatus::Cancelled) {
                continue;
            }
            foreach ($this->validLines($job->shipment) as ['item' => $item, 'qty' => $qty]) {
                /** @var RequestItem $item */
                $share = ($item->qty !== null && (float) $item->qty > 0) ? $qty / (float) $item->qty : 1.0;

                if ($item->weight_kg === null) {
                    $weightUnknown = true;
                } else {
                    $weight += (float) $item->weight_kg * $share;
                }
                if ($item->volume_m3 === null) {
                    $volumeUnknown = true;
                } else {
                    $volume += (float) $item->volume_m3 * $share;
                }
                $classes[$item->cargo_class ?? CargoClass::General->value] = true;
            }
        }

        $vehicle = $trip->vehicle;
        if ($weightUnknown) {
            $violations->push($this->tripError($trip, ViolationCode::WEIGHT_UNKNOWN,
                'carries cargo without a weight; complete the weight so capacity can be checked (APR-0006)'));
        }

        if ($vehicle !== null) {
            if ($weight > (float) $vehicle->capacity_weight_kg + 0.0005) {
                $violations->push($this->tripError($trip, ViolationCode::CAPACITY_WEIGHT,
                    sprintf('carries %.1f kg; %s takes %.1f kg', $weight, $vehicle->plate_no, $vehicle->capacity_weight_kg),
                    ['load_kg' => round($weight, 2), 'capacity_kg' => (float) $vehicle->capacity_weight_kg]));
            }
            if ($vehicle->capacity_volume_m3 !== null) {
                if ($volume > (float) $vehicle->capacity_volume_m3 + 0.0005) {
                    $violations->push($this->tripError($trip, ViolationCode::CAPACITY_VOLUME,
                        sprintf('carries %.2f m3; %s takes %.2f m3', $volume, $vehicle->plate_no, $vehicle->capacity_volume_m3),
                        ['load_m3' => round($volume, 3), 'capacity_m3' => (float) $vehicle->capacity_volume_m3]));
                }
                if ($volumeUnknown && $volume > 0) { // partial volume data only; volume is an optional field
                    $violations->push(ConstraintViolation::warning(ViolationCode::VOLUME_UNKNOWN,
                        "Trip {$trip->code} has cargo without a volume; volume is checked on known values only.",
                        'trip', $trip->id, $trip->code));
                }
            }

            foreach (array_keys($classes) as $class) {
                $cargo = CargoClass::tryFrom($class);
                if ($cargo === null || ! $vehicle->canCarry($cargo)) {
                    $violations->push($this->tripError($trip, ViolationCode::CARGO_NOT_ELIGIBLE,
                        "carries {$class}, which {$vehicle->plate_no} is not registered for",
                        ['cargo_class' => $class, 'vehicle_id' => $vehicle->id]));
                }
            }
        }

        $this->checkCompatibility($trip, array_keys($classes), $violations);
    }

    /** @param  string[]  $classes */
    private function checkCompatibility(Trip $trip, array $classes, Collection $violations): void
    {
        sort($classes);
        foreach ($classes as $i => $a) {
            foreach (array_slice($classes, $i + 1) as $b) {
                $rule = $this->matrix[$a.'|'.$b] ?? null; // classes sorted, so key order matches storage
                if ($rule?->is_allowed) {
                    continue;
                }

                // Missing pair or unknown class: fail closed as an error.
                $severity = $rule?->severity ?? RuleSeverity::Error;
                $violations->push(new ConstraintViolation(ViolationCode::CARGO_INCOMPATIBLE, $severity,
                    "Trip {$trip->code} mixes {$a} and {$b}, which may not share a trip.",
                    'trip', $trip->id, $trip->code,
                    ['pair' => [$a, $b], 'rule_id' => $rule?->id, 'provisional' => $rule?->is_provisional ?? true]));
            }
        }
    }

    /** @param  string[]  $ownTripIds */
    private function checkCrew(Trip $trip, array $ownTripIds, Collection $violations): void
    {
        foreach ($trip->crew->sortBy('member.name') as $assignment) {
            $member = $assignment->member;
            if (! $member->is_active) {
                $violations->push($this->tripError($trip, ViolationCode::CREW_INACTIVE,
                    "has inactive crew member {$member->name}", ['crew_member_id' => $member->id]));
            }

            foreach ($this->crewClashes($member, $trip, $ownTripIds) as $other) {
                $context = ['crew_member_id' => $member->id, 'other_trip' => $other->code];
                $violations->push(VehicleAvailability::isCommitted($other)
                    ? $this->tripError($trip, ViolationCode::CREW_DOUBLE_BOOKED,
                        "has {$member->name}, already on a submitted or active plan the same date/shift", $context)
                    : ConstraintViolation::warning(ViolationCode::CREW_TENTATIVELY_BOOKED,
                        "Trip {$trip->code} has {$member->name}, also in another draft plan the same date/shift.",
                        'trip', $trip->id, $trip->code, $context));
            }
        }
    }

    /**
     * Other live plans' trips (committed or tentative, APR-0007) on which this crew member works at the same date/shift.
     *
     * @param  string[]  $ownTripIds
     * @return Collection<int, Trip>
     */
    private function crewClashes(CrewMember $member, Trip $trip, array $ownTripIds): Collection
    {
        $planStatuses = array_map(fn ($s) => $s->value, [...VehicleAvailability::COMMITTED_PLAN_STATUSES, ...VehicleAvailability::TENTATIVE_PLAN_STATUSES]);

        return Trip::query()
            ->with('plan:id,code,status')
            ->whereHas('plan', fn ($q) => $q->whereIn('status', $planStatuses))
            ->whereIn('id', TripCrew::query()->select('trip_id')->where('crew_member_id', $member->id))
            ->whereNotIn('id', $ownTripIds)
            ->whereDate('trip_date', $trip->trip_date->toDateString())
            ->whereNotIn('status', array_map(fn (TripStatus $s) => $s->value, self::INACTIVE_TRIP_STATUSES))
            ->when($trip->shift !== null, fn ($q) => $q->where(fn ($w) => $w->where('shift', $trip->shift)->orWhereNull('shift')))
            ->orderBy('code')
            ->get();
    }

    /**
     * Vehicle or crew used twice within the same plan, same date and overlapping shift.
     *
     * @param  Collection<int, Trip>  $trips  active trips in stable order
     */
    private function checkClashesInsidePlan(Collection $trips, Collection $violations): void
    {
        foreach ($trips as $i => $a) {
            foreach ($trips->slice($i + 1) as $b) {
                if (! $a->trip_date->isSameDay($b->trip_date) || ! $this->shiftsOverlap($a->shift, $b->shift)) {
                    continue;
                }
                if ($a->vehicle_id !== null && $a->vehicle_id === $b->vehicle_id) {
                    $violations->push($this->tripError($b, ViolationCode::VEHICLE_DOUBLE_BOOKED,
                        "uses the same vehicle as {$a->code} in this plan", ['other_trip' => $a->code]));
                }
                $shared = $a->crew->pluck('crew_member_id')->intersect($b->crew->pluck('crew_member_id'))->sort();
                foreach ($shared as $memberId) {
                    $violations->push($this->tripError($b, ViolationCode::CREW_DOUBLE_BOOKED,
                        "shares a crew member with {$a->code} in this plan", ['crew_member_id' => $memberId, 'other_trip' => $a->code]));
                }
            }
        }
    }

    /** Time windows and deadlines are warnings (APR-0005 D-02). */
    private function checkSchedule(Trip $trip, Collection $violations): void
    {
        foreach ($trip->stops as $stop) {
            $location = $stop->location;
            if ($location === null || $stop->planned_arrival_at === null
                || ($location->time_window_start === null && $location->time_window_end === null)) {
                continue;
            }
            $at = $stop->planned_arrival_at->format('H:i');
            $from = $location->time_window_start ? substr($location->time_window_start, 0, 5) : '00:00';
            $to = $location->time_window_end ? substr($location->time_window_end, 0, 5) : '23:59';
            if ($at < $from || $at > $to) {
                $violations->push(ConstraintViolation::warning(ViolationCode::TIME_WINDOW_MISSED,
                    "Trip {$trip->code} reaches {$stop->label} at {$at}, outside {$from}–{$to}.",
                    'stop', $stop->id, $stop->label, ['trip' => $trip->code, 'planned' => $at, 'window' => [$from, $to]]));
            }
        }

        $arrival = $trip->planned_arrival_at ?? $trip->scheduled_depart_at;
        if ($arrival === null) {
            return;
        }
        foreach ($trip->jobs->map(fn ($job) => $job->shipment->request)->unique('id') as $request) {
            if ($request->needed_by !== null && $arrival->greaterThan($request->needed_by)) {
                $violations->push(ConstraintViolation::warning(ViolationCode::DEADLINE_MISSED,
                    "Request {$request->code} is needed by {$request->needed_by->toDateTimeString()}; trip {$trip->code} arrives {$arrival->toDateTimeString()}.",
                    'request', $request->id, $request->code, ['trip' => $trip->code]));
            }
        }
    }

    private function shiftsOverlap(?string $a, ?string $b): bool
    {
        return $a === null || $b === null || $a === $b;
    }

    /** @param  array<string, mixed>  $context */
    private function tripError(Trip $trip, string $code, string $what, array $context = []): ConstraintViolation
    {
        return ConstraintViolation::error($code, "Trip {$trip->code} {$what}.", 'trip', $trip->id, $trip->code, $context);
    }
}
