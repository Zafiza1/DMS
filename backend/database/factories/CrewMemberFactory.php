<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrewMember>
 */
class CrewMemberFactory extends Factory
{
    protected $model = CrewMember::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => 'driver',
            'phone' => fake()->numerify('08##########'),
            'license_no' => fake()->numerify('SIM-B1-########'),
            'is_active' => true,
        ];
    }

    public function helper(): static
    {
        return $this->state(fn () => ['role' => 'helper', 'license_no' => null]);
    }
}
