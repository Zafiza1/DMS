<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Sales orders of the ERP with the stage of their delivery. Trips count once their plan is approved; the last steps are
 * what the driver recorded (departure, arrival, result). Only what an ERP order page needs: no crew, vehicle or cost.
 */
class DeliveryStatusQuery
{
    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function page(?string $soNumber, ?Carbon $updatedSince, int $page, int $perPage): LengthAwarePaginator
    {
        $orders = DistributionRequest::query()->with('items')
            ->where('source', 'erp')->where('erp_system', (string) config('erp.system'))->where('erp_doc_type', 'SO')
            ->when($soNumber !== null, fn ($q) => $q->where('erp_doc_no_display', $soNumber))
            ->when($updatedSince !== null, fn ($q) => $q->where(fn ($q) => $q
                ->where('distribution_requests.updated_at', '>=', $updatedSince)
                ->orWhereExists(fn (Builder $sub) => $this->movedSince($sub, $updatedSince))))
            ->orderBy('created_at')->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);
        $shapes = $this->shapes($orders->getCollection());

        return $orders->through(fn (DistributionRequest $order) => $shapes[$order->id]);
    }

    /**
     * The same answer for the orders that changed (null: all of them) and for the given ones, by request id.
     *
     * @param  list<string>  $also
     * @return array<string, array<string, mixed>>
     */
    public function changed(?Carbon $since, array $also): array
    {
        $shapes = [];
        DistributionRequest::query()->with('items')
            ->where('source', 'erp')->where('erp_system', (string) config('erp.system'))->where('erp_doc_type', 'SO')
            ->when($since !== null, fn ($q) => $q->where(fn ($q) => $q->where('distribution_requests.updated_at', '>=', $since)
                ->orWhereExists(fn (Builder $sub) => $this->movedSince($sub, $since))->orWhereIn('id', $also)))
            ->chunkById(200, function (Collection $orders) use (&$shapes): void {
                $shapes += $this->shapes($orders);
            });

        return $shapes;
    }

    /**
     * @param  Collection<int, DistributionRequest>  $orders
     * @return array<string, array<string, mixed>>
     */
    private function shapes(Collection $orders): array
    {
        // Goods that go out again in a follow-up request still belong to the order.
        $originOf = DistributionRequest::query()->whereIn('follow_up_of_id', $orders->pluck('id'))->pluck('follow_up_of_id', 'id');
        $jobs = TripJob::query()->with(['trip.stops.location', 'trip.jobs', 'shipment'])
            ->whereIn('distribution_request_id', $orders->pluck('id')->merge($originOf->keys()))->where('status', '!=', TripJobStatus::Cancelled->value)
            ->whereHas('shipment', fn ($q) => $q->where('status', '!=', ShipmentStatus::Cancelled->value))
            ->whereHas('trip', fn ($q) => $q->whereNotIn('status', [TripStatus::Draft->value, TripStatus::Cancelled->value])
                ->whereHas('plan', fn ($q) => $q->where('status', PlanStatus::Active->value)))
            ->get()->sortBy(fn (TripJob $job) => [$job->trip->trip_date, $job->trip->code])
            ->groupBy(fn (TripJob $job) => $originOf[$job->distribution_request_id] ?? $job->distribution_request_id);
        $results = FieldEvent::query()->where('type', 'stop.complete')->where('status', FieldEvent::STATUS_ACCEPTED)
            ->whereIn('trip_id', $jobs->flatten(1)->pluck('trip_id')->unique())->get(['trip_id', 'stop_id', 'payload', 'client_at', 'received_at'])->keyBy('stop_id');

        return $orders->mapWithKeys(fn (DistributionRequest $order) => [$order->id => $this->shape($order, $jobs->get($order->id, collect()), $results)])->all();
    }

    private function movedSince(Builder $sub, Carbon $since): Builder
    {
        return $sub->selectRaw('1')->from('trip_jobs')->join('trips', 'trips.id', '=', 'trip_jobs.trip_id')
            ->where(fn (Builder $q) => $q->whereColumn('trip_jobs.distribution_request_id', 'distribution_requests.id')
                ->orWhereIn('trip_jobs.distribution_request_id', fn (Builder $f) => $f->select('follow_up.id')->from('distribution_requests as follow_up')
                    ->whereColumn('follow_up.follow_up_of_id', 'distribution_requests.id')))
            ->where(fn (Builder $q) => $q->where('trips.updated_at', '>=', $since)
                ->orWhereExists(fn (Builder $s) => $s->selectRaw('1')->from('trip_stops')->whereColumn('trip_stops.trip_id', 'trips.id')->where('trip_stops.updated_at', '>=', $since))
                ->orWhereExists(fn (Builder $s) => $s->selectRaw('1')->from('field_events')->whereColumn('field_events.trip_id', 'trips.id')
                    ->where('field_events.type', 'stop.complete')->where('field_events.received_at', '>=', $since)));
    }

    /**
     * @param  Collection<int, TripJob>  $jobs
     * @param  Collection<string, FieldEvent>  $results  by stop id
     * @return array<string, mixed>
     */
    private function shape(DistributionRequest $order, Collection $jobs, Collection $results): array
    {
        $changes = collect([$order->updated_at]);
        $stages = [];
        $deliveries = [];
        foreach ($jobs->unique('trip_id') as $job) {
            $trip = $job->trip;
            $stops = $this->customerStops($trip, $job->distribution_request_id);
            $done = $stops->map(fn (TripStop $stop) => $results->get($stop->id))->filter()->values();
            $changes->push($trip->updated_at, ...$stops->pluck('updated_at'), ...$done->pluck('received_at'));
            $stages[] = $stage = $this->tripStage($trip, $stops, $done);
            $deliveries[] = [
                'tripNumber' => $trip->code,
                'date' => $trip->trip_date?->toDateString(),
                'status' => $stage->value,
                'statusLabel' => $stage->label(),
                'departedAt' => $this->time($trip->actual_depart_at),
                'arrivedAt' => $this->time($stops->pluck('arrived_at')->filter()->min()),
                'completedAt' => $stops->isNotEmpty() && $done->count() === $stops->count() ? $this->time($done->max('client_at')) : null,
            ];
        }
        $stage = $this->orderStage($order, $stages, $jobs);

        return [
            'soNumber' => $order->erp_doc_no_display,
            'requestNumber' => $order->code,
            'status' => $stage->value,
            'statusLabel' => $stage->label(),
            'neededBy' => $this->time($order->needed_by),
            'updatedAt' => $this->time($changes->filter()->max()),
            'deliveries' => $deliveries,
        ];
    }

    /** @return Collection<int, TripStop> where this order is handed over; stops without a link count when the trip carries nothing else */
    private function customerStops(Trip $trip, string $requestId): Collection
    {
        $stops = $trip->stops->filter(fn (TripStop $stop) => $stop->role->value === 'delivery');
        $own = $stops->filter(fn (TripStop $stop) => $stop->location?->distribution_request_id === $requestId);
        if ($own->isEmpty() && $trip->jobs->pluck('distribution_request_id')->unique()->count() === 1) {
            $own = $stops->whereNull('request_location_id');
        }

        return $own->values();
    }

    /**
     * @param  Collection<int, TripStop>  $stops
     * @param  Collection<int, FieldEvent>  $done
     */
    private function tripStage(Trip $trip, Collection $stops, Collection $done): DeliveryStage
    {
        if ($done->isNotEmpty() && $done->count() === $stops->count()) {
            $results = $done->map(fn (FieldEvent $e) => $e->payload['result'] ?? null)->unique()->values()->all();

            return match ($results) {
                ['delivered'] => DeliveryStage::Delivered,
                ['failed'] => DeliveryStage::Failed,
                default => DeliveryStage::PartiallyDelivered,
            };
        }

        return match (true) {
            $trip->actual_return_at !== null => DeliveryStage::Unconfirmed,
            $stops->contains(fn (TripStop $s) => $s->arrived_at !== null) => DeliveryStage::Arrived,
            $trip->actual_depart_at !== null => DeliveryStage::InTransit,
            default => DeliveryStage::Scheduled,
        };
    }

    /**
     * @param  list<DeliveryStage>  $stages
     * @param  Collection<int, TripJob>  $jobs
     */
    private function orderStage(DistributionRequest $order, array $stages, Collection $jobs): DeliveryStage
    {
        if (in_array($order->status, [RequestStatus::Rejected, RequestStatus::Cancelled], true)) {
            return $order->status === RequestStatus::Rejected ? DeliveryStage::Rejected : DeliveryStage::Cancelled;
        }
        if ($stages !== []) {
            // The goods that were left went out again and arrived.
            if ($jobs->last()->distribution_request_id !== $order->id && end($stages) === DeliveryStage::Delivered) {
                return DeliveryStage::Delivered;
            }
            $shipments = $jobs->pluck('shipment')->unique('id');

            return DeliveryStage::ofTrips($stages, $order->items->every(fn ($item) => $shipments->sum(fn ($s) => $s->plannedQtyFor($item->id)) >= (float) $item->qty - 0.0005));
        }

        return match ($order->status) {
            RequestStatus::Validated => DeliveryStage::Approved,
            RequestStatus::Planned => DeliveryStage::Scheduled,
            RequestStatus::InProgress => DeliveryStage::InTransit,
            RequestStatus::Reconciliation, RequestStatus::Closed => DeliveryStage::Delivered,
            default => DeliveryStage::Received,
        };
    }

    private function time(?CarbonInterface $at): ?string
    {
        return $at?->toIso8601String();
    }
}
