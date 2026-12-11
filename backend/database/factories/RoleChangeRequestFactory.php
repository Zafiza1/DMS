<?php

namespace Database\Factories;

use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoleChangeRequest>
 */
class RoleChangeRequestFactory extends Factory
{
    protected $model = RoleChangeRequest::class;

    public function definition(): array
    {
        return [
            'target_user_id' => User::factory(),
            'requested_by' => User::factory(),
            'add_roles' => ['supervisor'],
            'remove_roles' => [],
            'change_type' => 'roles',
            'payload' => null,
            'reason' => fake()->sentence(4),
            'requires_confirmation' => false,
            'status' => 'pending',
            'expires_at' => now()->addHours(24),
        ];
    }

    /** A change touching super_admin or manager: needs a second Super Admin. */
    public function needsConfirmation(): static
    {
        return $this->state(fn () => ['requires_confirmation' => true, 'add_roles' => ['manager']]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => 'applied', 'decided_by' => User::factory(), 'decided_at' => now(),
        ]);
    }
}
