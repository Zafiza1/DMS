<?php

namespace Database\Factories;

use App\Domain\Locations\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'code' => 'LOC-'.fake()->unique()->numerify('######'),
            'name' => fake()->company(),
            'type' => 'customer',
            'address' => fake()->streetAddress(),
            'city' => 'Jakarta',
            'region' => 'DKI Jakarta',
            'is_active' => true,
            'source' => 'master',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function warehouse(): static
    {
        return $this->state(fn () => ['type' => 'warehouse']);
    }

    public function withCoordinates(float $latitude = -6.2088, float $longitude = 106.8456): static
    {
        return $this->state(fn () => ['latitude' => $latitude, 'longitude' => $longitude]);
    }

    public function erpMapped(?string $partnerCode = null): static
    {
        return $this->state(fn () => ['erp_partner_code' => $partnerCode ?? 'ERP-'.fake()->unique()->numerify('######')]);
    }
}
