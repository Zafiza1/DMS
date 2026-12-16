<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'plate_no' => strtoupper(fake()->unique()->bothify('B #### ???')),
            'type' => 'box_truck',
            'ownership' => 'own',
            'capacity_weight_kg' => 2000,
            'capacity_volume_m3' => 12,
            'capacity_deck_area_m2' => 20,
            'equipment' => ['strap'],
            'eligible_cargo' => ['general', 'fragile'],
            'status' => 'available',
        ];
    }

    /** Vehicle certified for pressurized and liquid gas cylinders. */
    public function gasCertified(): static
    {
        return $this->state(fn () => [
            'type' => 'cylinder_truck',
            'equipment' => ['cylinder_rack', 'strap', 'fire_extinguisher'],
            'eligible_cargo' => ['general', 'pressurized_gas', 'liquid_gas'],
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => 'maintenance'])->afterCreating(
            fn (Vehicle $v) => VehicleBlock::factory()->create(['vehicle_id' => $v->id, 'starts_at' => now()->subYears(10)]),
        );
    }

    /** Vehicle in downtime: the status plus the open `vehicle_blocks` row that planning reads. */
    public function downtime(): static
    {
        return $this->state(fn () => ['status' => 'downtime'])->afterCreating(
            fn (Vehicle $v) => VehicleBlock::factory()->downtime()->create(['vehicle_id' => $v->id, 'starts_at' => now()->subYears(10)]),
        );
    }
}
