<?php

namespace App\Domain\Planning\Services;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Services\RequestService;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Moves requests along with their trips: on departure to `in_progress`, and to `reconciliation` once every trip that
 * carries the request has a result or is back. The office closes it from there (RequestClosing).
 * Call inside the transaction of the event, under the trip lock.
 */
class DeliveryProgress
{
    private const EPSILON = 0.0005;

    public function __construct(private readonly RequestService $requests) {}

    public function departed(Trip $trip, User $actor): void
    {
        $this->settle($this->requestIds($trip), $actor);
    }

    /** The result of a stop becomes the result of every request whose last stop on this trip it was. */
    public function stopCompleted(Trip $trip, TripStop $stop, Carbon $at, User $actor): void
    {
        $trip->load(['stops.location', 'jobs.shipment']);
        $results = FieldEvent::query()->where('trip_id', $trip->id)->where('type', 'stop.complete')
            ->where('status', FieldEvent::STATUS_ACCEPTED)->get(['stop_id', 'payload'])->keyBy('stop_id');

        $settled = [];
        foreach ($this->liveJobs($trip)->groupBy('distribution_request_id') as $requestId => $jobs) {
            $stops = self::handoverStops($trip, (string) $requestId);
            if (! $stops->contains('id', $stop->id) || $stops->contains(fn (TripStop $s) => ! $results->has($s->id))) {
                continue;
            }
            $this->record($jobs, $stops->map(fn (TripStop $s) => (array) $results->get($s->id)->payload)->values(), $at);
            $settled[] = (string) $requestId;
        }
        $this->settle($settled, $actor);
    }

    public function returned(Trip $trip, User $actor): void
    {
        $this->settle($this->requestIds($trip), $actor);
    }

    /**
     * Brings the status of the requests in line with their trips. Requests in any other status are left alone.
     *
     * @param  list<string>  $requestIds
     */
    public function settle(array $requestIds, User $actor): void
    {
        foreach (DistributionRequest::query()->whereIn('id', $requestIds)->orderBy('id')->lockForUpdate()->get() as $request) {
            $jobs = TripJob::query()->with('trip')->where('distribution_request_id', $request->id)
                ->where('status', '!=', TripJobStatus::Cancelled->value)
                ->whereHas('trip', fn ($q) => $q->where('status', '!=', TripStatus::Cancelled->value)
                    ->whereHas('plan', fn ($q) => $q->where('status', PlanStatus::Active->value)))->get();
            $codes = $jobs->pluck('trip.code')->unique()->implode(', ');

            if ($request->status === RequestStatus::Planned && $jobs->contains(fn (TripJob $job) => $job->trip->actual_depart_at !== null)) {
                $request = $this->requests->transition($request, RequestStatus::InProgress, $actor, $codes);
            }
            if ($request->status === RequestStatus::InProgress && $jobs->isNotEmpty()
                && $jobs->every(fn (TripJob $job) => $job->completed_at !== null || $job->trip->actual_return_at !== null)) {
                $this->requests->transition($request, RequestStatus::Reconciliation, $actor, $codes);
            }
        }
    }

    /**
     * Where a request is handed over on a trip: its delivery stops, else its other stops (a pickup at a supplier).
     * Stops without a link to a request count when the trip carries nothing else.
     *
     * @return Collection<int, TripStop>
     */
    public static function handoverStops(Trip $trip, string $requestId): Collection
    {
        $own = $trip->stops->filter(fn (TripStop $stop) => $stop->location?->distribution_request_id === $requestId);
        $delivery = fn (Collection $stops) => $stops->filter(fn (TripStop $stop) => $stop->role->value === 'delivery');
        if ($delivery($own)->isNotEmpty()) {
            return $delivery($own)->values();
        }
        if ($own->isEmpty() && $trip->jobs->pluck('distribution_request_id')->unique()->count() === 1) {
            return $delivery($trip->stops->whereNull('request_location_id'))->values();
        }

        return $own->values();
    }

    /**
     * @param  Collection<int, TripJob>  $jobs  of one request on one trip
     * @param  Collection<int, array<string, mixed>>  $payloads  one per stop
     */
    private function record(Collection $jobs, Collection $payloads, Carbon $at): void
    {
        $status = match ($payloads->pluck('result')->unique()->values()->all()) {
            ['delivered'] => TripJobStatus::Delivered,
            ['picked_up'] => TripJobStatus::PickedUp,
            ['failed'] => TripJobStatus::Failed,
            default => TripJobStatus::Partial,
        };
        $note = $payloads->pluck('exception_reason')->filter()->unique()->implode('; ');
        $reported = [];
        foreach ($payloads->pluck('items')->filter()->flatten(1) as $line) {
            $id = strtolower((string) $line['request_item_id']);
            $reported[$id] = ($reported[$id] ?? 0.0) + (float) $line['actual_qty'];
        }

        foreach ($jobs as $job) {
            $job->update(['status' => $status, 'completed_at' => $at, 'result_note' => $note === '' ? null : mb_substr($note, 0, 255)]);
        }
        $done = in_array($status, [TripJobStatus::Delivered, TripJobStatus::PickedUp], true);
        // A partial result without quantities says nothing about them: the office fills them in.
        if ($reported === [] && $status === TripJobStatus::Partial) {
            return;
        }
        foreach ($jobs->pluck('shipment')->filter()->unique('id') as $shipment) {
            $actual = [];
            foreach ($shipment->planned_qty ?? [] as $line) {
                $id = strtolower((string) $line['request_item_id']);
                $qty = $done || $reported !== [] ? (float) $line['qty'] : 0.0;
                if (array_key_exists($id, $reported)) {
                    $qty = min($qty, max(0.0, $reported[$id]));
                    $reported[$id] = max(0.0, $reported[$id] - $qty);
                } elseif (! $done) {
                    $qty = 0.0;
                }
                $actual[] = ['request_item_id' => $line['request_item_id'], 'qty' => $qty < self::EPSILON ? 0.0 : round($qty, 3)];
            }
            $shipment->update(['actual_qty' => $actual]);
        }
    }

    /** @return Collection<int, TripJob> */
    private function liveJobs(Trip $trip): Collection
    {
        return $trip->jobs->reject(fn (TripJob $job) => $job->status === TripJobStatus::Cancelled);
    }

    /** @return list<string> */
    private function requestIds(Trip $trip): array
    {
        return $this->liveJobs($trip->load('jobs'))->pluck('distribution_request_id')->unique()->values()->all();
    }
}
