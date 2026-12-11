<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleBlock>
 */
class VehicleBlockFactory extends Factory
{
    protected $model = VehicleBlock::class;

    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'block_type' => 'maintenance',
            'starts_at' => now(),
            'ends_at' => null,
            'reason' => fake()->sentence(4),
            'origin' => 'manual',
        ];
    }

    public function downtime(): static
    {
        return $this->state(fn () => ['block_type' => 'downtime']);
    }

    public function cleared(string $note = 'Repaired and checked by workshop'): static
    {
        return $this->state(fn () => ['cleared_at' => now(), 'clear_note' => $note]);
    }
}
