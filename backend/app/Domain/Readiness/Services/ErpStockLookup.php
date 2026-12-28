<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Integrations\Erp\Dto\ErpItemUnit;
use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpStockSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;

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
        $rows = $this->loading->lines($trip);
        $warehouses = Location::query()->whereIn('id', $rows->flatMap(fn (array $row) => array_keys($row['warehouses']))->unique())->pluck('erp_partner_code', 'id');
        $adapter = $this->adapters->make((string) config('erp.system'));
        if (! $adapter instanceof ErpStockSource) {
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }
        $seen = [];
        $units = [];

        return $rows->map(function (array $row) use ($warehouses, $adapter, &$seen, &$units): array {
            $code = $row['item']->item_code;
            if ($code === null) {
                return ['requestItemId' => $row['item']->id, 'reason' => 'NO_ITEM_CODE', 'warehouses' => []];
            }

            return ['requestItemId' => $row['item']->id, 'reason' => null, 'warehouses' => array_map(function (string $id) use ($row, $code, $warehouses, $adapter, &$seen, &$units): array {
                $warehouse = $warehouses[$id] ?? null;
                if ($warehouse === null) {
                    return ['warehouseId' => $id, 'reason' => 'WAREHOUSE_NOT_LINKED'];
                }
                $key = $code.'@'.$warehouse;
                $stock = array_key_exists($key, $seen) ? $seen[$key] : $seen[$key] = $adapter->stock($code, $warehouse);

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
