<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** T-038: a real login through the API (no actingAs) creates a DB token that authenticates. */
class RealLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_creates_token_and_bearer_authenticates(): void
    {
        $user = User::factory()->create(['email' => 'real@dms.local']);

        $login = $this->postJson('/api/v1/auth/login', ['email' => 'real@dms.local', 'password' => 'password']);
        $login->assertOk()->assertJsonStructure(['token', 'user' => ['id']]);

        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count());

        $this->withHeader('Authorization', 'Bearer '.$login->json('token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }
}
