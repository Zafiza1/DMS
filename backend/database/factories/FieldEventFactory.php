<?php

namespace Database\Factories;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FieldEvent>
 */
class FieldEventFactory extends Factory
{
    protected $model = FieldEvent::class;

    public function definition(): array
    {
        $payload = ['note' => fake()->sentence(3)];

        return [
            'user_id' => User::factory(),
            'client_event_id' => (string) Str::uuid(),
            'trip_id' => Trip::factory(),
            'type' => 'trip.start',
            'plan_version' => 1,
            'payload' => $payload,
            'payload_hash' => hash('sha256', json_encode($payload)),
            'status' => 'accepted',
            'client_at' => now()->subMinute(),
            'received_at' => now(),
        ];
    }

    public function rejected(string $code = 'PLAN_VERSION_STALE'): static
    {
        return $this->state(fn () => ['status' => 'rejected', 'code' => $code, 'message' => 'Ditolak.']);
    }

    public function blocked(string $code = 'TRIP_NOT_STARTED'): static
    {
        return $this->state(fn () => ['status' => 'blocked', 'code' => $code, 'message' => 'Diblokir.']);
    }
}
