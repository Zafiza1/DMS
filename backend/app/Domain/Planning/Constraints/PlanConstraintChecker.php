<?php

namespace App\Domain\Planning\Constraints;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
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
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Support\BusinessDay;
use App\Support\Language\Language;
use Illuminate\Support\Collection;

/**
 * Constraint engine for a Distribution Plan (T-025; FR-011, FR-013, FR-014, FR-016; concept §7.3;
 * APR-0005 D-02/D-05, APR-0006).
 *
 * Deny by default: cargo pairs use the fail-closed matrix (a missing pair is forbidden), vehicle
 * availability the shared VehicleAvailability rules, crew clashes `trip_crew` (authoritative for
 * driver and crew, incl. external crew without a login). Capacity is checked on weight, volume and floor area
 * (CR-0002); a request without its dimensions or a vehicle without a capacity value is an error.
 *
 * Load model: `distribution_requests.cargo_weight_kg` / `cargo_volume_m3` / `cargo_area_m2` are the only capacity source
 * (line weight and volume are informational); a shipment carrying part of a request carries the same share of them.
 * Cancelled/closed trips and cancelled shipments take no part in the plan.
 * Eligibility (blocks, documents, leave, SIM class; FR-025) lives in EligibilityRules, shared with the daily re-check.
 */
class PlanConstraintChecker
{
    private const INACTIVE_TRIP_STATUSES = [TripStatus::Cancelled, TripStatus::Closed];

    /** @var array<string, CargoCompatibilityRule>|null matrix keyed "a|b" (a < b), loaded once per check */
    private ?array $matrix = null;

    public function __construct(private readonly VehicleAvailability $availability, private readonly EligibilityRules $eligibility) {}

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
            $violations->push(...$this->eligibility->check($trip)); // FR-025: blocks, documents, leave, SIM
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

    /**
     * What stands against this person working on the trip in this role: inactive, busy elsewhere, on leave, licence.
     *
     * @return Collection<int, ConstraintViolation>
     */
    public function crewIssues(Trip $trip, CrewMember $member, CrewRole $role): Collection
    {
        $assignment = (new TripCrew(['trip_id' => $trip->id, 'crew_member_id' => $member->id, 'role' => $role->value]))->setRelation('member', $member);
        $probe = (clone $trip)->setRelation('crew', collect([$assignment]));
        $violations = collect();
        $this->checkCrew($probe, [], $violations);

        return $violations->merge($this->eligibility->check($probe)->filter(fn (ConstraintViolation $v) => ($v->context['resource_type'] ?? null) === 'crew'))->values();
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
                    Language::pick("Kiriman {$shipment->code} belum dimasukkan ke perjalanan.", "Shipment {$shipment->code} is not assigned to a trip."), 'shipment', $shipment->id, $shipment->code));
            } elseif ($activeTrips->count() > 1) {
                $violations->push(ConstraintViolation::error(ViolationCode::SHIPMENT_ON_MULTIPLE_TRIPS,
                    Language::pick("Kiriman {$shipment->code} ada di {$activeTrips->count()} perjalanan; pecah menjadi kiriman terpisah.", "Shipment {$shipment->code} is on {$activeTrips->count()} trips; split it into separate shipments instead."),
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
                        Language::pick("Permintaan {$request->code} baris {$item->line_no}: direncanakan {$planned} dari {$item->qty} {$item->uom}.", "Request {$request->code} line {$item->line_no}: planned {$planned} of {$item->qty} {$item->uom}."),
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
                    Language::pick("Kiriman {$shipment->code} punya baris yang bukan jumlah positif dari muatan permintaannya.", "Shipment {$shipment->code} has a line that is not a single positive quantity of its request's cargo."),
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
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_JOBS, Language::pick('belum punya kiriman', 'has no shipments')));
        }
        if ($trip->vehicle_id === null) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_VEHICLE, Language::pick('belum punya kendaraan', 'has no vehicle')));
        }
        if ($trip->scheduled_depart_at === null) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_SCHEDULE, Language::pick('belum punya jam berangkat', 'has no departure time')));
        }

        // The crew is chosen on the work order, after the approval; a crew that is named must have one driver.
        $drivers = $trip->crew->filter(fn (TripCrew $c) => $c->role->value === 'driver')->count();
        if ($drivers === 0 && $trip->crew->isNotEmpty()) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_NO_DRIVER, Language::pick('belum punya sopir', 'has no driver')));
        } elseif ($drivers > 1) {
            $violations->push($this->tripError($trip, ViolationCode::TRIP_MULTIPLE_DRIVERS, Language::pick("punya {$drivers} sopir", "has {$drivers} drivers")));
        }
    }

    /** @param  string[]  $ownTripIds */
    private function checkVehicle(Trip $trip, array $ownTripIds, Collection $violations): void
    {
        $vehicle = $trip->vehicle;
        if ($vehicle === null) {
            return;
        }

        foreach ($this->availability->clashesWith($trip, $this->availability->liveTrips()->where('vehicle_id', $vehicle->id), $ownTripIds) as $other) {
            $context = ['vehicle_id' => $vehicle->id, 'other_trip' => $other->code];
            $violations->push(VehicleAvailability::isCommitted($other)
                ? $this->tripError($trip, ViolationCode::VEHICLE_DOUBLE_BOOKED,
                    Language::pick("memakai {$vehicle->plate_no} yang sudah dipakai rencana lain (diajukan atau aktif) pada waktu yang bertumpuk", "uses {$vehicle->plate_no}, already booked on a submitted or active plan at an overlapping time"), $context)
                : ConstraintViolation::warning(ViolationCode::VEHICLE_TENTATIVELY_BOOKED,
                    Language::pick("Perjalanan {$trip->code} memakai {$vehicle->plate_no} yang juga dipakai rencana draf lain pada waktu yang bertumpuk; yang disetujui lebih dulu yang mendapatkannya.", "Trip {$trip->code} uses {$vehicle->plate_no}, also used in another draft plan at an overlapping time; whichever is approved first gets it."),
                    'trip', $trip->id, $trip->code, $context));
        }
    }

    /** Capacity and cargo safety of everything loaded on the trip (FR-013, FR-014, CR-0002). */
    private function checkLoad(Trip $trip, Collection $violations): void
    {
        $load = ['weight' => 0.0, 'volume' => 0.0, 'area' => 0.0];
        $classes = [];
        $incomplete = [];

        foreach ($trip->jobs as $job) {
            if ($job->shipment->status === ShipmentStatus::Cancelled) {
                continue;
            }
            $request = $job->shipment->request;
            $lines = $this->validLines($job->shipment);
            foreach ($lines as ['item' => $item]) {
                $classes[$item->cargo_class ?? CargoClass::General->value] = true;
            }
            $share = $this->requestShare($request, $lines);
            if ($share <= 0) {
                continue;
            }

            $values = ['weight' => $request->cargo_weight_kg, 'volume' => $request->cargo_volume_m3, 'area' => $request->cargo_area_m2];
            foreach ($values as $dimension => $value) {
                if ($value === null || (float) $value <= 0) {
                    $incomplete[$request->code][] = $dimension;
                } else {
                    $load[$dimension] += (float) $value * $share;
                }
            }
        }

        foreach ($incomplete as $code => $dimensions) {
            $dimensions = array_values(array_unique($dimensions));
            $violations->push($this->tripError($trip, ViolationCode::CARGO_DIMENSIONS_REQUIRED,
                Language::pick("membawa permintaan {$code} tanpa ".Language::terms($dimensions).'; lengkapi ukuran muatan supaya kapasitas dapat diperiksa', "carries request {$code} without ".Language::terms($dimensions).'; complete the cargo dimensions so capacity can be checked'),
                ['request' => $code, 'dimensions' => $dimensions]));
        }

        $vehicle = $trip->vehicle;
        if ($vehicle !== null) {
            $capacity = ['weight' => $vehicle->capacity_weight_kg, 'volume' => $vehicle->capacity_volume_m3, 'area' => $vehicle->capacity_deck_area_m2];
            $units = ['weight' => 'kg', 'volume' => 'm3', 'area' => 'm2'];

            $missing = array_keys(array_filter($capacity, fn ($v) => $v === null || (float) $v <= 0));
            if ($missing !== []) {
                $violations->push($this->tripError($trip, ViolationCode::VEHICLE_CAPACITY_MISSING,
                    Language::pick("memakai {$vehicle->plate_no} yang belum punya data kapasitas ".Language::terms($missing), "uses {$vehicle->plate_no}, which has no capacity for ".Language::terms($missing)),
                    ['vehicle_id' => $vehicle->id, 'dimensions' => $missing]));
            }

            $over = [];
            foreach ($capacity as $dimension => $limit) {
                if ($limit !== null && (float) $limit > 0 && $load[$dimension] > (float) $limit + 0.0005) {
                    $over[] = ['dimension' => $dimension, 'unit' => $units[$dimension], 'load' => round($load[$dimension], 3), 'capacity' => (float) $limit];
                }
            }
            if ($over !== []) {
                $violations->push($this->tripError($trip, ViolationCode::CAPACITY_EXCEEDED,
                    Language::pick("melebihi kapasitas {$vehicle->plate_no}: ", "exceeds {$vehicle->plate_no} capacity: ").implode('; ', array_map(
                        fn ($d) => sprintf(Language::pick('%s %.2f dari %.2f %s', '%s %.2f of %.2f %s'), Language::term($d['dimension']), $d['load'], $d['capacity'], $d['unit']), $over)),
                    ['vehicle_id' => $vehicle->id, 'details' => $over]));
            }

            foreach (array_keys($classes) as $class) {
                $cargo = CargoClass::tryFrom($class);
                if ($cargo === null || ! $vehicle->canCarry($cargo)) {
                    $violations->push($this->tripError($trip, ViolationCode::CARGO_NOT_ELIGIBLE,
                        Language::pick('membawa '.Language::term($class)." yang tidak terdaftar untuk {$vehicle->plate_no}", 'carries '.Language::term($class).", which {$vehicle->plate_no} is not registered for"),
                        ['cargo_class' => $class, 'vehicle_id' => $vehicle->id]));
                }
            }
        }

        $this->checkCompatibility($trip, array_keys($classes), $violations);
    }

    /**
     * Share of the request's cargo dimensions a shipment carries (pro rata to the quantity share, CR-0002 FR-014b):
     * the largest carried / requested ratio over the request lines (a line without a quantity counts 1 when carried).
     * Request-level values cannot say which line weighs what, so the max never undercounts the load (conservative, may
     * over-block an uneven split). Nothing is rounded, so the "remainder to the last allocation" rule has nothing to fix.
     *
     * @param  array<string, array{item: RequestItem, qty: float}>  $lines  valid lines of the shipment
     */
    private function requestShare(DistributionRequest $request, array $lines): float
    {
        $items = $request->items;
        if ($items->isEmpty()) {
            return 0.0;
        }
        $share = 0.0;
        foreach ($items as $item) {
            $carried = $lines[$item->id]['qty'] ?? 0.0;
            $share = max($share, ($item->qty !== null && (float) $item->qty > 0) ? min(1.0, $carried / (float) $item->qty) : ($carried > 0 ? 1.0 : 0.0));
        }

        return $share;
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
                    Language::pick("Perjalanan {$trip->code} mencampur ".Language::term($a).' dan '.Language::term($b).' yang tidak boleh satu perjalanan.', "Trip {$trip->code} mixes ".Language::term($a).' and '.Language::term($b).', which may not share a trip.'),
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
                    Language::pick("memakai anggota kru nonaktif {$member->name}", "has inactive crew member {$member->name}"), ['crew_member_id' => $member->id]));
            }

            foreach ($this->crewClashes($member, $trip, $ownTripIds) as $other) {
                $context = ['crew_member_id' => $member->id, 'other_trip' => $other->code];
                $violations->push(VehicleAvailability::isCommitted($other)
                    ? $this->tripError($trip, ViolationCode::CREW_DOUBLE_BOOKED,
                        Language::pick("memakai {$member->name} yang sudah ada di rencana lain (diajukan atau aktif) pada waktu yang bertumpuk", "has {$member->name}, already on a submitted or active plan at an overlapping time"), $context)
                    : ConstraintViolation::warning(ViolationCode::CREW_TENTATIVELY_BOOKED,
                        Language::pick("Perjalanan {$trip->code} memakai {$member->name} yang juga ada di rencana draf lain pada waktu yang bertumpuk.", "Trip {$trip->code} has {$member->name}, also in another draft plan at an overlapping time."),
                        'trip', $trip->id, $trip->code, $context));
            }
        }
    }

    /**
     * Other live plans' trips (committed or tentative, APR-0007) on which this crew member works at an overlapping time.
     *
     * @param  string[]  $ownTripIds
     * @return Collection<int, Trip>
     */
    private function crewClashes(CrewMember $member, Trip $trip, array $ownTripIds): Collection
    {
        return $this->availability->clashesWith($trip, $this->availability->liveTrips()
            ->whereIn('id', TripCrew::query()->select('trip_id')->where('crew_member_id', $member->id)), $ownTripIds);
    }

    /**
     * Vehicle or crew used twice within the same plan at an overlapping time (VehicleAvailability::tripsClash).
     *
     * @param  Collection<int, Trip>  $trips  active trips in stable order
     */
    private function checkClashesInsidePlan(Collection $trips, Collection $violations): void
    {
        foreach ($trips as $i => $a) {
            foreach ($trips->slice($i + 1) as $b) {
                if (! VehicleAvailability::tripsClash($a, $b)) {
                    continue;
                }
                if ($a->vehicle_id !== null && $a->vehicle_id === $b->vehicle_id) {
                    $violations->push($this->tripError($b, ViolationCode::VEHICLE_DOUBLE_BOOKED,
                        Language::pick("memakai kendaraan yang sama dengan {$a->code} di rencana ini", "uses the same vehicle as {$a->code} in this plan"), ['other_trip' => $a->code]));
                }
                $shared = $a->crew->pluck('crew_member_id')->intersect($b->crew->pluck('crew_member_id'))->sort();
                foreach ($shared as $memberId) {
                    $violations->push($this->tripError($b, ViolationCode::CREW_DOUBLE_BOOKED,
                        Language::pick("memakai anggota kru yang sama dengan {$a->code} di rencana ini", "shares a crew member with {$a->code} in this plan"), ['crew_member_id' => $memberId, 'other_trip' => $a->code]));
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
            // Windows are local wall-clock times (WIB); instants are stored in UTC.
            $at = $stop->planned_arrival_at->copy()->timezone('Asia/Jakarta')->format('H:i');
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
                [$needed, $arrives] = array_map(fn ($at) => $at->copy()->timezone(BusinessDay::ZONE)->format('d-m-Y H.i'), [$request->needed_by, $arrival]);
                $violations->push(ConstraintViolation::warning(ViolationCode::DEADLINE_MISSED,
                    Language::pick("Permintaan {$request->code} dibutuhkan {$needed}; perjalanan {$trip->code} tiba {$arrives}.", "Request {$request->code} is needed by {$needed}; trip {$trip->code} arrives {$arrives}."),
                    'request', $request->id, $request->code, ['trip' => $trip->code]));
            }
        }
    }

    /** @param  array<string, mixed>  $context */
    private function tripError(Trip $trip, string $code, string $what, array $context = []): ConstraintViolation
    {
        return ConstraintViolation::error($code, Language::pick("Perjalanan {$trip->code} {$what}.", "Trip {$trip->code} {$what}."), 'trip', $trip->id, $trip->code, $context);
    }
}
