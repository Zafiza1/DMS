<?php

namespace Tests\Feature\Field\Auth;

use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Auth\LoginTestCase;

/** T-073 helpers: a driver with a crew record, field login from a device, real Bearer calls (never actingAs). */
abstract class FieldAuthTestCase extends LoginTestCase
{
    protected const DEVICE = '3f2b8c1e-5d4a-4e7b-9c10-2a6f8e1d9b01';

    protected const OTHER_DEVICE = '9a1c7d52-0b3e-4f68-8d24-6e5b3a7c4f02';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class); // roles and their permissions (admin:field-devices)
    }

    /** A user holding a field role and an active crew record (the only kind that may field-login). */
    protected function driver(string $role = Role::DRIVER, string $email = 'budi.driver@example.test'): User
    {
        $user = $this->account($role, $email);
        CrewMember::factory()->create(['user_id' => $user->id, 'is_active' => true]);

        return $user;
    }

    protected function fieldLogin(string $username, string $password = self::PASSWORD, ?string $deviceId = self::DEVICE, array $extra = [], array $headers = [], string $ip = self::IP): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/v1/auth/field-login', [
            'username' => $username, 'password' => $password, 'device_id' => $deviceId, 'device_name' => 'HP Budi',
        ] + $extra, $headers);
    }

    /** Field login that must succeed; returns the plain-text token. */
    protected function fieldToken(User $user, string $deviceId = self::DEVICE): string
    {
        $res = $this->fieldLogin($user->email, self::PASSWORD, $deviceId);
        $res->assertOk();

        return $res->json('token');
    }

    protected function api(string $token, string $method, string $uri, ?string $deviceId = self::DEVICE, array $payload = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $headers = ['Authorization' => 'Bearer '.$token] + ($deviceId !== null ? ['X-Device-Id' => $deviceId] : []);

        return $this->json($method, '/api/v1'.$uri, $payload, $headers);
    }

    protected function webToken(string $role = Role::SUPERVISOR, string $email = 'sari.sv@example.test'): array
    {
        $user = $this->account($role, $email);

        return [$user, TokenIssuer::issueWeb($user)->plainTextToken];
    }

    protected function deviceRow(User $user, string $deviceId = self::DEVICE): FieldDevice
    {
        return FieldDevice::where('user_id', $user->id)->where('device_id', $deviceId)->firstOrFail();
    }

    protected static function uuid(): string
    {
        return (string) Str::uuid();
    }
}
