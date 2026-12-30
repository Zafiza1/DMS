<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Models\Department;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingLine;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Domain\Requests\Models\RequestType;
use App\Domain\Requests\Services\IntakeService;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Loading of a trip (owner decision 2026-12-24): is the stock there, is it on the truck. Applies to goods that leave a
 * warehouse; a pickup at a supplier has nothing to load from stock. No partial delivery: a shortage is bought from a
 * supplier first (a `PUP` request to the loading warehouse) and the trip waits. Distribusi types the figures until the
 * WMS supplies them over its API.
 */
class TripLoadingService
{
    private const EPSILON = 0.0005;

    private const OUTGOING = ['outbound', 'transfer'];

    public function __construct(private readonly TripCargo $cargo, private readonly IntakeService $intake) {}

    /**
     * @return Collection<int, array{item: RequestItem, planned: float, warehouseId: string, warehouses: array<string, string>, line: ?TripLoadingLine, status: string}>
     *                                                                                                                                                                   Status: unchecked, available, short, purchasing or loaded.
     *                                                                                                                                                                   `warehouses`: name by id of every warehouse the line may leave from; `warehouseId` is the chosen one, else the first
     */
    public function lines(Trip $trip): Collection
    {
        $planned = $this->cargo->plannedQuantities($trip);
        if ($planned === []) {
            return collect();
        }
        $saved = TripLoadingLine::query()->with('purchaseRequest')
            ->where('plan_id', $trip->plan_id)->where('trip_code', $trip->code)->get()->keyBy('request_item_id');

        return RequestItem::query()->with('request.locations.master')->whereIn('id', array_keys($planned))->orderBy('distribution_request_id')->orderBy('line_no')->get()
            ->map(function (RequestItem $item) use ($trip, $planned, $saved): ?array {
                $warehouses = $this->warehouses($trip, $item);
                if ($warehouses === []) {
                    return null;
                }
                $line = $saved->get($item->id);
                // Figures belong to one warehouse: one that is no longer on the trip or the request needs a new stock check.
                if ($line !== null && ! isset($warehouses[$line->location_id])) {
                    $line = null;
                }

                return [
                    'item' => $item, 'planned' => $planned[$item->id], 'warehouseId' => $line->location_id ?? array_key_first($warehouses),
                    'warehouses' => $warehouses, 'line' => $line, 'status' => $this->status($line, $planned[$item->id]),
                ];
            })->filter()->values();
    }

    public function complete(Trip $trip): bool
    {
        return $this->lines($trip)->every(fn (array $row) => $row['status'] === 'loaded');
    }

    /** A plan is not approved while a checked line is short; a line nobody checked yet only stops the departure. */
    public function assertNoKnownShortage(DistributionPlan $plan): void
    {
        foreach ($plan->trips()->where('status', '!=', TripStatus::Cancelled)->get() as $trip) {
            $short = $this->lines($trip)->first(fn (array $row) => $this->isShort($row));
            if ($short !== null) {
                throw ApiProblem::of('STOCK_SHORT', ['trip' => $trip->code, 'item' => $short['item']->description]);
            }
        }
    }

    /** @param list<array{request_item_id: string, location_id?: string, available_qty?: int|float|null, loaded_qty?: int|float|null}> $input */
    public function record(Trip $trip, User $actor, array $input): void
    {
        DB::transaction(function () use ($trip, $actor, $input): void {
            [$plan, $trip] = $this->lockOpenTrip($trip);
            $rows = $this->lines($trip)->keyBy(fn (array $row) => $row['item']->id);
            $changes = [];
            foreach ($input as $i => $data) {
                $row = $rows->get($data['request_item_id']) ?? throw ValidationException::withMessages(["lines.{$i}.request_item_id" => Language::pick('Barang ini tidak dimuat dari gudang pada perjalanan ini.', 'This item is not loaded from a warehouse on this trip.')]);
                $warehouseId = $data['location_id'] ?? $row['warehouseId'];
                if (! isset($row['warehouses'][$warehouseId])) {
                    throw ValidationException::withMessages(["lines.{$i}.location_id" => Language::pick('Gudang ini bukan gudang muat perjalanan maupun gudang pengambilan pada permintaan.', 'This is neither the loading warehouse of the trip nor a pickup warehouse of the request.')]);
                }
                $line = $this->lineOf($trip, $row, $warehouseId);
                if (array_key_exists('available_qty', $data)) {
                    $line->forceFill([
                        'available_qty' => $data['available_qty'],
                        'stock_source' => $data['available_qty'] === null ? null : TripLoadingLine::SOURCE_MANUAL,
                        'stock_checked_by' => $data['available_qty'] === null ? null : $actor->id,
                        'stock_checked_at' => $data['available_qty'] === null ? null : now(),
                    ]);
                }
                if (array_key_exists('loaded_qty', $data)) {
                    if ($data['loaded_qty'] !== null && $plan->status !== PlanStatus::Active) {
                        throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $plan->status->value]);
                    }
                    $line->forceFill([
                        'loaded_qty' => $data['loaded_qty'],
                        'loaded_by' => $data['loaded_qty'] === null ? null : $actor->id,
                        'loaded_at' => $data['loaded_qty'] === null ? null : now(),
                    ]);
                }
                if ($line->loaded_qty !== null && $line->loaded_qty > min($row['planned'], $line->available_qty ?? 0) + self::EPSILON) {
                    throw ValidationException::withMessages(["lines.{$i}.loaded_qty" => Language::pick('Jumlah dimuat tidak boleh melebihi jumlah rencana atau stok yang tersedia.', 'The loaded quantity cannot exceed the planned quantity or the available stock.')]);
                }
                $line->save();
                $changes[] = ['item' => $row['item']->description, 'warehouse' => $row['warehouses'][$warehouseId], 'available' => $line->available_qty, 'loaded' => $line->loaded_qty];
            }
            AuditLogger::record('trip_loading.recorded', $trip, null, ['trip' => $trip->code, 'lines' => $changes], $actor->id);
        });
    }

    /**
     * Draft purchase pickup (`PUP`) for the missing quantity of the given lines, supplier to loading warehouse.
     *
     * @param  list<string>  $itemIds
     */
    public function purchase(Trip $trip, User $actor, string $supplierLocationId, array $itemIds): DistributionRequest
    {
        return DB::transaction(function () use ($trip, $actor, $supplierLocationId, $itemIds): DistributionRequest {
            [, $trip] = $this->lockOpenTrip($trip);
            $rows = $this->lines($trip)->filter(fn (array $row) => in_array($row['item']->id, $itemIds, true))->values();
            if ($rows->count() !== count(array_unique($itemIds)) || $rows->contains(fn (array $row) => $row['status'] !== 'short')) {
                throw ValidationException::withMessages(['request_item_ids' => Language::pick('Hanya barang yang stoknya kurang dan belum dibeli yang dapat dipilih.', 'Only items that are short of stock and not yet bought can be chosen.')]);
            }
            $warehouses = $rows->pluck('warehouseId')->unique();
            if ($warehouses->count() !== 1) {
                throw ValidationException::withMessages(['request_item_ids' => Language::pick('Pilih barang dari satu gudang yang sama.', 'Choose items from the same warehouse.')]);
            }

            $items = $rows->map(function (array $row): array {
                $missing = round($row['planned'] - $row['line']->available_qty, 3);
                $item = $row['item'];

                return [
                    'description' => $item->description, 'item_code' => $item->item_code, 'qty' => $missing, 'uom' => $item->uom, 'cargo_class' => $item->cargo_class,
                    'weight_kg' => $item->weight_kg !== null && (float) $item->qty > 0 ? round((float) $item->weight_kg * $missing / (float) $item->qty, 2) : null,
                ];
            })->all();
            $for = $rows->map(fn (array $row) => $row['item']->request->code)->unique()->implode(', ');
            $weights = array_column($items, 'weight_kg');

            $request = $this->intake->create([
                'request_type_id' => RequestType::query()->where('code', 'PUP')->firstOrFail()->id,
                'department_id' => Department::query()->where('code', 'PURCHASING')->firstOrFail()->id,
                'requester_name' => $actor->name,
                'priority' => 'high',
                'needed_by' => $trip->trip_date,
                'description' => "Pembelian karena stok kurang untuk {$for} ({$trip->code}).",
                'cargo_weight_kg' => in_array(null, $weights, true) ? null : array_sum($weights),
                'items' => $items,
                'locations' => [
                    ['role' => 'pickup', 'location_id' => $supplierLocationId],
                    ['role' => 'delivery', 'location_id' => $warehouses->first()],
                ],
            ], $actor);

            foreach ($rows as $row) {
                $row['line']->forceFill(['purchase_request_id' => $request->id])->save();
            }
            AuditLogger::record('trip_loading.purchase_requested', $trip, null, ['trip' => $trip->code, 'request' => $request->code], $actor->id);

            return $request;
        });
    }

    /** @param array{planned: float, line: ?TripLoadingLine} $row */
    private function isShort(array $row): bool
    {
        return $row['line']?->available_qty !== null && $row['line']->available_qty < $row['planned'] - self::EPSILON;
    }

    private function status(?TripLoadingLine $line, float $planned): string
    {
        return match (true) {
            $line?->available_qty === null => 'unchecked',
            $line->available_qty < $planned - self::EPSILON => $this->purchaseOpen($line) ? 'purchasing' : 'short',
            $line->loaded_qty !== null && $line->loaded_qty >= $planned - self::EPSILON => 'loaded',
            default => 'available',
        };
    }

    private function purchaseOpen(TripLoadingLine $line): bool
    {
        return $line->purchaseRequest !== null && ! in_array($line->purchaseRequest->status, [RequestStatus::Rejected, RequestStatus::Cancelled], true);
    }

    /**
     * The warehouses the line may leave from: where the trip is loaded, then the pickup warehouses of its own request
     * (an ERP order may be prepared in several). Empty when it does not come out of warehouse stock.
     *
     * @return array<string, string> name by location id
     */
    private function warehouses(Trip $trip, RequestItem $item): array
    {
        if (! in_array($item->direction, self::OUTGOING, true)) {
            return [];
        }
        $loading = $trip->loadingLocation === null ? [] : [$trip->loadingLocation->id => $trip->loadingLocation->name];

        return $loading + $this->pickupWarehouses($item);
    }

    /**
     * The warehouses the request itself names (an ERP order brings them); empty when the line does not leave a warehouse.
     *
     * @return array<string, string> name by location id
     */
    public function pickupWarehouses(RequestItem $item): array
    {
        if (! in_array($item->direction, self::OUTGOING, true)) {
            return [];
        }

        return $item->request->locations->sortBy('seq')
            ->filter(fn ($stop) => $stop->role === 'pickup' && $stop->master?->type === LocationType::Warehouse)
            ->mapWithKeys(fn ($stop) => [$stop->location_id => $stop->master->name])->all();
    }

    /** @param array{item: RequestItem, line: ?TripLoadingLine} $row */
    private function lineOf(Trip $trip, array $row, string $warehouseId): TripLoadingLine
    {
        if ($row['line'] !== null && $row['line']->location_id === $warehouseId) {
            return $row['line'];
        }
        $key = ['plan_id' => $trip->plan_id, 'trip_code' => $trip->code, 'request_item_id' => $row['item']->id];
        // Figures left from another warehouse are replaced.
        TripLoadingLine::query()->where($key)->delete();

        return new TripLoadingLine($key + ['location_id' => $warehouseId]);
    }

    /** @return array{DistributionPlan, Trip} */
    private function lockOpenTrip(Trip $trip): array
    {
        $plan = DistributionPlan::query()->lockForUpdate()->findOrFail($trip->plan_id);
        $locked = Trip::query()->lockForUpdate()->findOrFail($trip->id);
        if (! in_array($plan->status, [PlanStatus::Draft, PlanStatus::PendingApproval, PlanStatus::Active], true)) {
            throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $plan->status->value]);
        }
        if ($locked->actual_depart_at !== null || in_array($locked->status, [TripStatus::Cancelled, TripStatus::Closed, TripStatus::Completed, TripStatus::Returned], true)) {
            throw ApiProblem::of('TRIP_STARTED', ['trip' => $locked->code]);
        }

        return [$plan, $locked];
    }
}
