<?php

namespace Database\Seeders;

use App\Domain\Fleet\Crew\Services\CrewEmployeeLink;
use App\Domain\Fleet\Enums\VehicleBlockOrigin;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use Illuminate\Database\Seeder;

/** Synthetic fleet for development (APR-0005 D-06) — real data is entered via the Fleet screens. */
class FleetSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            ['plate_no' => 'B 9101 DMS', 'type' => 'cylinder_truck', 'ownership' => 'own', 'capacity_weight_kg' => 4000, 'capacity_volume_m3' => 18, 'capacity_deck_area_m2' => 14,
                'equipment' => ['cylinder_rack', 'strap', 'fire_extinguisher'], 'eligible_cargo' => ['general', 'pressurized_gas', 'liquid_gas']],
            ['plate_no' => 'B 9102 DMS', 'type' => 'cylinder_truck', 'ownership' => 'own', 'capacity_weight_kg' => 2500, 'capacity_volume_m3' => 12, 'capacity_deck_area_m2' => 10,
                'equipment' => ['cylinder_rack', 'strap', 'fire_extinguisher'], 'eligible_cargo' => ['general', 'pressurized_gas']],
            ['plate_no' => 'B 9103 DMS', 'type' => 'box_truck', 'ownership' => 'own', 'capacity_weight_kg' => 2000, 'capacity_volume_m3' => 14, 'capacity_deck_area_m2' => 12,
                'equipment' => ['tailgate', 'strap'], 'eligible_cargo' => ['general', 'fragile']],
            ['plate_no' => 'B 9104 DMS', 'type' => 'pickup', 'ownership' => 'rental', 'capacity_weight_kg' => 1000, 'capacity_volume_m3' => 4, 'capacity_deck_area_m2' => 5,
                'equipment' => ['strap'], 'eligible_cargo' => ['general', 'fragile']],
            ['plate_no' => 'B 9105 DMS', 'type' => 'wingbox', 'ownership' => 'vendor', 'capacity_weight_kg' => 8000, 'capacity_volume_m3' => 40, 'capacity_deck_area_m2' => 20,
                'equipment' => ['strap'], 'eligible_cargo' => ['general', 'fragile', 'hazardous'], 'status' => 'maintenance'],
        ];

        foreach ($vehicles as $vehicle) {
            $model = Vehicle::firstOrCreate(['plate_no' => $vehicle['plate_no']], $vehicle);
            // Planning eligibility reads `vehicle_blocks`, not the status (T-064): a maintenance vehicle needs its open block.
            if ($model->status === VehicleStatus::Maintenance && ! $model->blocks()->active()->exists()) {
                $block = new VehicleBlock(['vehicle_id' => $model->id, 'block_type' => 'maintenance', 'starts_at' => now()->subDay()->startOfDay(), 'reason' => 'Seeded maintenance']);
                $block->origin = VehicleBlockOrigin::Manual;
                $block->save();
            }
        }

        $crew = [
            // A driver needs a SIM class (CrewMemberRequest), else the seeded record cannot be edited in the form.
            ['name' => 'Driver Satu', 'role' => 'driver', 'license_no' => 'SIM-B2-0001', 'license_class' => 'B2'],
            ['name' => 'Driver Dua', 'role' => 'driver', 'license_no' => 'SIM-B2-0002', 'license_class' => 'B2'],
            ['name' => 'Driver Tiga', 'role' => 'driver', 'license_no' => 'SIM-B1-0003', 'license_class' => 'B1'],
            ['name' => 'Driver Vendor', 'role' => 'driver', 'license_no' => 'SIM-B2-0004', 'license_class' => 'B2'],
            ['name' => 'Helper Satu', 'role' => 'helper'],
            ['name' => 'Helper Dua', 'role' => 'helper'],
            ['name' => 'Helper Tiga', 'role' => 'helper'],
            ['name' => 'Crew Bongkar', 'role' => 'crew', 'is_active' => false],
        ];

        foreach ($crew as $member) {
            // Synthetic names are unique within this seed and serve as its idempotency key.
            app(CrewEmployeeLink::class)->ensure(CrewMember::firstOrCreate(['name' => $member['name']], $member));
        }
    }
}
