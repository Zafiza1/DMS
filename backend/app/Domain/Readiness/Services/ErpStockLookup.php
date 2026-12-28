<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpStockSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;

/**
 * ERP stock beside the loading lines of a trip. A hint only, nothing is stored: the ERP may count in another unit, and
 * its reservations may be for this very order, so Distribusi decides what is available.
 */
class ErpStockLookup
{
    public function __construct(private readonly TripLoadingService $loading, private readonly ErpAdapterResolver $adapters) {}

    /**
     * One figure per warehouse the line may leave from.
     *
     * @return list<array{requestItemId: string, reason: ?string, warehouses: list<array{warehouseId: string, reason: ?string, onHand?: float, reserved?: float, available?: float, uom?: string, sameUnit?: bool}>}>
     *                                                                                                                                                                                                                reason: NO_ITEM_CODE or null; per warehouse WAREHOUSE_NOT_LINKED, NOT_IN_ERP or null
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

        return $rows->map(function (array $row) use ($warehouses, $adapter, &$seen): array {
            $code = $row['item']->item_code;
            if ($code === null) {
                return ['requestItemId' => $row['item']->id, 'reason' => 'NO_ITEM_CODE', 'warehouses' => []];
            }

            return ['requestItemId' => $row['item']->id, 'reason' => null, 'warehouses' => array_map(function (string $id) use ($row, $code, $warehouses, $adapter, &$seen): array {
                $warehouse = $warehouses[$id] ?? null;
                if ($warehouse === null) {
                    return ['warehouseId' => $id, 'reason' => 'WAREHOUSE_NOT_LINKED'];
                }
                $key = $code.'@'.$warehouse;
                $stock = array_key_exists($key, $seen) ? $seen[$key] : $seen[$key] = $adapter->stock($code, $warehouse);

                return $stock === null ? ['warehouseId' => $id, 'reason' => 'NOT_IN_ERP'] : [
                    'warehouseId' => $id, 'reason' => null, 'onHand' => $stock->onHand, 'reserved' => $stock->reserved, 'available' => $stock->available,
                    'uom' => $stock->uom, 'sameUnit' => mb_strtolower(trim($stock->uom)) === mb_strtolower(trim((string) $row['item']->uom)),
                ];
            }, array_keys($row['warehouses']))];
        })->all();
    }
}
