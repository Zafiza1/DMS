<?php

namespace Database\Factories;

use App\Domain\Fleet\Models\AppSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppSetting>
 */
class AppSettingFactory extends Factory
{
    protected $model = AppSetting::class;

    public function definition(): array
    {
        return [
            'key' => 'test_'.fake()->unique()->numerify('########'),
            'value' => 1,
        ];
    }
}
