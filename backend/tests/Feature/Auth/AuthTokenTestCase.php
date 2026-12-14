<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\LegacyGrants;
use Tests\TestCase;

/** Shared helpers: real Bearer tokens through the real Sanctum guard, never actingAs. */
abstract class AuthTokenTestCase extends TestCase
{
    use RefreshDatabase;

    protected function userWithRole(?string $role): User
    {
        $user = User::factory()->create();
        if ($role !== null) {
            LegacyGrants::attach($user, Role::firstOrCreate(['code' => $role], ['name' => $role]));
        }

        return $user;
    }

    protected function loginToken(User $user): string
    {
        $res = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password']);
        $res->assertOk();

        return $res->json('token');
    }

    /** GET /auth/me with a Bearer token; the guard caches the user inside one test app, so reset it. */
    protected function me(string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me');
    }

    protected function insertToken(User $user, ?array $abilities, $expiresAt, $lastUsedAt = null, $createdAt = null): string
    {
        $plain = Str::random(40);
        $id = DB::table('personal_access_tokens')->insertGetId([
            'tokenable_type' => $user->getMorphClass(), 'tokenable_id' => $user->id, 'name' => 't',
            'token' => hash('sha256', $plain), 'abilities' => $abilities === null ? null : json_encode($abilities),
            'expires_at' => $expiresAt, 'last_used_at' => $lastUsedAt,
            'created_at' => $createdAt ?? now(), 'updated_at' => now(),
        ]);

        return $id.'|'.$plain;
    }

    protected function lastUsed(string $token): ?string
    {
        return DB::table('personal_access_tokens')->where('id', explode('|', $token)[0])->value('last_used_at');
    }
}
