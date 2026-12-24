<?php

namespace App\Domain\Integrations\Erp\Stockwise;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\ErpWarehouseSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Support\Facades\Validator;

/**
 * STOCKWISE API v1 (`ERP_DRIVER=http`; base URL ends in `/api/v1`, Bearer key). The key issued on 2026-12-24 holds
 * `warehouses.read` only: warehouses can be read, sales and purchase orders cannot, and there is no stock endpoint.
 */
class StockwiseAdapter implements ErpSourceAdapter, ErpWarehouseSource
{
    private const PER_PAGE = 100;

    private const MAX_PAGES = 10;

    public function __construct(private readonly ErpConnection $connection, private readonly GuardedErpHttp $http) {}

    /** Orders need `sales_orders.read` and `purchase_orders.read`, which the key does not hold: refuse, never report an empty success. */
    public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
    {
        throw ErpAdapterException::because(ErpAdapterException::AUTH_FAILED);
    }

    public function ping(): void
    {
        $this->http->getJson($this->connection, '/ping');
    }

    public function warehouses(): array
    {
        $warehouses = [];
        for ($page = 1, $last = 1; $page <= $last; $page++) {
            if ($page > self::MAX_PAGES) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
            $body = $this->http->getJson($this->connection, '/warehouses', ['page' => $page, 'per_page' => self::PER_PAGE]);
            $valid = Validator::make($body, [
                'data' => 'present|array|max:'.self::PER_PAGE,
                'data.*.code' => 'required|string|max:60',
                'data.*.name' => 'required|string|max:200',
                'data.*.address' => 'nullable|string|max:1000',
                'data.*.is_active' => 'required|boolean',
                'meta.last_page' => 'required|integer|min:1',
            ]);
            if ($valid->fails()) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
            $last = (int) $body['meta']['last_page'];
            foreach ($body['data'] as $row) {
                $address = trim((string) ($row['address'] ?? ''));
                $warehouses[] = new ErpWarehouse(trim($row['code']), trim($row['name']), $address === '' ? null : $address, (bool) $row['is_active']);
            }
        }

        return $warehouses;
    }
}
