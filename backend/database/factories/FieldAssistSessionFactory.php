<?php

namespace Database\Factories;

use App\Domain\Field\Models\FieldAssistSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FieldAssistSession>
 */
class FieldAssistSessionFactory extends Factory
{
    protected $model = FieldAssistSession::class;

    public function definition(): array
    {
        $issued = now()->startOfSecond();

        return [
            'device_id' => (string) Str::uuid(),
            'supervisor_user_id' => User::factory(),
            'driver_user_id' => User::factory(),
            'issued_at' => $issued,
            'expires_at' => $issued->copy()->addMinutes(FieldAssistSession::MAX_MINUTES),
        ];
    }
}
