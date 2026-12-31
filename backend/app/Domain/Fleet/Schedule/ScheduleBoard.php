<?php

namespace App\Domain\Fleet\Schedule;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Http\Resources\VehicleResource;
use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Shift;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Fleet\Services\VehicleAvailability;
use App\Domain\Planning\Models\Trip;
use App\Support\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Schedule board (FR-024..024b, SYSTEM-FLOW §7.1): rows per vehicle and crew member with their trips, blocks, leave
 * and not-ready periods over at most 14 days, plus the clashes between trips of the same resource.
 *
 * Bookings and the clash rule come from `VehicleAvailability`, the service the plan validator uses (rule 8): live
 * trips only, a clash is overlapping times (or the same date and shift when a time is missing). Severity is `error` only when both trips belong
 * to committed (submitted or approved) plans, otherwise `warning` (rule 7). A fixed number of queries per request,
 * whatever the number of rows (no per-row lookups).
 */
class ScheduleBoard
{
    public const MAX_DAYS = 14;

    /** Rows per resource type; the response says `truncated` when more exist. */
    public const MAX_ROWS = 200;

    public function __construct(private readonly VehicleAvailability $availability) {}

    /**
     * @param  array{from: string, to: string, resource?: string, vehicleType?: string, ownership?: string, depotId?: string, readiness?: string, crewRole?: string}  $filters
     * @param  bool  $redact  SEC-04 (D-S7-9): viewers who do not build plans get no trip or plan ids and codes
     * @return array{rows: list<array<string, mixed>>, clashes: list<array<string, mixed>>, truncated: bool}
     */
    public function build(array $filters, bool $redact): array
    {
        $from = CarbonImmutable::parse($filters['from'], BusinessDay::ZONE)->startOfDay();
        $to = CarbonImmutable::parse($filters['to'], BusinessDay::ZONE)->startOfDay();
        $end = $to->addDay(); // exclusive
        $resource = $filters['resource'] ?? 'both';
        $truncated = false;

        $vehicles = collect();
        if ($resource !== 'crew') {
            $vehicles = Vehicle::query()
                ->where('status', '!=', VehicleStatus::Retired->value)
                ->when(isset($filters['vehicleType']), fn ($q) => $q->where('type', $filters['vehicleType']))
                ->when(isset($filters['ownership']), fn ($q) => $q->where('ownership', $filters['ownership']))
                ->when(isset($filters['depotId']), fn ($q) => $q->where('home_depot_id', $filters['depotId']))
                ->when(isset($filters['readiness']), fn ($q) => $q->readiness($filters['readiness'], $from->toDateString()))
                ->orderBy('plate_no')->orderBy('id')
                ->limit(self::MAX_ROWS + 1)
                ->get(['id', 'plate_no', 'type', 'stnk_expires_on', 'kir_expires_on', 'insurance_expires_on']);
            $truncated = $vehicles->count() > self::MAX_ROWS;
            $vehicles = $vehicles->take(self::MAX_ROWS);
        }

        $crew = collect();
        if ($resource !== 'vehicle') {
            $crew = CrewMember::query()
                ->where('is_active', true)
                ->when(isset($filters['crewRole']), fn ($q) => $q->where('role', $filters['crewRole']))
                ->orderBy('name')->orderBy('id')
                ->limit(self::MAX_ROWS + 1)
                ->get(['id', 'name', 'role', 'license_expires_on']);
            $truncated = $truncated || $crew->count() > self::MAX_ROWS;
            $crew = $crew->take(self::MAX_ROWS);
        }

        $vehicleIds = $vehicles->pluck('id')->all();
        $crewIds = $crew->pluck('id')->all();

        $blocks = $vehicleIds === [] ? collect() : VehicleBlock::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->overlapping($from->utc(), $end->utc())
            ->orderBy('starts_at')
            ->get(['id', 'vehicle_id', 'block_type', 'starts_at', 'ends_at', 'reason'])
            ->groupBy('vehicle_id');

        $leaves = $crewIds === [] ? collect() : CrewLeave::query()
            ->whereIn('crew_member_id', $crewIds)
            ->where('from_date', '<=', $to->toDateString())
            ->where('to_date', '>=', $from->toDateString())
            ->orderBy('from_date')
            ->get(['id', 'crew_member_id', 'from_date', 'to_date'])
            ->groupBy('crew_member_id');

        $trips = ($vehicleIds === [] && $crewIds === []) ? collect() : $this->availability->liveTrips()
            ->with(['plan:id,code,status', 'crew:id,trip_id,crew_member_id'])
            // Also a trip that left earlier and is still out in this period.
            ->where(fn ($w) => $w->where('trip_date', '>=', $from->toDateString())->orWhere('planned_return_at', '>', $from->utc()))
            ->where('trip_date', '<=', $to->toDateString())
            ->where(fn ($w) => $w->whereIn('vehicle_id', $vehicleIds)
                ->orWhereHas('crew', fn ($c) => $c->whereIn('crew_member_id', $crewIds)))
            ->orderBy('trip_date')->orderBy('scheduled_depart_at')->orderBy('code')
            ->get(['id', 'code', 'plan_id', 'vehicle_id', 'status', 'trip_date', 'shift', 'scheduled_depart_at', 'planned_return_at']);

        $shifts = Shift::query()->where('is_active', true)->get(['code', 'starts_at', 'ends_at'])->keyBy('code');

        $rows = [];
        $clashes = [];

        foreach ($vehicles as $vehicle) {
            $own = $trips->where('vehicle_id', $vehicle->id)->values();
            $entries = $own->map(fn (Trip $t) => $this->tripEntry($t, $shifts, $redact))->all();
            foreach ($blocks->get($vehicle->id, collect()) as $block) {
                $entries[] = $this->blockEntry($block->block_type->value, CarbonImmutable::parse($block->starts_at), $block->ends_at ? CarbonImmutable::parse($block->ends_at) : $end, $block->reason);
            }
            $expired = collect(VehicleResource::DOCUMENTS)
                ->map(fn (array $doc) => $vehicle->{$doc[1]})
                ->filter(fn ($date) => $date !== null && $this->day($date)->lt($to))
                ->map(fn ($date) => $this->day($date));
            if ($expired->isNotEmpty()) {
                $start = $expired->min()->addDay()->max($from);
                $entries[] = $this->blockEntry('not_ready', $start, $end, 'Dokumen kendaraan kedaluwarsa: '.strtoupper($expired->keys()->implode(', ')));
            }
            $rows[] = $this->row('vehicle', $vehicle->id, $vehicle->plate_no, $entries);
            array_push($clashes, ...$this->clashes('vehicle', $vehicle->id, $own, $shifts, $redact));
        }

        foreach ($crew as $member) {
            $own = $trips->filter(fn (Trip $t) => $t->crew->contains('crew_member_id', $member->id))->values();
            $entries = $own->map(fn (Trip $t) => $this->tripEntry($t, $shifts, $redact))->all();
            foreach ($leaves->get($member->id, collect()) as $leave) {
                // The leave reason is restricted (DATABASE-SCHEMA 5.4): the board shows the period only.
                $entries[] = $this->blockEntry('leave', $this->day($leave->from_date), $this->day($leave->to_date)->addDay(), null);
            }
            if ($member->license_expires_on !== null && $this->day($member->license_expires_on)->lt($to)) {
                $start = $this->day($member->license_expires_on)->addDay()->max($from);
                $entries[] = $this->blockEntry('not_ready', $start, $end, 'SIM kedaluwarsa');
            }
            $rows[] = $this->row('crew', $member->id, $member->name, $entries, ['crewRole' => $member->role?->value]);
            array_push($clashes, ...$this->clashes('crew', $member->id, $own, $shifts, $redact));
        }

        return ['rows' => $rows, 'clashes' => $clashes, 'truncated' => $truncated];
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function row(string $type, string $id, string $label, array $entries, array $extra = []): array
    {
        usort($entries, fn (array $a, array $b) => strcmp($a['from'], $b['from']));

        return ['resourceType' => $type, 'resourceId' => $id, 'label' => $label, ...$extra, 'entries' => $entries];
    }

    /** @return array<string, mixed> */
    private function tripEntry(Trip $trip, Collection $shifts, bool $redact): array
    {
        [$start, $finish] = $this->interval($trip, $shifts);

        return [
            'kind' => 'trip',
            'tripId' => $redact ? null : $trip->id,
            'tripCode' => $redact ? null : $trip->code,
            'planId' => $redact ? null : $trip->plan_id,
            'planCode' => $redact ? null : $trip->plan?->code,
            'planStatus' => $trip->plan?->status->value,
            'tentative' => ! VehicleAvailability::isCommitted($trip),
            'from' => $start->toIso8601String(),
            'to' => $finish->toIso8601String(),
            'shift' => $trip->shift,
            // Planned times as instants, for the clock labels of the board; null while not planned.
            'departAt' => $trip->scheduled_depart_at?->toIso8601String(),
            'returnAt' => $trip->planned_return_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function blockEntry(string $type, CarbonImmutable $start, CarbonImmutable $finish, ?string $reason): array
    {
        return ['kind' => 'block', 'blockType' => $type, 'from' => $start->setTimezone(BusinessDay::ZONE)->toIso8601String(), 'to' => $finish->setTimezone(BusinessDay::ZONE)->toIso8601String(), 'reason' => $reason];
    }

    /**
     * Display interval of a trip (SYSTEM-FLOW §7.1 rules 1-3): shift start to shift end (next day across midnight),
     * `planned_return_at` when set; no shift or an unknown label = the whole trip date.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function interval(Trip $trip, Collection $shifts): array
    {
        $date = $this->day($trip->trip_date);
        $shift = $trip->shift === null ? null : $shifts->get($trip->shift);
        if ($shift === null) {
            $start = $date;
            $finish = $date->addDay();
        } else {
            $start = $date->setTimeFromTimeString((string) $shift->starts_at);
            $finish = $date->setTimeFromTimeString((string) $shift->ends_at);
            if ($shift->crossesMidnight()) {
                $finish = $finish->addDay();
            }
        }
        if ($trip->planned_return_at !== null) {
            $finish = CarbonImmutable::parse($trip->planned_return_at)->setTimezone(BusinessDay::ZONE);
        }

        return [$start, $finish->max($start)];
    }

    /** Midnight WIB of a date column. */
    private function day(\DateTimeInterface $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->format('Y-m-d'), BusinessDay::ZONE);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function plannedTimes(Trip $trip): array
    {
        return [CarbonImmutable::parse($trip->scheduled_depart_at), CarbonImmutable::parse($trip->planned_return_at)];
    }

    /**
     * Pairs of trips of one resource that clash under the validator's rule.
     *
     * @param  Collection<int, Trip>  $trips
     * @return list<array<string, mixed>>
     */
    private function clashes(string $type, string $id, Collection $trips, Collection $shifts, bool $redact): array
    {
        $found = [];
        foreach ($trips as $i => $a) {
            foreach ($trips->slice($i + 1) as $b) {
                if (! VehicleAvailability::tripsClash($a, $b)) {
                    continue;
                }
                $timed = VehicleAvailability::isTimed($a) && VehicleAvailability::isTimed($b);
                [$aFrom, $aTo] = $timed ? $this->plannedTimes($a) : $this->interval($a, $shifts);
                [$bFrom, $bTo] = $timed ? $this->plannedTimes($b) : $this->interval($b, $shifts);
                $overlapFrom = $aFrom->max($bFrom);
                $overlapTo = $aTo->min($bTo)->max($overlapFrom);
                $found[] = [
                    'resourceType' => $type,
                    'resourceId' => $id,
                    'severity' => VehicleAvailability::isCommitted($a) && VehicleAvailability::isCommitted($b) ? 'error' : 'warning',
                    'a' => $this->side($a, $redact),
                    'b' => $this->side($b, $redact),
                    'overlapFrom' => $overlapFrom->toIso8601String(),
                    'overlapTo' => $overlapTo->toIso8601String(),
                ];
            }
        }

        return $found;
    }

    /** @return array<string, mixed> */
    private function side(Trip $trip, bool $redact): array
    {
        return [
            'tripId' => $redact ? null : $trip->id,
            'tripCode' => $redact ? null : $trip->code,
            'planId' => $redact ? null : $trip->plan_id,
            'planCode' => $redact ? null : $trip->plan?->code,
            'planStatus' => $trip->plan?->status->value,
        ];
    }
}
