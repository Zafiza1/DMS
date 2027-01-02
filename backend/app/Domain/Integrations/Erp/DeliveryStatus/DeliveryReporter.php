<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Stockwise\StockwiseAdapter;
use App\Domain\Integrations\Models\ErpDeliveryUpdate;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\TripCargo;
use App\Domain\Readiness\Services\TripLoadingService;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Tells the ERP each step of the deliveries of its sales orders: first notes the steps that are new, then sends them,
 * oldest first. A step is noted once, so it is sent once; a repeat after a lost answer carries the same key.
 */
class DeliveryReporter
{
    private const STATE = 'erp:delivery-updates:last';

    private const MAX_PER_RUN = 100;

    private const MAX_ATTEMPTS = 8;

    /** Nothing more is expected of the delivery after these. */
    private const FINAL = ['DELIVERED', 'FAILED', 'CANCELLED'];

    public function __construct(private readonly DeliveryStatusQuery $orders, private readonly ErpAdapterResolver $adapters, private readonly TripLoadingService $loading, private readonly TripCargo $cargo) {}

    /** @return int how many steps the ERP took */
    public function run(): int
    {
        $state = (array) Cache::get(self::STATE, []);
        $startedAt = now();
        $this->note(isset($state['readUntil']) ? Carbon::parse($state['readUntil'])->subMinutes(10) : null);
        $state['readUntil'] = $startedAt->toIso8601String();

        $sent = 0;
        $state['error'] = null;
        try {
            $sent = $this->send();
        } catch (ErpAdapterException $e) {
            $state['error'] = trim($e->reason.' '.$e->detail); // the steps stay pending for the next run
        }
        Cache::forever(self::STATE, $state);

        return $sent;
    }

    /** @return array<string, mixed> for the status screen */
    public function report(): array
    {
        $refused = ErpDeliveryUpdate::query()->where('state', ErpDeliveryUpdate::REFUSED)->where('updated_at', '>=', now()->subDays(7));

        return [
            'enabled' => config('erp.delivery_updates') === true && config('erp.driver') === 'http',
            'pending' => ErpDeliveryUpdate::query()->where('state', ErpDeliveryUpdate::PENDING)->count(),
            'refused' => $refused->count(),
            'refusedOrders' => $refused->orderByDesc('updated_at')->limit(20)->pluck('so_number')->unique()->take(5)->values()->all(),
            'lastSentAt' => ($last = ErpDeliveryUpdate::query()->max('sent_at')) === null ? null : Carbon::parse($last)->toIso8601String(),
            'error' => ((array) Cache::get(self::STATE, []))['error'] ?? null,
        ];
    }

    private function note(?Carbon $since): void
    {
        $open = ErpDeliveryUpdate::query()->orderBy('created_at')->orderBy('step')->get(['distribution_request_id', 'delivery_number', 'status'])
            ->groupBy(fn (ErpDeliveryUpdate $u) => $u->distribution_request_id.' '.$u->delivery_number)
            ->map(fn (Collection $steps) => $steps->last())->reject(fn (ErpDeliveryUpdate $u) => in_array($u->status, self::FINAL, true));

        foreach ($this->orders->changed($since, $open->pluck('distribution_request_id')->unique()->values()->all()) as $requestId => $order) {
            $known = ErpDeliveryUpdate::query()->where('distribution_request_id', $requestId)->orderBy('created_at')->orderBy('step')->get()->groupBy('delivery_number')->toBase();
            foreach ($order['deliveries'] as $delivery) {
                foreach ($this->newSteps($delivery, $known->get($delivery['tripNumber'], collect())) as $step) {
                    $this->add($requestId, $order['soNumber'], $delivery['tripNumber'], $step);
                }
            }
            $gone = $known->except(array_column($order['deliveries'], 'tripNumber'))
                ->filter(fn (Collection $steps, string $number) => ! in_array($steps->last()->status, self::FINAL, true) && $this->isCancelled($requestId, $number));
            foreach ($gone->keys() as $number) {
                $this->add($requestId, $order['soNumber'], $number, ['step' => 9, 'status' => 'CANCELLED', 'label' => DeliveryStage::Cancelled->label(), 'at' => null]);
            }
        }
    }

    /**
     * Where the delivery is now when the ERP was last told something else, and before it the steps that were passed
     * since (departure and arrival can fall between two runs).
     *
     * @param  array<string, mixed>  $delivery
     * @param  Collection<int, ErpDeliveryUpdate>  $known  oldest first
     * @return list<array{step: int, status: string, label: string, at: ?string}>
     */
    private function newSteps(array $delivery, Collection $known): array
    {
        $step = fn (int $step, string $status, DeliveryStage $stage, ?string $at): array => ['step' => $step, 'status' => $status, 'label' => $stage->label(), 'at' => $at];
        $last = $known->last();
        $pickedUpAt = ($last->step ?? 0) < 2 ? $this->pickedUpAt($delivery['tripNumber']) : null;
        $pickedUp = $pickedUpAt === null ? null : ['step' => 2, 'status' => 'PICKED_UP', 'label' => 'Barang diambil', 'at' => $pickedUpAt];
        $onTheWay = $delivery['departedAt'] === null ? null : $step(3, 'ON_THE_WAY', DeliveryStage::InTransit, $delivery['departedAt']);
        $arrived = $delivery['arrivedAt'] === null ? null : $step(4, 'ARRIVED', DeliveryStage::Arrived, $delivery['arrivedAt']);
        $stage = DeliveryStage::from($delivery['status']);
        $now = match ($stage) {
            // Once told as picked up it stays so until the departure, also when a loading figure is corrected.
            DeliveryStage::Scheduled => $pickedUp ?? (($last->step ?? 0) === 2 ? null : $step(1, 'ASSIGNED', $stage, null)),
            DeliveryStage::InTransit => $onTheWay,
            DeliveryStage::Arrived => $arrived,
            // The ERP has no such status: where the goods were last seen, in our words.
            DeliveryStage::Unconfirmed => $step(4, $arrived === null ? 'ON_THE_WAY' : 'ARRIVED', $stage, null),
            DeliveryStage::Delivered, DeliveryStage::PartiallyDelivered => $step(5, 'DELIVERED', $stage, $delivery['completedAt']),
            DeliveryStage::Failed => $step(5, 'FAILED', $stage, $delivery['completedAt']),
            default => null,
        };
        if ($now === null || ($last !== null && [$last->status, $last->status_label] === [$now['status'], $now['label']])) {
            return [];
        }
        $passed = array_filter([$pickedUp, $onTheWay, $arrived], fn (?array $s) => $s !== null && $s !== $now && $s['step'] <= $now['step'] && $s['step'] > ($last->step ?? 0));

        return [...array_values($passed), $now];
    }

    /** When the last goods were recorded as loaded, or the required loading check passed after that. Null: not finished, or nothing was recorded. */
    private function pickedUpAt(string $tripCode): ?string
    {
        $trip = Trip::query()->where('code', $tripCode)->where('status', '!=', TripStatus::Cancelled->value)->first();
        if ($trip === null) {
            return null;
        }
        $lines = $this->loading->lines($trip);
        if ($lines->contains(fn (array $row) => $row['status'] !== 'loaded')) {
            return null;
        }
        $check = TripLoadingCheck::query()->where('trip_id', $trip->id)->where('result', 'ok')->first();
        if ($check === null && $this->cargo->requiresLoadingCheck($trip)) {
            return null;
        }

        return $lines->map(fn (array $row) => $row['line']?->loaded_at)->push($check?->checked_at)->filter()->max()?->toIso8601String();
    }

    /** @param  array{step: int, status: string, label: string, at: ?string}  $step */
    private function add(string $requestId, string $soNumber, string $deliveryNumber, array $step): void
    {
        ErpDeliveryUpdate::forceCreate([
            'distribution_request_id' => $requestId, 'so_number' => $soNumber, 'delivery_number' => $deliveryNumber, 'step' => $step['step'],
            'status' => $step['status'], 'status_label' => $step['label'], 'happened_at' => $step['at'] === null ? now() : Carbon::parse($step['at'])->utc(),
        ]);
    }

    /** The trip was cancelled, or this order was taken off it. A plan that is only being changed is not a cancellation. */
    private function isCancelled(string $requestId, string $tripCode): bool
    {
        $family = DistributionRequest::query()->whereKey($requestId)->orWhere('follow_up_of_id', $requestId)->pluck('id');

        return ! TripJob::query()->whereIn('distribution_request_id', $family)->where('status', '!=', TripJobStatus::Cancelled->value)
            ->whereHas('trip', fn ($q) => $q->where('code', $tripCode)->where('status', '!=', TripStatus::Cancelled->value))
            ->whereHas('shipment', fn ($q) => $q->where('status', '!=', ShipmentStatus::Cancelled->value))->exists();
    }

    /** @throws ErpAdapterException */
    private function send(): int
    {
        $due = ErpDeliveryUpdate::query()->where('state', ErpDeliveryUpdate::PENDING)->orderBy('created_at')->orderBy('step')->limit(self::MAX_PER_RUN)->get();
        if ($due->isEmpty()) {
            return 0;
        }
        $adapter = $this->adapters->make((string) config('erp.system'));
        if (! $adapter instanceof StockwiseAdapter) {
            return 0;
        }
        $trips = Trip::query()->with(['driver:id,name', 'vehicle:id,plate_no'])->whereIn('code', $due->pluck('delivery_number')->unique())->get()->keyBy('code');

        $sent = 0;
        $waiting = [];
        foreach ($due as $update) {
            $delivery = $update->distribution_request_id.' '.$update->delivery_number;
            if (isset($waiting[$delivery]) || $update->next_attempt_at?->isFuture()) {
                $waiting[$delivery] = true; // a later step must not overtake this one

                continue;
            }
            $body = array_filter([
                'order_number' => $update->so_number, 'delivery_number' => $update->delivery_number,
                'status' => $update->status, 'status_label' => $update->status_label, 'happened_at' => $update->happened_at->toIso8601String(),
                'driver' => $trips->get($update->delivery_number)?->driver?->name, 'vehicle' => $trips->get($update->delivery_number)?->vehicle?->plate_no,
            ], fn (?string $value) => $value !== null && $value !== '');
            // The body is part of the key: another driver by the time of a repeat is another request to the ERP.
            $status = $adapter->reportDelivery($body, "dms-{$update->id}-".substr(hash('sha256', json_encode($body, JSON_THROW_ON_ERROR)), 0, 16));

            $isTaken = $status < 300;
            $attempts = $update->attempts + 1;
            $update->forceFill(['attempts' => $attempts, 'http_status' => $status] + match (true) {
                $isTaken => ['state' => ErpDeliveryUpdate::SENT, 'sent_at' => now(), 'next_attempt_at' => null],
                $attempts >= self::MAX_ATTEMPTS => ['state' => ErpDeliveryUpdate::REFUSED, 'next_attempt_at' => null],
                default => ['next_attempt_at' => now()->addMinutes(5 * $attempts)],
            })->save();
            if ($isTaken) {
                $sent++;
            } elseif ($update->state === ErpDeliveryUpdate::PENDING) {
                $waiting[$delivery] = true;
            }
        }

        return $sent;
    }
}
