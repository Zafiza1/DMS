<?php

namespace App\Domain\Planning\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Constraints\ViolationCode;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Domain\Shared\Services\CodeSequence;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cylinder unit moves in a draft plan (T-068; FR-016a/c, SYSTEM-FLOW 7.3).
 *
 * An allocation is the quantity of one request item carried by one trip: the sum of that item over the
 * non-cancelled shipments linked to the trip. A move shrinks the source allocation (or consumes the unassigned
 * remainder) and grows the target one; emptied shipments are removed, and the target trip reuses a shipment of the
 * same request when it has one, so a trip does not collect one shipment per drop. No per-unit rows are stored.
 *
 * Per move the server checks: whole number greater than 0 (CYLINDER_MOVE_INVALID), not more than what is left
 * (CYLINDER_MOVE_TOO_MANY), and then re-runs the constraint engine UNCHANGED: a capacity or cargo-compatibility
 * error on the target trip refuses the move (422 BUSINESS_RULE_VIOLATION carrying the engine's finding) and the
 * whole request rolls back. The idempotent form `target_qty` sets the trip's allocation, so a repeated drop is a no-op.
 */
class CylinderAllocator
{
    private const CYLINDER_CLASSES = ['pressurized_gas', 'liquid_gas'];

    private const INACTIVE_TRIP = [TripStatus::Cancelled, TripStatus::Closed];

    /** Finding codes that refuse a move when they appear on the target trip (capacity of any dimension, cargo mixing). */
    private const BLOCKING_PREFIX = 'CAPACITY';

    /** @var array<string, RequestItem> items of the current call, loaded once with their requests */
    private array $items = [];

    /** @var array<string, Trip> trips of the current call by code */
    private array $trips = [];

    public function __construct(
        private readonly PlanConstraintChecker $checker,
        private readonly CodeSequence $codes,
    ) {}

    /** Unit-card items: UoM "tabung" or a pressurised/liquid gas cargo class (OQ-5). */
    public static function isCylinder(RequestItem $item): bool
    {
        return mb_strtolower(trim((string) $item->uom)) === 'tabung'
            || in_array($item->cargo_class, self::CYLINDER_CLASSES, true);
    }

    /**
     * @param  array<string, mixed>  $document  validated AllocationRequest data
     */
    public function apply(DistributionPlan $plan, array $document): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $document) {
            $locked = DistributionPlan::query()->lockForUpdate()->findOrFail($plan->id);

            if ($locked->status !== PlanStatus::Draft) {
                throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $locked->status->value]);
            }
            if (! $locked->updated_at->equalTo(Carbon::parse($document['expected_updated_at']))) {
                throw ApiProblem::of('CONFLICT');
            }

            $this->preload($locked, $document);
            $before = $this->allocations($locked);
            $changed = true;

            if (isset($document['moves'])) {
                foreach (array_values($document['moves']) as $i => $move) {
                    $this->move($locked, $i, $move['request_item_id'], $move['from_trip_key'] ?? null, $move['to_trip_key'], $move['qty'] ?? null);
                }
            } else {
                $changed = $this->target($locked, $document['request_item_id'], $document['trip_key'], $document['target_qty'] ?? null);
            }

            if (! $changed) {
                return $locked; // a repeated drop: nothing moved, so no new version and no audit row
            }

            // The concurrency token must change on every save, even within the same second (as PlanBuilder::update).
            $next = now()->startOfSecond();
            if ($next->lessThanOrEqualTo($locked->updated_at)) {
                $next = $locked->updated_at->copy()->addSecond();
            }
            $locked->updated_at = $next;
            $locked->save();

            AuditLogger::record('plan.allocated', $locked, ['allocations' => $before], ['allocations' => $this->allocations($locked)]);

            return $locked;
        });
    }

    /** Locks the requests of the items (id order, so two callers cannot deadlock) and loads items and trips once. */
    private function preload(DistributionPlan $plan, array $document): void
    {
        $ids = isset($document['moves']) ? array_column($document['moves'], 'request_item_id') : [$document['request_item_id']];
        $items = RequestItem::query()->whereIn('id', array_unique($ids))->get()->keyBy('id');

        // Read the request status only after the lock, so a concurrent plan cannot slip the same request in.
        $requests = DistributionRequest::query()->whereIn('id', $items->pluck('distribution_request_id')->unique()->sort()->values())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $this->items = $items->each(fn (RequestItem $i) => $i->setRelation('request', $requests->get($i->distribution_request_id)))->all();

        $this->trips = Trip::query()->where('plan_id', $plan->id)->get()->keyBy('code')->all();
    }

    private function move(DistributionPlan $plan, int $index, string $itemId, ?string $fromKey, string $toKey, mixed $rawQty): void
    {
        $field = "moves.{$index}";
        $qty = $this->wholeNumber($rawQty, "{$field}.qty");
        $item = $this->cylinderItem($plan, $itemId, "{$field}.request_item_id");
        $to = $this->trip($plan, $toKey, "{$field}.to_trip_key");
        $from = $fromKey === null ? null : $this->trip($plan, $fromKey, "{$field}.from_trip_key");

        if ($from?->id === $to->id) {
            throw ValidationException::withMessages(["{$field}.to_trip_key" => [Language::pick('Perjalanan asal dan tujuan sama.', 'Source and target trip are the same.')]]);
        }

        $available = $from === null ? $this->unassigned($plan, $item) : $this->allocation($from, $item);
        if ($qty > $available) {
            throw ApiProblem::of('CYLINDER_MOVE_TOO_MANY', ['n' => $this->plain($available)], [[
                'field' => "{$field}.qty", 'issue' => 'CYLINDER_MOVE_TOO_MANY', 'remaining' => $available,
            ]]);
        }

        $this->shrink($plan, $item, $from, $qty);
        $this->grow($plan, $item, $to, $qty);
        $this->assertTargetAllowed($plan, $to, Language::pick('Pemindahan '.((int) $index + 1), 'Move '.((int) $index + 1)));
    }

    /** Idempotent form: the trip ends with exactly `target_qty` of the item, taken from or returned to the unassigned rest. */
    private function target(DistributionPlan $plan, string $itemId, string $tripKey, mixed $rawTarget): bool
    {
        $target = $this->wholeNumber($rawTarget, 'target_qty');
        $item = $this->cylinderItem($plan, $itemId, 'request_item_id');
        $trip = $this->trip($plan, $tripKey, 'trip_key');

        $delta = $target - $this->allocation($trip, $item);
        if ($delta > 0) {
            $left = $this->unassigned($plan, $item);
            if ($delta > $left) {
                throw ApiProblem::of('CYLINDER_MOVE_TOO_MANY', ['n' => $this->plain($left)], [[
                    'field' => 'target_qty', 'issue' => 'CYLINDER_MOVE_TOO_MANY', 'remaining' => $left,
                ]]);
            }
            $this->shrink($plan, $item, null, $delta);
            $this->grow($plan, $item, $trip, $delta);
            $this->assertTargetAllowed($plan, $trip, Language::pick('Pembagian', 'Allocation'));
        } elseif ($delta < 0) {
            $this->shrink($plan, $item, $trip, -$delta);
        }

        return abs($delta) > 0.0005;
    }

    /** Whole numbers greater than 0 only; JSON `3.0` counts, `2.5`, `0`, `-1`, `"abc"`, booleans and null do not. */
    private function wholeNumber(mixed $value, string $field): int
    {
        $number = match (true) {
            is_int($value) => $value,
            is_float($value) && is_finite($value) && floor($value) === $value => (int) $value,
            is_string($value) && preg_match('/^[0-9]{1,9}$/', $value) === 1 => (int) $value,
            default => 0,
        };

        if ($number < 1 || $number > 999_999_999) {
            throw ApiProblem::of('CYLINDER_MOVE_INVALID', [], [['field' => $field, 'issue' => 'CYLINDER_MOVE_INVALID']]);
        }

        return $number;
    }

    private function plain(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
    }

    private function cylinderItem(DistributionPlan $plan, string $itemId, string $field): RequestItem
    {
        $item = $this->items[$itemId] ?? null;
        if ($item === null) {
            throw ValidationException::withMessages([$field => [Language::pick('Barang permintaan tidak dikenal.', 'Unknown request item.')]]);
        }
        if (! self::isCylinder($item)) {
            throw ValidationException::withMessages([$field => [Language::pick('Hanya barang tabung (satuan tabung, gas bertekanan atau gas cair) yang dipindah per jumlah; ubah barang lain lewat isi rencana.', 'Only cylinder items (unit tabung, pressurized or liquid gas) move by count; edit the plan for other items.')]]);
        }
        if ($item->qty === null || (float) $item->qty <= 0) {
            throw ValidationException::withMessages([$field => [Language::pick('Barang ini tidak punya jumlah untuk dibagi.', 'This item has no quantity to allocate.')]]);
        }

        $request = $item->request;
        $inPlan = Shipment::query()->where('plan_id', $plan->id)->where('distribution_request_id', $request->id)->exists();
        if (! $inPlan) {
            if ($request->status !== RequestStatus::Validated) {
                throw ValidationException::withMessages([$field => [Language::pick("Permintaan {$request->code} berstatus ".Language::term($request->status->value).'; hanya permintaan yang sudah divalidasi yang dapat direncanakan.', "Request {$request->code} is ".Language::term($request->status->value).'; only validated requests can be planned.')]]);
            }
            $other = Shipment::query()->with('plan:id,code')->where('distribution_request_id', $request->id)
                ->where('status', '!=', ShipmentStatus::Cancelled->value)
                ->whereHas('plan', fn ($q) => $q->whereIn('status', PlanBuilder::LIVE_STATUSES))->first();
            if ($other !== null) {
                throw ValidationException::withMessages([$field => [Language::pick("Permintaan {$request->code} sudah ada di rencana {$other->plan->code}.", "Request {$request->code} is already in plan {$other->plan->code}.")]]);
            }
        }

        return $item;
    }

    private function trip(DistributionPlan $plan, string $key, string $field): Trip
    {
        $trip = $this->trips[$key] ?? null;
        if ($trip === null || in_array($trip->status, self::INACTIVE_TRIP, true)) {
            throw ValidationException::withMessages([$field => [Language::pick('Perjalanan yang dipilih tidak terbuka di rencana ini.', 'The chosen trip is not an open trip of this plan.')]]);
        }

        return $trip;
    }

    /** Non-cancelled shipments of the item's request on a trip, newest first (so a shrink removes the latest drop first). */
    private function shipmentsOnTrip(Trip $trip, RequestItem $item): Collection
    {
        return Shipment::query()
            ->whereIn('id', TripJob::query()->where('trip_id', $trip->id)->select('shipment_id'))
            ->where('distribution_request_id', $item->distribution_request_id)
            ->where('status', '!=', ShipmentStatus::Cancelled->value)
            ->orderByDesc('seq')->get();
    }

    private function allocation(Trip $trip, RequestItem $item): float
    {
        return $this->shipmentsOnTrip($trip, $item)->sum(fn (Shipment $s) => $s->plannedQtyFor($item->id));
    }

    /** Shipments of the plan holding this request that are not on any open trip (their quantity is still unassigned). */
    private function looseShipments(DistributionPlan $plan, RequestItem $item): Collection
    {
        $onOpenTrip = TripJob::query()
            ->whereIn('trip_id', Trip::query()->where('plan_id', $plan->id)->whereNotIn('status', array_map(fn ($s) => $s->value, self::INACTIVE_TRIP))->select('id'))
            ->select('shipment_id');

        return Shipment::query()->where('plan_id', $plan->id)
            ->where('distribution_request_id', $item->distribution_request_id)
            ->where('status', '!=', ShipmentStatus::Cancelled->value)
            ->whereNotIn('id', $onOpenTrip)
            ->orderByDesc('seq')->get();
    }

    /** Requested quantity not yet carried by a trip of this plan. */
    private function unassigned(DistributionPlan $plan, RequestItem $item): float
    {
        $carried = Trip::query()->where('plan_id', $plan->id)->whereNotIn('status', array_map(fn ($s) => $s->value, self::INACTIVE_TRIP))->get()
            ->sum(fn (Trip $t) => $this->allocation($t, $item));

        return max(0.0, (float) $item->qty - $carried);
    }

    /** Take `$qty` off a trip's shipments, or (no source) off the loose shipments that already counted it as planned. */
    private function shrink(DistributionPlan $plan, RequestItem $item, ?Trip $from, int $qty): void
    {
        $shipments = $from === null ? $this->looseShipments($plan, $item) : $this->shipmentsOnTrip($from, $item);
        $left = (float) $qty;

        foreach ($shipments as $shipment) {
            if ($left <= 0) {
                break;
            }
            $have = $shipment->plannedQtyFor($item->id);
            if ($have <= 0) {
                continue;
            }
            $take = min($have, $left);
            $left -= $take;

            $lines = [];
            foreach ($shipment->planned_qty as $line) {
                if (($line['request_item_id'] ?? null) === $item->id) {
                    $line['qty'] = round($have - $take, 3);
                }
                if ((float) $line['qty'] > 0.0005) {
                    $lines[] = ['request_item_id' => $line['request_item_id'], 'qty' => (float) $line['qty']];
                }
            }

            if ($lines === []) {
                TripJob::query()->where('shipment_id', $shipment->id)->delete();
                $shipment->delete();
            } else {
                $shipment->update(['planned_qty' => $lines]);
            }
        }
    }

    private function grow(DistributionPlan $plan, RequestItem $item, Trip $to, int $qty): void
    {
        $shipment = $this->shipmentsOnTrip($to, $item)->sortBy('seq')->first();

        if ($shipment !== null) {
            $lines = $shipment->planned_qty;
            $found = false;
            foreach ($lines as &$line) {
                if (($line['request_item_id'] ?? null) === $item->id) {
                    $line['qty'] = (float) $line['qty'] + $qty;
                    $found = true;
                }
            }
            unset($line);
            if (! $found) {
                $lines[] = ['request_item_id' => $item->id, 'qty' => (float) $qty];
            }
            $shipment->update(['planned_qty' => $lines]);

            return;
        }

        $seq = (int) Shipment::query()->where('plan_id', $plan->id)->where('distribution_request_id', $item->distribution_request_id)->max('seq') + 1;
        $shipment = Shipment::create([
            'code' => $this->codes->next('SHP'),
            'plan_id' => $plan->id,
            'distribution_request_id' => $item->distribution_request_id,
            'seq' => $seq,
            'planned_qty' => [['request_item_id' => $item->id, 'qty' => (float) $qty]],
            'status' => 'pending',
        ]);
        TripJob::create([
            'trip_id' => $to->id,
            'shipment_id' => $shipment->id,
            'distribution_request_id' => $item->distribution_request_id,
            'seq' => (int) TripJob::query()->where('trip_id', $to->id)->max('seq') + 1,
        ]);
    }

    /** Weight and compatibility are rechecked on the target trip by the existing engine; any such error refuses the move. */
    private function assertTargetAllowed(DistributionPlan $plan, Trip $to, string $label): void
    {
        $violations = $this->checker->check(DistributionPlan::query()->findOrFail($plan->id));

        $blocking = $violations->filter(fn (ConstraintViolation $v) => $v->isError()
            && $v->entityType === 'trip' && $v->entityId === $to->id
            && (str_starts_with($v->code, self::BLOCKING_PREFIX) || $v->code === ViolationCode::CARGO_INCOMPATIBLE))->values();

        if ($blocking->isNotEmpty()) {
            ConstraintRefusal::throw(Language::pick("{$label} ditolak: perjalanan {$to->code} akan melanggar aturan kapasitas atau muatan.", "{$label} refused: trip {$to->code} would break a capacity or cargo rule."), $blocking);
        }
    }

    /**
     * Allocation per trip code for the audit trail: [{request_item_id, qty}] over the trip's open shipments.
     *
     * @return array<string, list<array{request_item_id: string, qty: float}>>
     */
    private function allocations(DistributionPlan $plan): array
    {
        $out = [];
        foreach (Trip::query()->where('plan_id', $plan->id)->orderBy('code')->get() as $trip) {
            $sums = [];
            foreach (Shipment::query()->whereIn('id', TripJob::query()->where('trip_id', $trip->id)->select('shipment_id'))
                ->where('status', '!=', ShipmentStatus::Cancelled->value)->get() as $shipment) {
                foreach ($shipment->planned_qty ?? [] as $line) {
                    $sums[$line['request_item_id']] = ($sums[$line['request_item_id']] ?? 0.0) + (float) $line['qty'];
                }
            }
            ksort($sums);
            $out[$trip->code] = array_map(fn ($id, $q) => ['request_item_id' => $id, 'qty' => $q], array_keys($sums), array_values($sums));
        }

        return $out;
    }
}
