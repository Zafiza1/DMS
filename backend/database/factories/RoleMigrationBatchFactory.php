<?php

namespace Database\Factories;

use App\Domain\Identity\Models\RoleMigrationBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleMigrationBatch>
 */
class RoleMigrationBatchFactory extends Factory
{
    protected $model = RoleMigrationBatch::class;

    public function definition(): array
    {
        return [
            'label' => 'cr-0001-cutover-'.fake()->unique()->numerify('####'),
            'taken_at' => now(),
            'status' => 'taken',
        ];
    }

    public function signedOff(): static
    {
        return $this->state(fn () => [
            'signed_off_by_manager' => User::factory(),
            'signed_off_by_super_admin' => User::factory(),
            'signed_off_at' => now(),
        ]);
    }

    public function applied(): static
    {
        return $this->signedOff()->state(fn () => ['status' => 'applied', 'applied_at' => now()]);
    }
}
