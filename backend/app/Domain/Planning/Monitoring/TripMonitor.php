<?php

namespace App\Domain\Planning\Monitoring;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Support\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Status-based trip monitoring for one day (`GET /trips`): progress per trip from its stops, jobs and the last
 * accepted field event, plus a flag for trips that need attention. No GPS is collected (DATABASE-SCHEMA §14), so
 * "live" means the latest state reported by the crew app.
 */
class TripMonitor
{
    public const MAX_TRIPS = 300;

    /** Departure is called late this long after the scheduled time when the trip has not started. */
    public const DEPARTURE_GRACE_MINUTES = 30;

    /** Statuses in which a trip has not started yet. */
    private const NOT_STARTED = [TripStatus::Planned, TripStatus::Assigned, TripStatus::Ready];

    /** Statuses in which the trip is on the road. */
    private const ON_ROAD = [TripStatus::InTransit, TripStatus::PartiallyCompleted];

    /** Job results that count as done, and as a problem. */
    public const JOB_DONE = [TripJobStatus::Delivered, TripJobStatus::PickedUp];

    public const JOB_PROBLEM = [TripJobStatus::Failed, TripJobStatus::Partial, TripJobStatus::Deferred, TripJobStatus::Escalated];

    /**
     * @return array{trips: list<array<string, mixed>>, counts: array<string, int>, truncated: bool}
     */
    public function forDay(CarbonImmutable $day, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        $trips = Trip::query()
            ->with([
                'vehicle:id,plate_no,type',
                'driver:id,name',
                'stops:id,trip_id,seq,label,planned_arrival_at,arrived_at,departed_at',
                'jobs:id,trip_id,status',
            ])
            ->where(fn ($q) => $q->whereDate('trip_date', $day->toDateString())
                // Today also shows what an earlier day left open: a trip that never departed or never came back.
                ->when($day->toDateString() === BusinessDay::dateOf($now), fn ($q) => $q->orWhere(fn ($open) => $open
                    ->whereDate('trip_date', '<', $day->toDateString())
                    ->whereIn('status', array_map(fn (TripStatus $s) => $s->value, [...self::NOT_STARTED, ...self::ON_ROAD]))
                    ->whereHas('plan', fn ($plan) => $plan->where('status', PlanStatus::Active->value)))))
            ->whereNotIn('status', [TripStatus::Draft->value, TripStatus::Cancelled->value])
            ->orderBy('scheduled_depart_at')
            ->orderBy('code')
            ->limit(self::MAX_TRIPS + 1)
            ->get();

        $truncated = $trips->count() > self::MAX_TRIPS;
        $trips = $trips->take(self::MAX_TRIPS);
        $lastEvents = $this->lastEvents($trips);

        $rows = $trips->map(fn (Trip $trip) => $this->row($trip, $lastEvents[$trip->id] ?? null, $now))->values()->all();

        $counts = ['total' => count($rows), 'notStarted' => 0, 'onRoad' => 0, 'finished' => 0, 'attention' => 0];
        foreach ($rows as $row) {
            $counts[$row['phase']]++;
            if ($row['attention'] !== null) {
                $counts['attention']++;
            }
        }

        return ['trips' => $rows, 'counts' => $counts, 'truncated' => $truncated];
    }

    /**
     * Latest accepted field event per trip.
     *
     * @param  Collection<int, Trip>  $trips
     * @return array<string, array{type: string, at: string}>
     */
    private function lastEvents(Collection $trips): array
    {
        if ($trips->isEmpty()) {
            return [];
        }

        $latest = [];
        FieldEvent::query()
            ->whereIn('trip_id', $trips->pluck('id')->all())
            ->where('status', 'accepted')
            ->orderBy('client_at')
            ->get(['trip_id', 'type', 'client_at'])
            ->each(function (FieldEvent $event) use (&$latest): void {
                $latest[$event->trip_id] = ['type' => $event->type, 'at' => $event->client_at->toIso8601String()];
            });

        return $latest;
    }

    /**
     * @param  array{type: string, at: string}|null  $lastEvent
     * @return array<string, mixed>
     */
    private function row(Trip $trip, ?array $lastEvent, CarbonImmutable $now): array
    {
        $stops = $trip->stops->sortBy('seq')->values();
        $nextStop = $stops->first(fn (TripStop $stop) => $stop->arrived_at === null);
        $jobsDone = $trip->jobs->filter(fn ($job) => in_array($job->status, self::JOB_DONE, true))->count();
        $jobsProblem = $trip->jobs->filter(fn ($job) => in_array($job->status, self::JOB_PROBLEM, true))->count();

        $phase = match (true) {
            in_array($trip->status, self::NOT_STARTED, true) => 'notStarted',
            in_array($trip->status, self::ON_ROAD, true) => 'onRoad',
            default => 'finished',
        };

        return [
            'id' => $trip->id,
            'code' => $trip->code,
            'planId' => $trip->plan_id,
            'status' => $trip->status->value,
            'phase' => $phase,
            'date' => $trip->trip_date->toDateString(),
            'shift' => $trip->shift,
            'scheduledDepartAt' => $trip->scheduled_depart_at?->toIso8601String(),
            'plannedReturnAt' => $trip->planned_return_at?->toIso8601String(),
            'vehicle' => $trip->vehicle ? ['id' => $trip->vehicle->id, 'plateNo' => $trip->vehicle->plate_no, 'type' => $trip->vehicle->type] : null,
            'driver' => $trip->driver ? ['id' => $trip->driver->id, 'name' => $trip->driver->name] : null,
            'stops' => ['total' => $stops->count(), 'arrived' => $stops->whereNotNull('arrived_at')->count()],
            'jobs' => ['total' => $trip->jobs->count(), 'done' => $jobsDone, 'problem' => $jobsProblem],
            'nextStop' => $phase === 'finished' || $nextStop === null ? null : [
                'label' => $nextStop->label,
                'plannedArrivalAt' => $nextStop->planned_arrival_at?->toIso8601String(),
            ],
            'lastEvent' => $lastEvent,
            'attention' => $this->attention($trip, $phase, $nextStop, $jobsProblem, $now),
        ];
    }

    /** The most pressing reason to look at the trip, or null. */
    private function attention(Trip $trip, string $phase, ?TripStop $nextStop, int $jobsProblem, CarbonImmutable $now): ?string
    {
        if ($phase === 'notStarted' && ($trip->trip_date->toDateString() < BusinessDay::dateOf($now)
            || $trip->scheduled_depart_at?->copy()->addMinutes(self::DEPARTURE_GRACE_MINUTES)->lt($now))) {
            return 'late_departure';
        }
        if ($phase === 'onRoad' && $nextStop?->planned_arrival_at !== null && $nextStop->planned_arrival_at->lt($now)) {
            return 'late_arrival';
        }
        if ($phase === 'onRoad' && $trip->planned_return_at !== null && $trip->planned_return_at->lt($now)) {
            return 'late_return';
        }
        if ($jobsProblem > 0) {
            return 'job_problem';
        }

        return null;
    }
}
