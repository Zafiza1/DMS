<?php

namespace Database\Factories;

use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FieldEventDiscard>
 */
class FieldEventDiscardFactory extends Factory
{
    protected $model = FieldEventDiscard::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'client_event_id' => (string) Str::uuid(),
            'trip_id' => Trip::factory(),
            'event_type' => 'stop.arrive',
            'client_at' => now()->subMinutes(5),
            'reason_code' => 'SALAH_INPUT',
            'summary' => 'Tiba di stop (dibatalkan)',
            'received_at' => now(),
        ];
    }
}
