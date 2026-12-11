<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Planning\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripReadinessWarning>
 */
class TripReadinessWarningFactory extends Factory
{
    protected $model = TripReadinessWarning::class;

    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'resource_type' => 'vehicle',
            'resource_id' => fake()->uuid(),
            'code' => 'VEHICLE_DOCUMENT_EXPIRED',
            'document' => 'kir',
            'expires_on' => '2026-12-13',
            'raised_at' => now(),
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn () => ['resolved_at' => now()]);
    }
}
