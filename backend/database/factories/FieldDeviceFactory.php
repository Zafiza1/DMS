<?php

namespace Database\Factories;

use App\Domain\Field\Models\FieldDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FieldDevice>
 */
class FieldDeviceFactory extends Factory
{
    protected $model = FieldDevice::class;

    public function definition(): array
    {
        return [
            'device_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'device_name' => 'Perangkat uji',
            'first_seen_at' => now()->subDay(),
            'last_seen_at' => now(),
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn () => ['revoked_at' => now(), 'revoked_by' => User::factory(), 'revoke_reason' => 'Hilang']);
    }
}
