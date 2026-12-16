<?php

namespace Tests\Feature\Field\Assist;

use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Field\Events\FieldEventTestCase;

/** T-076 helpers: a Supervisor who did not build the plan, assist issue from the driver's device, assist-token calls. */
abstract class FieldAssistTestCase extends FieldEventTestCase
{
    protected User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->supervisor = $this->account(Role::SUPERVISOR, 'rina.sv@example.test');
    }

    protected function issueAssist(?User $supervisor = null, ?User $driver = null, string $deviceId = self::DEVICE, string $password = self::PASSWORD): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/v1/auth/field-assist', [
            'username' => ($supervisor ?? $this->supervisor)->email, 'password' => $password,
            'device_id' => $deviceId, 'previous_user_id' => ($driver ?? $this->driver)->id,
        ]);
    }

    protected function assistToken(): string
    {
        return $this->issueAssist()->assertCreated()->json('token');
    }

    /** @param  array<string, mixed>  $payload */
    protected function assistCall(string $token, string $path, array $payload, string $deviceId = self::DEVICE): TestResponse
    {
        return $this->api($token, 'POST', '/field/assist/'.$path, $deviceId, $payload);
    }

    /**
     * An event the driver recorded before the Supervisor took the phone, as the assist upload carries it.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function queued(string $type = 'checkin', array $payload = [], array $extra = []): array
    {
        return $this->ev($type, $payload, $extra + ['user_id' => $this->driver->id, 'client_at' => now()->subMinutes(5)->toIso8601String()]);
    }

    /** @param  list<array<string, mixed>>  $events */
    protected function upload(string $token, array $events, array $discards = []): TestResponse
    {
        return $this->assistCall($token, 'upload-queue', array_filter([
            'sentAt' => now()->toIso8601String(), 'events' => $events ?: null, 'discards' => $discards ?: null,
        ]));
    }
}
