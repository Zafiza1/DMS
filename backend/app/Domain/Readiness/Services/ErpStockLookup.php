<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Integrations\Erp\Dto\ErpItemUnit;
use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpStockSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * ERP stock beside the loading lines of a trip. A hint only, nothing is stored: the ERP may count in another unit (then
 * its own unit conversion is applied beside the figure, when it has one), and
 * its reservations may be for this very order, so Distribusi decides what is available.
 */
class ErpStockLookup
{
    public function __construct(private readonly TripLoadingService $loading, private readonly ErpAdapterResolver $adapters) {}

    /**
     * One figure per warehouse the line may leave from.
     *
     * @return list<array{requestItemId: string, reason: ?string, warehouses: list<array{warehouseId: string, reason: ?string, onHand?: float, reserved?: float, available?: float, uom?: string, sameUnit?: bool, converted?: array{available: float, factor: float}|null, unitsFailed?: bool}>}>
     *                                                                                                                                                                                                                                                                                             reason: NO_ITEM_CODE or null; per warehouse WAREHOUSE_NOT_LINKED, NOT_IN_ERP or null
     *
     * @throws ErpAdapterException
     */
    public function forTrip(Trip $trip): array
    {
        return $this->figures($this->loading->lines($trip), fresh: true);
    }

    /**
     * Is the stock there for a request that is not on a trip yet, in the warehouses the request names? `reserved`: the
     * goods are there but partly reserved in the ERP, maybe for this very order. No lines: nothing leaves a warehouse.
     *
     * @return array{status: ?string, lines: list<array{requestItemId: string, description: string, qty: float, uom: ?string, status: string, available: ?float, onHand: ?float}>}
     *
     * @throws ErpAdapterException
     */
    public function forRequest(DistributionRequest $request): array
    {
        $request->loadMissing(['items', 'locations.master']);
        $rows = $request->items->filter(fn (RequestItem $item) => (float) $item->qty > 0)
            ->map(fn (RequestItem $item) => ['item' => $item->setRelation('request', $request), 'warehouses' => $this->loading->pickupWarehouses($item)])
            ->filter(fn (array $row) => $row['warehouses'] !== [])->values();
        if ($rows->isEmpty()) {
            return ['status' => null, 'lines' => []];
        }
        $figures = collect($this->figures($rows, fresh: false))->keyBy('requestItemId');
        $lines = $rows->map(fn (array $row) => $this->verdict($row['item'], $figures[$row['item']->id]))->all();
        $worst = collect(['short', 'reserved', 'unknown', 'enough'])->first(fn (string $status) => in_array($status, array_column($lines, 'status'), true));

        return ['status' => $worst, 'lines' => $lines];
    }

    /** One line against the stock of all its warehouses together, in the unit of the request. */
    private function verdict(RequestItem $item, array $figure): array
    {
        $available = $onHand = 0.0;
        $known = $figure['reason'] === null;
        foreach ($figure['warehouses'] as $warehouse) {
            if ($warehouse['reason'] === 'NOT_IN_ERP') {
                continue; // none there
            }
            $factor = $warehouse['reason'] !== null ? null : ($warehouse['sameUnit'] ? 1.0 : ($warehouse['converted']['factor'] ?? null));
            if ($factor === null) {
                $known = false;
                break;
            }
            $available += $warehouse['available'] * $factor;
            $onHand += $warehouse['onHand'] * $factor;
        }
        $qty = (float) $item->qty;
        $covers = fn (float $stock): bool => round($stock - $qty, 6) >= 0;

        return [
            'requestItemId' => $item->id, 'description' => $item->description, 'qty' => $qty, 'uom' => $item->uom,
            'status' => match (true) {
                ! $known => 'unknown',
                $covers($available) => 'enough',
                $covers($onHand) => 'reserved',
                default => 'short',
            },
            'available' => $known ? floor(round($available * 1000, 6)) / 1000 : null,
            'onHand' => $known ? floor(round($onHand * 1000, 6)) / 1000 : null,
        ];
    }

    /**
     * @param  Collection<int, array{item: RequestItem, warehouses: array<string, string>}>  $rows
     * @param  bool  $fresh  false: a figure of up to two minutes ago is good enough, so a list of requests does not flood the ERP
     * @return list<array<string, mixed>>
     *
     * @throws ErpAdapterException
     */
    private function figures(Collection $rows, bool $fresh): array
    {
        $warehouses = Location::query()->whereIn('id', $rows->flatMap(fn (array $row) => array_keys($row['warehouses']))->unique())->pluck('erp_partner_code', 'id');
        $adapter = $this->adapters->make((string) config('erp.system'));
        if (! $adapter instanceof ErpStockSource) {
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }
        $seen = [];
        $units = [];

        return $rows->map(function (array $row) use ($warehouses, $adapter, $fresh, &$seen, &$units): array {
            $code = $row['item']->item_code;
            if ($code === null) {
                return ['requestItemId' => $row['item']->id, 'reason' => 'NO_ITEM_CODE', 'warehouses' => []];
            }

            return ['requestItemId' => $row['item']->id, 'reason' => null, 'warehouses' => array_map(function (string $id) use ($row, $code, $warehouses, $adapter, $fresh, &$seen, &$units): array {
                $warehouse = $warehouses[$id] ?? null;
                if ($warehouse === null) {
                    return ['warehouseId' => $id, 'reason' => 'WAREHOUSE_NOT_LINKED'];
                }
                $key = $code.'@'.$warehouse;
                $stock = array_key_exists($key, $seen) ? $seen[$key] : $seen[$key] = $this->stock($adapter, $code, $warehouse, $fresh);

                if ($stock === null) {
                    return ['warehouseId' => $id, 'reason' => 'NOT_IN_ERP'];
                }

                return [
                    'warehouseId' => $id, 'reason' => null, 'onHand' => $stock->onHand, 'reserved' => $stock->reserved, 'available' => $stock->available,
                    'uom' => $stock->uom,
                ] + $this->inUnitOf((string) $row['item']->uom, $stock, $code, $adapter, $units);
            }, array_keys($row['warehouses']))];
        })->all();
    }

    /** @throws ErpAdapterException */
    private function stock(ErpStockSource $adapter, string $code, string $warehouse, bool $fresh): ?ErpStock
    {
        if ($fresh) {
            return $adapter->stock($code, $warehouse);
        }
        // Plain values, and an array around "not there", which a cache cannot tell from a miss.
        $kept = Cache::remember('erp-stock:'.sha1($code.'@'.$warehouse), 120, function () use ($adapter, $code, $warehouse): array {
            $stock = $adapter->stock($code, $warehouse);

            return $stock === null ? [] : [$stock->onHand, $stock->reserved, $stock->available, $stock->uom];
        });

        return $kept === [] ? null : new ErpStock(...$kept);
    }

    /**
     * The stock in the unit of the request, rounded down so it never shows more than there is.
     *
     * @param  array<string, list<ErpItemUnit>|null>  $units  already read, by item code; null: the ERP did not tell
     * @return array{sameUnit: bool, converted: array{available: float, factor: float}|null, unitsFailed: bool}
     */
    private function inUnitOf(string $uom, ErpStock $stock, string $code, ErpStockSource $adapter, array &$units): array
    {
        if (mb_strtolower(trim($stock->uom)) === mb_strtolower(trim($uom))) {
            return ['sameUnit' => true, 'converted' => null, 'unitsFailed' => false];
        }
        if (! array_key_exists($code, $units)) {
            try {
                // One failure is enough: do not wait for the same error on every item.
                $units[$code] = in_array(null, $units, true) ? null : $adapter->itemUnits($code);
            } catch (ErpAdapterException) {
                $units[$code] = null; // the key may lack the right; the stock itself is still worth showing
            }
        }
        $factor = $units[$code] === null ? null : ErpItemUnit::factor($units[$code], $stock->uom, $uom);

        return [
            'sameUnit' => false,
            'converted' => $factor === null ? null : ['available' => floor(round($stock->available * $factor * 1000, 6)) / 1000, 'factor' => $factor],
            'unitsFailed' => $units[$code] === null,
        ];
    }
}
