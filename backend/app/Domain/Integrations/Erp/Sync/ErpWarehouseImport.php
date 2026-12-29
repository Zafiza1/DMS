<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpWarehouseSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Links ERP warehouses to the location master through `erp_partner_code`. A person picks which ones; a warehouse with
 * the same name in DMS is linked, any other is created. What DMS already knows (address, coordinates, hours) is kept.
 */
class ErpWarehouseImport
{
    private const UNKNOWN = 'Belum diisi';

    public function __construct(private readonly ErpAdapterResolver $adapters) {}

    /**
     * @return Collection<int, array{warehouse: ErpWarehouse, status: string, location: ?Location}> status: linked, match (same name in DMS) or new
     *
     * @throws ErpAdapterException
     */
    public function preview(): Collection
    {
        $adapter = $this->adapters->make((string) config('erp.system'));
        if (! $adapter instanceof ErpWarehouseSource) {
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }

        return $this->compare($adapter->warehouses());
    }

    /**
     * @param  list<string>  $codes
     *
     * @throws ErpAdapterException
     */
    public function import(User $actor, array $codes): void
    {
        $chosen = $this->preview()->pluck('warehouse')->filter(fn (ErpWarehouse $w) => in_array($w->code, $codes, true));

        DB::transaction(function () use ($actor, $chosen): void {
            foreach ($chosen as $warehouse) {
                $this->link($warehouse, $actor);
            }
        });
    }

    /** @return string what it was: linked, match or new; `inactive` when a new one is not in use in the ERP and was left out */
    public function link(ErpWarehouse $warehouse, ?User $actor, bool $activeOnly = false): string
    {
        // Compared now, one by one: an earlier line may have created the match.
        $row = $this->compare([$warehouse])->first();
        if ($row['status'] === 'linked') {
            return 'linked';
        }
        if ($activeOnly && $row['status'] === 'new' && ! $warehouse->isActive) {
            return 'inactive';
        }
        $location = $row['location'] ?? new Location([
            'code' => FreeCode::for(Location::class, $warehouse->code, 'GUDANG'), 'name' => $warehouse->name, 'type' => LocationType::Warehouse->value,
            'address' => $warehouse->address ?? self::UNKNOWN, 'city' => self::UNKNOWN, 'region' => self::UNKNOWN, 'is_active' => $warehouse->isActive,
        ]);
        $before = $location->exists ? ['erp_partner_code' => $location->erp_partner_code] : null;
        if (! $location->exists) {
            $location->forceFill(['source' => 'master', 'created_by' => $actor?->id]);
        }
        $location->forceFill(['erp_partner_code' => $warehouse->code, 'updated_by' => $actor->id ?? $location->updated_by])->save();
        AuditLogger::record('erp.warehouse_linked', $location, $before, ['code' => $location->code, 'erp_partner_code' => $warehouse->code], $actor?->id);

        return $row['status'];
    }

    /**
     * @param  list<ErpWarehouse>  $warehouses
     * @return Collection<int, array{warehouse: ErpWarehouse, status: string, location: ?Location}>
     */
    private function compare(array $warehouses): Collection
    {
        $locations = Location::query()->where('type', LocationType::Warehouse->value)->orderBy('code')->get();
        $key = fn (string $name): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));

        return collect($warehouses)->sortBy('name', SORT_NATURAL)->values()->map(function (ErpWarehouse $warehouse) use ($locations, $key): array {
            $linked = $locations->firstWhere('erp_partner_code', $warehouse->code);
            $match = $linked ?? $locations->first(fn (Location $location) => $location->erp_partner_code === null && $key($location->name) === $key($warehouse->name));

            return ['warehouse' => $warehouse, 'location' => $match, 'status' => $linked !== null ? 'linked' : ($match !== null ? 'match' : 'new')];
        });
    }
}
