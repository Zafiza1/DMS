<?php

namespace Database\Factories;

use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripAssignmentHistory>
 */
class TripAssignmentHistoryFactory extends Factory
{
    protected $model = TripAssignmentHistory::class;

    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'crew_member_id' => CrewMember::factory(),
            'user_id' => User::factory(),
            'role' => 'driver',
            'assigned_at' => now()->subDay(),
        ];
    }

    public function removed(int $planVersion = 2): static
    {
        return $this->state(fn () => ['removed_at' => now(), 'removed_in_plan_version' => $planVersion]);
    }
}
