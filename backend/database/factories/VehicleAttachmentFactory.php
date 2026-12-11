<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VehicleAttachment>
 */
class VehicleAttachmentFactory extends Factory
{
    protected $model = VehicleAttachment::class;

    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'kind' => 'photo',
            'file_path' => 'vehicles/'.fake()->uuid().'.jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => fake()->numberBetween(10_000, 2_000_000),
            'original_name' => 'photo.jpg',
        ];
    }
}
