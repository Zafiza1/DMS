<?php

namespace Database\Factories;

use App\Domain\Planning\Models\DistributionPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionPlan>
 */
class DistributionPlanFactory extends Factory
{
    protected $model = DistributionPlan::class;

    public function definition(): array
    {
        return [
            'code' => 'DP-'.fake()->unique()->numerify('9#####'),
            'status' => 'draft',
            'version' => 1,
            'created_by' => User::factory(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => 'active', 'approved_by' => User::factory(), 'approved_at' => now()]);
    }
}
