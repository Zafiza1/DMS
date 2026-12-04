<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    protected $model = Trip::class;

    public function definition(): array
    {
        return [
            'code' => 'TRIP-'.fake()->unique()->numerify('9####'),
            'plan_id' => DistributionPlan::factory(),
            'vehicle_id' => Vehicle::factory(),
            'status' => 'draft',
            'trip_date' => now()->addDay()->toDateString(),
            'shift' => 'pagi',
            'scheduled_depart_at' => now()->addDay()->setTime(7, 0),
        ];
    }
}
