<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrewLeave>
 */
class CrewLeaveFactory extends Factory
{
    protected $model = CrewLeave::class;

    public function definition(): array
    {
        return [
            'crew_member_id' => CrewMember::factory(),
            'from_date' => '2026-12-14',
            'to_date' => '2026-12-16',
            'reason' => 'annual',
        ];
    }
}
