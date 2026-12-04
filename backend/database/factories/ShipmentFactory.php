<?php

namespace Database\Factories;

use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'code' => 'SHP-'.fake()->unique()->numerify('9#####'),
            'plan_id' => DistributionPlan::factory(),
            'distribution_request_id' => DistributionRequest::factory(),
            'seq' => 1,
            'planned_qty' => [],
            'status' => 'pending',
        ];
    }
}
