<?php

namespace Database\Seeders;

use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use Illuminate\Database\Seeder;

/**
 * The four loading warehouses of PT Surya Inti Gas (owner decision 2026-12-23), used until the WMS reports loading and stock.
 * Address and coordinates are unknown here and are completed in the Locations master; existing rows are never changed.
 */
class WarehouseSeeder extends Seeder
{
    public const OWNER = 'PT Surya Inti Gas';

    public const COUNT = 4;

    private const UNKNOWN = 'Belum diisi';

    public function run(): void
    {
        if (Location::query()->where('type', LocationType::Warehouse->value)->exists()) {
            return; // runs at every release: warehouses that were replaced by those of the ERP must not come back
        }
        for ($n = 1; $n <= self::COUNT; $n++) {
            Location::firstOrCreate(['code' => "GDG-{$n}"], [
                'name' => "Gudang {$n}",
                'company' => self::OWNER,
                'type' => LocationType::Warehouse->value,
                'address' => self::UNKNOWN, 'city' => self::UNKNOWN, 'region' => self::UNKNOWN,
                'is_active' => true,
            ]);
        }
    }
}
