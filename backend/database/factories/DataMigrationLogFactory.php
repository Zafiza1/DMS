<?php

namespace Database\Factories;

use App\Domain\Locations\Models\DataMigrationLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DataMigrationLog>
 */
class DataMigrationLogFactory extends Factory
{
    protected $model = DataMigrationLog::class;

    public function definition(): array
    {
        return [
            'migration' => '013_locations_from_request_stops',
            'entity_type' => 'request_location',
            'entity_id' => (string) Str::uuid(),
            'field' => 'location_id',
            'old_value' => null,
            'new_value' => ['location_id' => (string) Str::uuid()],
            'migrated_at' => now(),
        ];
    }

    public function rolledBack(): static
    {
        return $this->state(fn () => ['rolled_back_at' => now()]);
    }
}
