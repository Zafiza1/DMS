<?php

namespace App\Domain\Integrations\Erp\Stockwise;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpCustomer;
use App\Domain\Integrations\Erp\Dto\ErpCustomerAddress;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpEmployee;
use App\Domain\Integrations\Erp\Dto\ErpItem;
use App\Domain\Integrations\Erp\Dto\ErpItemUnit;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Dto\ErpReceipt;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\ErpCustomerSource;
use App\Domain\Integrations\Erp\ErpItemSource;
use App\Domain\Integrations\Erp\ErpOrderAuthorSource;
use App\Domain\Integrations\Erp\ErpOrganizationSource;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\ErpStockSource;
use App\Domain\Integrations\Erp\ErpWarehouseSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mapping\ErpPayloadMapper;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use App\Domain\Integrations\Models\ErpConnection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * STOCKWISE API v1 (`ERP_DRIVER=http`; base URL ends in `/api/v1`, Bearer key). Needs the rights `warehouses.read`,
 * `sales_orders.read`, `purchase_orders.read`, `stock.read`, `partners.read`, `items.read`, `organization.read` (sites and employees) and `masters.read` (unit conversion); also `transfers.read` once
 * warehouse transfers are switched on (`erp.transfer_statuses`).
 */
class StockwiseAdapter implements ErpCustomerSource, ErpItemSource, ErpOrderAuthorSource, ErpOrganizationSource, ErpSourceAdapter, ErpStockSource, ErpWarehouseSource
{
    private const PER_PAGE = 100;

    private const MAX_PAGES = 10;

    private const MASTER_MAX_PAGES = 100;

    private const ITEM_MATCHES = 20;

    /** Purchase order statuses that say the goods came in, or never will. */
    private const RECEIPTS = ['PARTIAL_RECEIVED' => ErpReceipt::PARTIAL, 'RECEIVED' => ErpReceipt::FULL, 'CLOSED' => ErpReceipt::CLOSED];

    public function __construct(
        private readonly ErpConnection $connection,
        private readonly GuardedErpHttp $http,
        private readonly ErpPayloadMapper $mapper = new ErpPayloadMapper,
    ) {}

    /** @var list<string>|null rights of the key as the last ping named them; null when it did not */
    private ?array $scopes = null;

    public function ping(): void
    {
        $scopes = $this->http->getJson($this->connection, '/ping')['data']['scopes'] ?? null;
        $this->scopes = is_array($scopes) ? array_values(array_filter($scopes, is_string(...))) : null;
    }

    /**
     * The only thing DMS writes into the ERP (owner decision 2026-12-29): one step of a delivery, shown on the sales
     * order. It moves no stock and leaves the status of the order as it is.
     *
     * @param  array<string, string>  $update
     * @return int the HTTP status
     *
     * @throws ErpAdapterException
     */
    public function reportDelivery(array $update, string $idempotencyKey): int
    {
        return $this->http->postJson($this->connection, '/delivery-updates', $update, $idempotencyKey);
    }

    /** @return list<string> rights DMS uses that the key lacked at the last ping */
    public function missingRights(): array
    {
        $needed = [
            'sales_orders.read', 'warehouses.read', 'stock.read', 'partners.read', 'items.read', 'masters.read', 'organization.read',
            ...(config('erp.delivery_updates') === true ? ['deliveries.update'] : []),
            ...(config('erp.purchase_orders') === true ? ['purchase_orders.read'] : []),
            ...((array) config('erp.transfer_statuses', []) === [] ? [] : ['transfers.read']),
        ];

        return $this->scopes === null ? [] : array_values(array_diff($needed, $this->scopes));
    }

    /**
     * New orders only (owner decisions 2026-12-24): dated on or after go-live, sales orders that are confirmed (one that
     * was handed over before DMS knew it is skipped by the processor) and that the company delivers itself (`delivery_method` DELIVERY, not PICKUP or COURIER), purchase orders that are sent, plus cancellations of both and what came in of a purchase order. The API lists newest first, the sync
     * needs oldest first: read all changes, then sort.
     */
    public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
    {
        $from = config('erp.orders_from_date');
        if (! is_string($from) || ! CarbonImmutable::hasFormat($from, 'Y-m-d')) {
            return new ErpPage([], $since, false);
        }
        $query = ['date_from' => $from] + ($since === null ? [] : ['updated_since' => $since->changedAt->utc()->format('Y-m-d\TH:i:s\Z')]);
        $rows = $this->orders('SO', '/sales-orders', ['CONFIRMED'], $query, [
            // Without this field nobody can tell whose delivery it is: fail visibly rather than take every order.
            'data.*.delivery_method' => 'present|nullable|string',
        ])
            ->filter(fn (array $row) => mb_strtoupper(trim((string) $row['delivery_method'])) === 'DELIVERY')
            ->concat($this->purchases($query))
            ->concat($this->transfers($query))
            // The date filter is the API's; an older order must not get in if it is ever ignored.
            ->filter(fn (array $row) => in_array('date', $row['broken'], true) || substr($row['date'], 0, 10) >= $from);

        $entries = $rows
            ->map(fn (array $row) => $this->entry($row))
            // An order without a usable time has no place in the sequence: it is reported once, with the first page.
            ->filter(fn (array $e) => $since === null || ($e['at'] === null ? $since->docKey === '' : $since->isBefore($e['at'], $e['entry']->key())))
            ->sort(fn (array $a, array $b) => [$a['at']?->getPreciseTimestamp(6) ?? 0, $a['entry']->key()] <=> [$b['at']?->getPreciseTimestamp(6) ?? 0, $b['entry']->key()])
            ->values();
        $page = $entries->take(max(1, $limit));
        $last = $page->last(fn (array $e) => $e['at'] !== null);

        return new ErpPage($page->pluck('entry')->all(), $last === null ? $since : new ErpCursor($last['at'], $last['entry']->key()), $entries->count() > $page->count());
    }

    public function orderAuthors(): array
    {
        $from = config('erp.orders_from_date');
        if (! is_string($from) || ! CarbonImmutable::hasFormat($from, 'Y-m-d')) {
            return [];
        }

        return $this->orders('SO', '/sales-orders', ['CONFIRMED'], ['date_from' => $from])
            ->filter(fn (array $row) => $row['broken'] === [] && is_string($row['created_by'] ?? null) && trim($row['created_by']) !== '')
            ->mapWithKeys(fn (array $row) => [$row['number'] => mb_substr(trim($row['created_by']), 0, 120)])->all();
    }

    public function warehouses(): array
    {
        return $this->ownPlaces('/warehouses');
    }

    public function sites(): array
    {
        return $this->ownPlaces('/organization/sites');
    }

    public function employees(): array
    {
        $text = fn (mixed $value): ?string => trim((string) $value) === '' ? null : trim((string) $value);

        return array_map(fn (array $row): ErpEmployee => new ErpEmployee(
            (int) $row['id'], trim($row['name']), $text($row['position'] ?? null), $text($row['department'] ?? null), $text($row['site_code'] ?? null), (bool) $row['is_active'], $this->phone($row),
        ), $this->records('/organization/employees', [
            'id' => 'required|integer|min:1',
            'name' => 'required|string|max:200',
            'position' => 'nullable|string|max:200',
            'department' => 'nullable|string|max:200',
            'site_code' => 'nullable|string|max:60',
            'is_active' => 'required|boolean',
        ]));
    }

    /**
     * The phone of an employee. The API got it later than the other fields, so the usual names are accepted; of several
     * numbers in one field the first is taken.
     *
     * @param  array<string, mixed>  $row
     */
    private function phone(array $row): ?string
    {
        foreach (['phone', 'phone_number', 'mobile', 'mobile_phone', 'no_hp'] as $field) {
            $value = $row[$field] ?? null;
            $number = is_string($value) || is_int($value) ? trim((string) preg_split('~[/,;]~', (string) $value)[0]) : '';
            if ($number !== '' && mb_strlen($number) <= 30 && preg_match('/\d{5}/', (string) preg_replace('/\D/', '', $number)) === 1) {
                return $number;
            }
        }

        return null;
    }

    /** @return list<ErpWarehouse> */
    private function ownPlaces(string $path): array
    {
        return array_map(function (array $row): ErpWarehouse {
            $address = trim((string) ($row['address'] ?? ''));

            return new ErpWarehouse(trim($row['code']), trim($row['name']), $address === '' ? null : $address, (bool) $row['is_active']);
        }, $this->records($path, [
            'code' => 'required|string|max:60',
            'name' => 'required|string|max:200',
            'address' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ]));
    }

    public function customers(): array
    {
        $addresses = collect($this->records('/customer-addresses', [
            'id' => 'required|integer',
            'customer_id' => 'required|integer',
            'name' => 'nullable|string|max:200',
            'address' => 'required|string|max:1000',
            'contact_person' => 'nullable|string|max:200',
            'phone' => 'nullable|string|max:60',
            'is_active' => 'required|boolean',
        ]))->groupBy('customer_id');
        $text = fn (mixed $value): ?string => trim((string) $value) === '' ? null : trim((string) $value);

        return array_map(fn (array $row): ErpCustomer => new ErpCustomer(
            (int) $row['id'], trim($row['name']), $text($row['address'] ?? null), $text($row['phone'] ?? null), $text($row['email'] ?? null), (bool) $row['is_active'],
            $addresses->get($row['id'], collect())->map(fn (array $a) => new ErpCustomerAddress(
                (int) $a['id'], $text($a['name'] ?? null) ?? "Alamat {$a['id']}", trim($a['address']), $text($a['contact_person'] ?? null), $text($a['phone'] ?? null), (bool) $a['is_active'],
            ))->values()->all(),
        ), $this->records('/customers', [
            'id' => 'required|integer',
            'name' => 'required|string|max:200',
            'address' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:60',
            'email' => 'nullable|string|max:190',
            'is_active' => 'required|boolean',
        ]));
    }

    public function searchItems(string $words): array
    {
        $body = $this->page('/items', [
            'data.*.code' => 'required|string|max:100',
            'data.*.name' => 'required|string|max:500',
            'data.*.kind' => 'nullable|string',
            'data.*.unit' => 'nullable|string|max:20',
            'data.*.is_active' => 'required|boolean',
        ], ['search' => $words, 'is_active' => 'true', 'page' => 1, 'per_page' => self::ITEM_MATCHES]);
        $goods = array_filter($body['data'], fn (array $row) => $row['is_active'] && ($row['kind'] ?? null) !== 'JASA');

        return array_values(array_map(fn (array $row) => new ErpItem(trim($row['code']), mb_substr(trim($row['name']), 0, 255), trim((string) ($row['unit'] ?? '')) ?: null), $goods));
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

    public function itemUnits(string $itemCode): array
    {
        return collect($this->rows('/item-units', [
            'data.*.item_code' => 'present|nullable|string',
            'data.*.unit' => 'present|nullable|string|max:20',
            'data.*.ratio' => 'present|nullable|numeric',
            'data.*.base_unit' => 'present|nullable|string|max:20',
        ], ['item_code' => $itemCode]))
            // The filter is the API's; a unit of another item must not be used for this one.
            ->filter(fn (array $r) => $r['item_code'] === $itemCode && (float) $r['ratio'] > 0 && trim((string) $r['unit']) !== '' && trim((string) $r['base_unit']) !== '')
            ->map(fn (array $r) => new ErpItemUnit(trim($r['unit']), (float) $r['ratio'], trim($r['base_unit'])))->values()->all();
    }

    /**
     * The warehouses the goods leave from: the ones that prepare them, and for lines nobody prepares yet the one the
     * order itself names for the line. A pickup that does not say which lines it holds stands for the whole order.
     *
     * @param  array<string, mixed>  $row
     * @return Collection<int, string>
     */
    private function warehouseCodes(array $row): Collection
    {
        $rows = fn (mixed $list): Collection => collect(is_array($list) ? $list : [])->filter(fn (mixed $entry) => is_array($entry));
        $code = fn (array $entry): ?string => is_string($entry['warehouse_code'] ?? null) && trim($entry['warehouse_code']) !== '' ? trim($entry['warehouse_code']) : null;

        $pickups = $rows($row['pickups'] ?? null)->filter(fn (array $p) => $code($p) !== null);
        $isWhole = $pickups->contains(fn (array $p) => $rows($p['items'] ?? null)->isEmpty());
        $prepared = $pickups->flatMap(fn (array $p) => $rows($p['items'] ?? null)->pluck('line'))->filter()->all();
        $open = $isWhole ? collect() : $rows($row['items'] ?? null)->reject(fn (array $line) => in_array($line['line'] ?? null, $prepared, true));

        return $pickups->map($code)->concat($open->map($code))->filter()->unique()->values();
    }

    /**
     * How far each warehouse is. Only information: a value that makes no sense is left out and never refuses the order.
     * Who took the goods is not kept. STOCKWISE does not list its status values: a `ready_at` also means READY.
     *
     * @param  array<string, mixed>  $row
     * @return list<array{warehouse: ?string, status: string, preparedAt: ?string, readyAt: ?string, handedOverAt: ?string}>
     */
    private function pickups(array $row): array
    {
        $text = fn (mixed $value, int $max): ?string => is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $max) : null;
        $time = function (mixed $value) use ($text): ?string {
            try {
                return $text($value, 40) === null ? null : CarbonImmutable::parse($value)->utc()->toIso8601String();
            } catch (Throwable) {
                return null;
            }
        };

        $status = function (array $p) use ($text, $time): string {
            $status = mb_strtoupper($text($p['status'] ?? null, 30) ?? 'UNKNOWN');
            $ready = str_starts_with($status, 'READY') || ($time($p['ready_at'] ?? null) !== null && $status !== 'HANDED_OVER' && ! str_starts_with($status, 'CANCEL'));

            return $ready ? 'READY' : $status;
        };

        return collect(is_array($row['pickups'] ?? null) ? $row['pickups'] : [])->filter(fn (mixed $p) => is_array($p))->take(20)->map(fn (array $p) => [
            'warehouse' => $text($p['warehouse_name'] ?? null, 200) ?? $text($p['warehouse_code'] ?? null, 60),
            'status' => $status($p),
            'preparedAt' => $time($p['prepared_at'] ?? null), 'readyAt' => $time($p['ready_at'] ?? null), 'handedOverAt' => $time($p['handed_over_at'] ?? null),
        ])->values()->all();
    }

    /**
     * Purchase orders to a vendor, only when switched on: they do not say which sales order they are for.
     *
     * @param  array<string, string>  $query
     * @return Collection<int, array<string, mixed>>
     */
    private function purchases(array $query): Collection
    {
        return config('erp.purchase_orders') !== true ? collect()
            : $this->orders('PO', '/purchase-orders', ['SENT', ...array_keys(self::RECEIPTS)], $query, rowRules: ['items.*.qty_received' => 'nullable|numeric']);
    }

    /**
     * Warehouse transfers, only in the statuses the configuration names; none named: the ERP is not asked.
     *
     * @param  array<string, string>  $query
     * @return Collection<int, array<string, mixed>>
     */
    private function transfers(array $query): Collection
    {
        $statuses = (array) config('erp.transfer_statuses', []);

        return $statuses === [] ? collect() : $this->orders('TRF', '/stock-transfers', $statuses, $query);
    }

    /**
     * The orders in the given statuses. What `$listRules` ask of every row fails the run; an order that is broken by
     * itself carries the names of its bad fields in `broken` and does not stop the others.
     *
     * @param  array<string, string>  $query
     * @param  array<string, string>  $listRules
     * @param  array<string, string>  $rowRules
     * @return Collection<int, array<string, mixed>>
     */
    private function orders(string $docType, string $path, array $statuses, array $query, array $listRules = [], array $rowRules = []): Collection
    {
        $rowRules += ['number' => 'required|string', 'date' => 'required|string', 'updated_at' => 'required|string|date', 'items' => 'present|array'];

        return collect($this->rows($path, ['data.*.status' => 'present|nullable|string'] + $listRules, $query))
            ->filter(fn (array $row) => in_array($row['status'], [...$statuses, 'CANCELLED'], true))
            ->map(fn (array $row) => ['doc_type' => $docType, 'broken' => Validator::make($row, $rowRules)->errors()->keys()] + $row)->values();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{at: ?CarbonImmutable, entry: ErpDocument|ErpRejectedDocument}
     */
    private function entry(array $row): array
    {
        $entry = $row['broken'] === []
            ? $this->mapper->map($this->connection->system, $this->document($row))
            : $this->mapper->reject(['doc_type' => $row['doc_type'], 'doc_no' => $row['number'] ?? null, 'changed_at' => $row['updated_at'] ?? null], $row['broken']);

        return ['at' => in_array('updated_at', $row['broken'], true) ? null : CarbonImmutable::parse($row['updated_at']), 'entry' => $entry];
    }

    /**
     * An order in the field names of `ErpPayloadMapper`. The API has no revision number and names the customer or
     * vendor without a code: the change time is the revision, the name is the partner code.
     * A transfer has no partner: the warehouse that receives the goods takes that place.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function document(array $row): array
    {
        $text = fn (string $key): ?string => is_string($row[$key] ?? null) && trim($row[$key]) !== '' ? trim($row[$key]) : null;
        $isPurchase = $row['doc_type'] === 'PO';
        $isTransfer = $row['doc_type'] === 'TRF';
        $partner = $text(match ($row['doc_type']) {
            'PO' => 'vendor',
            'TRF' => 'to_warehouse_code',
            default => 'customer',
        });
        $delivery = $text($isPurchase ? 'expected_date' : 'delivery_date');
        try {
            // A date without a time means that day in Indonesia: due at the end of office hours.
            $neededBy = $delivery === null ? null : CarbonImmutable::parse(substr($delivery, 0, 10).' 17:00:00', 'Asia/Jakarta')->toIso8601String();
        } catch (Throwable) {
            $neededBy = $delivery; // the mapper rejects it by field name
        }
        // A transfer without an origin is refused by the mapper; it must not leave from the configured warehouse.
        $warehouses = $isTransfer ? collect([$text('from_warehouse_code')]) : $this->warehouseCodes($row);
        $remarks = array_filter([
            $text('delivery_address') === null ? null : 'Alamat kirim: '.$text('delivery_address'),
            $isTransfer ? $text('note') : null,
            $text('customer_po') === null ? null : 'PO customer: '.$text('customer_po'),
        ]);

        return [
            'doc_type' => $row['doc_type'],
            'doc_no' => $row['number'],
            'revision' => CarbonImmutable::parse($row['updated_at'])->getTimestamp(),
            'changed_at' => $row['updated_at'],
            'cancelled' => $row['status'] === 'CANCELLED',
            'receipt' => $isPurchase ? $this->receipt($row) : null,
            'needed_by' => $neededBy,
            'partner' => ['code' => $partner, 'name' => $partner, 'address' => $isPurchase ? null : $text('delivery_address')],
            'lines' => array_map(fn (mixed $line): mixed => ! is_array($line) ? $line : [
                'item_code' => $line['item_code'] ?? null,
                'description' => mb_substr((string) (($line['description'] ?? null) ?: ($line['item_code'] ?? '')), 0, 255),
                'qty' => $line['qty'] ?? null,
                'uom' => $line['unit'] ?? null,
            ], array_values($row['items'])),
            'warehouses' => $warehouses->all(),
            'pickups' => $row['doc_type'] === 'SO' ? $this->pickups($row) : null,
            'created_by' => $text('created_by'),
            'remarks' => $remarks === [] ? null : mb_substr(implode("\n", $remarks), 0, 2000),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{state: string, outstanding: list<string>}|null
     */
    private function receipt(array $row): ?array
    {
        $state = self::RECEIPTS[$row['status']] ?? null;
        if ($state === null) {
            return null;
        }
        $outstanding = $state !== ErpReceipt::PARTIAL ? [] : collect($row['items'])
            ->filter(fn (mixed $line) => is_array($line) && is_numeric($line['qty'] ?? null) && (float) $line['qty'] > (float) ($line['qty_received'] ?? 0))
            ->map(fn (array $line) => trim(mb_substr((string) (($line['description'] ?? null) ?: ($line['item_code'] ?? '')), 0, 120)
                .' '.round((float) $line['qty'] - (float) ($line['qty_received'] ?? 0), 3).' '.($line['unit'] ?? '')))->values()->all();

        return ['state' => $state, 'outstanding' => $outstanding];
    }

    /**
     * The usable rows of a master list. A required field the API no longer sends fails the list; a single row with an
     * empty or too long value is left out (the ERP allows records without a name or address).
     *
     * @param  array<string, string>  $rules
     * @return list<array<string, mixed>>
     *
     * @throws ErpAdapterException
     */
    private function records(string $path, array $rules): array
    {
        $required = array_keys(array_filter($rules, fn (string $rule) => str_starts_with($rule, 'required')));
        $rows = $this->rows($path, array_fill_keys(array_map(fn (string $field) => "data.*.{$field}", $required), 'present'), [], self::MASTER_MAX_PAGES);
        $usable = array_values(array_filter($rows, fn (array $row) => Validator::make($row, $rules)->passes()));
        if (count($usable) < count($rows)) {
            Log::warning('ERP master rows left out', ['path' => $path, 'rows' => count($rows) - count($usable)]);
        }

        return $usable;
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
    private function rows(string $path, array $rules, array $query = [], int $maxPages = self::MAX_PAGES): array
    {
        $rows = [];
        for ($page = 1, $last = 1; $page <= $last; $page++) {
            if ($page > $maxPages) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID, "{$path}: lebih dari ".$maxPages * self::PER_PAGE.' baris.');
            }
            $body = $this->page($path, $rules, $query + ['page' => $page, 'per_page' => self::PER_PAGE]);
            $last = (int) $body['meta']['last_page'];
            array_push($rows, ...array_values($body['data']));
        }

        return $rows;
    }

    /**
     * @param  array<string, string>  $rules
     * @param  array<string, mixed>  $query
     * @return array{data: array<array<string, mixed>>, meta: array<string, mixed>}
     *
     * @throws ErpAdapterException
     */
    private function page(string $path, array $rules, array $query): array
    {
        $body = $this->http->getJson($this->connection, $path, $query);
        $validator = Validator::make($body, ['data' => 'present|array|max:'.self::PER_PAGE, 'data.*' => 'array', 'meta.last_page' => 'required|integer|min:1'] + $rules);
        if ($validator->fails()) {
            $fields = array_unique(array_map(fn (string $key) => (string) preg_replace('/\.\d+(?=\.|$)/', '.*', $key), $validator->errors()->keys()));
            throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID, "{$path}: field tidak ada atau tidak sesuai: ".implode(', ', $fields));
        }

        return $body;
    }
}
