<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Codes `1`, `2`, `3` are seeded by migration 011; the factory uses its own unique codes.
 *
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    protected $model = Shift::class;

    public function definition(): array
    {
        return [
            'code' => 'T'.fake()->unique()->numerify('####'),
            'label' => 'Test shift',
            'starts_at' => '08:00:00',
            'ends_at' => '16:00:00',
            'is_active' => true,
        ];
    }

    public function overnight(): static
    {
        return $this->state(fn () => ['starts_at' => '22:00:00', 'ends_at' => '06:00:00']);
    }
}
