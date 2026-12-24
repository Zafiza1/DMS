<?php

namespace App\Domain\Integrations\Erp\Stockwise;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\ErpStockSource;
use App\Domain\Integrations\Erp\ErpWarehouseSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mapping\ErpPayloadMapper;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use App\Domain\Integrations\Models\ErpConnection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * STOCKWISE API v1 (`ERP_DRIVER=http`; base URL ends in `/api/v1`, Bearer key). Needs the rights `warehouses.read`,
 * `sales_orders.read` and `stock.read`. Purchase orders are not read: STOCKWISE holds over a thousand old ones and
 * nothing in the payload says which of them DMS should collect.
 */
class StockwiseAdapter implements ErpSourceAdapter, ErpStockSource, ErpWarehouseSource
{
    private const PER_PAGE = 100;

    private const MAX_PAGES = 10;

    public function __construct(
        private readonly ErpConnection $connection,
        private readonly GuardedErpHttp $http,
        private readonly ErpPayloadMapper $mapper = new ErpPayloadMapper,
    ) {}

    public function ping(): void
    {
        $this->http->getJson($this->connection, '/ping');
    }

    /** Confirmed and cancelled sales orders. The API lists newest first, the sync needs oldest first: read all changes, then sort. */
    public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
    {
        $rows = $this->rows('/sales-orders', [
            'data.*.number' => 'required|string',
            'data.*.status' => 'required|string',
            'data.*.updated_at' => 'required|date',
            'data.*.items' => 'present|array',
        ], $since === null ? [] : ['updated_since' => $since->changedAt->utc()->format('Y-m-d\TH:i:s\Z')]);

        $entries = collect($rows)
            ->filter(fn (array $row) => in_array($row['status'], ['CONFIRMED', 'CANCELLED'], true))
            ->map(fn (array $row) => ['at' => CarbonImmutable::parse($row['updated_at']), 'entry' => $this->mapper->map($this->connection->system, $this->salesOrder($row))])
            ->filter(fn (array $e) => $since === null || $since->isBefore($e['at'], $e['entry']->key()))
            ->sort(fn (array $a, array $b) => [$a['at']->getTimestamp(), $a['entry']->key()] <=> [$b['at']->getTimestamp(), $b['entry']->key()])
            ->values();
        $page = $entries->take(max(1, $limit));
        $last = $page->last();

        return new ErpPage($page->pluck('entry')->all(), $last === null ? $since : new ErpCursor($last['at'], $last['entry']->key()), $entries->count() > $page->count());
    }

    public function warehouses(): array
    {
        return array_map(function (array $row): ErpWarehouse {
            $address = trim((string) ($row['address'] ?? ''));

            return new ErpWarehouse(trim($row['code']), trim($row['name']), $address === '' ? null : $address, (bool) $row['is_active']);
        }, $this->rows('/warehouses', [
            'data.*.code' => 'required|string|max:60',
            'data.*.name' => 'required|string|max:200',
            'data.*.address' => 'nullable|string|max:1000',
            'data.*.is_active' => 'required|boolean',
        ]));
    }

    public function stock(string $itemCode, string $warehouseCode): ?ErpStock
    {
        $rows = $this->rows('/inventory/stock', [
            'data.*.item_code' => 'required|string',
            'data.*.warehouse_code' => 'required|string',
            'data.*.on_hand' => 'required|numeric',
            'data.*.reserved' => 'required|numeric',
            'data.*.available' => 'required|numeric',
            'data.*.unit' => 'nullable|string|max:20',
        ], ['item_code' => $itemCode, 'warehouse_code' => $warehouseCode]);
        // The filters are the API's; a row for anything else must not be taken for this item.
        $row = collect($rows)->first(fn (array $r) => $r['item_code'] === $itemCode && $r['warehouse_code'] === $warehouseCode);

        return $row === null ? null : new ErpStock((float) $row['on_hand'], (float) $row['reserved'], (float) $row['available'], (string) $row['unit']);
    }

    /**
     * A sales order in the field names of `ErpPayloadMapper`. The API has no revision number and names the customer
     * without a code: the change time is the revision, the customer name is the partner code.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function salesOrder(array $row): array
    {
        $text = fn (string $key): ?string => is_string($row[$key] ?? null) && trim($row[$key]) !== '' ? trim($row[$key]) : null;
        $delivery = $text('delivery_date');
        try {
            // A date without a time means that day in Indonesia: due at the end of office hours.
            $neededBy = $delivery === null ? null : CarbonImmutable::parse(substr($delivery, 0, 10).' 17:00:00', 'Asia/Jakarta')->toIso8601String();
        } catch (Throwable) {
            $neededBy = $delivery; // the mapper rejects it by field name
        }
        $remarks = array_filter([
            $text('delivery_address') === null ? null : 'Alamat kirim: '.$text('delivery_address'),
            $text('customer_po') === null ? null : 'PO customer: '.$text('customer_po'),
        ]);

        return [
            'doc_type' => 'SO',
            'doc_no' => $row['number'],
            'revision' => CarbonImmutable::parse($row['updated_at'])->getTimestamp(),
            'changed_at' => $row['updated_at'],
            'cancelled' => $row['status'] === 'CANCELLED',
            'needed_by' => $neededBy,
            'partner' => ['code' => $text('customer'), 'name' => $text('customer')],
            'lines' => array_map(fn (mixed $line): mixed => ! is_array($line) ? $line : [
                'item_code' => $line['item_code'] ?? null,
                'description' => mb_substr((string) (($line['description'] ?? null) ?: ($line['item_code'] ?? '')), 0, 255),
                'qty' => $line['qty'] ?? null,
                'uom' => $line['unit'] ?? null,
            ], array_values($row['items'])),
            'remarks' => $remarks === [] ? null : mb_substr(implode("\n", $remarks), 0, 2000),
        ];
    }

    /**
     * Every row of a list, all pages; a payload that breaks the rules fails as a whole.
     *
     * @param  array<string, string>  $rules
     * @param  array<string, string>  $query
     * @return list<array<string, mixed>>
     *
     * @throws ErpAdapterException
     */
    private function rows(string $path, array $rules, array $query = []): array
    {
        $rows = [];
        for ($page = 1, $last = 1; $page <= $last; $page++) {
            if ($page > self::MAX_PAGES) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
            $body = $this->http->getJson($this->connection, $path, $query + ['page' => $page, 'per_page' => self::PER_PAGE]);
            if (Validator::make($body, ['data' => 'present|array|max:'.self::PER_PAGE, 'data.*' => 'array', 'meta.last_page' => 'required|integer|min:1'] + $rules)->fails()) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
            $last = (int) $body['meta']['last_page'];
            array_push($rows, ...array_values($body['data']));
        }

        return $rows;
    }
}
