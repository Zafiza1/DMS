<?php

namespace Tests\Feature\Auth;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;

/** T-051 / ST-64: idle limit through the real Sanctum guard (real Bearer tokens, time travel). */
class AccessTokenIdleTest extends AuthTokenTestCase
{
    private const DEVICE = '3f2b8c1e-5d4a-4e7b-9c10-2a6f8e1d9b01';

    public function test_idle_61_min_gives_401(): void
    {
        $token = $this->loginToken($this->userWithRole('dist_admin'));
        $this->me($token)->assertOk();
        $this->travel(61)->minutes();
        $this->me($token)->assertStatus(401);
    }

    public function test_idle_token_answers_with_the_unauthenticated_envelope(): void
    {
        $token = $this->loginToken($this->userWithRole('dist_admin'));
        $this->me($token)->assertOk();
        $this->travel(61)->minutes();

        $this->assertUnauthenticatedEnvelope($this->me($token));
    }

    public function test_revoked_token_answers_with_the_unauthenticated_envelope(): void
    {
        $token = $this->loginToken($this->userWithRole('dist_admin'));
        $this->me($token)->assertOk();
        PersonalAccessToken::query()->delete();

        $this->assertUnauthenticatedEnvelope($this->me($token));
    }

    /** T-058: expired, idle and revoked tokens use the standard envelope, not Laravel's {"message":"Unauthenticated."}. */
    private function assertUnauthenticatedEnvelope(TestResponse $response): void
    {
        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED')
            ->assertJsonPath('error.message', 'Sesi berakhir, silakan masuk lagi')
            ->assertJsonPath('error.correlationId', $response->headers->get('X-Correlation-Id'));
        $this->assertArrayNotHasKey('message', $response->json(), 'no top-level Laravel message');
        $this->assertNotEmpty($response->headers->get('X-Correlation-Id'));
    }

    public function test_idle_59_min_passes_and_refreshes(): void
    {
        $token = $this->loginToken($this->userWithRole('dist_admin'));
        $this->me($token)->assertOk();
        $before = $this->lastUsed($token);

        $this->travel(59)->minutes();
        $this->me($token)->assertOk();
        $this->assertNotSame($before, $this->lastUsed($token));

        // refreshed: another 59 min is fine although 118 min passed since login
        $this->travel(59)->minutes();
        $this->me($token)->assertOk();
    }

    public function test_never_used_token_idles_from_created_at(): void
    {
        $token = $this->loginToken($this->userWithRole('dist_admin'));
        $this->travel(61)->minutes();
        $this->me($token)->assertStatus(401);
    }

    public function test_manager_and_super_admin_31_min_idle_gives_401(): void
    {
        foreach (['manager', 'super_admin'] as $role) {
            $token = $this->loginToken($this->userWithRole($role));
            $this->me($token)->assertOk();
            $this->travel(29)->minutes();
            $this->me($token)->assertOk();
            $this->travel(31)->minutes();
            $this->me($token)->assertStatus(401);
            $this->travelBack();
        }
    }

    public function test_role_change_applies_to_next_request(): void
    {
        $user = $this->userWithRole('manager');
        $token = $this->loginToken($user);
        $this->me($token)->assertOk();
        $user->roles()->detach(Role::where('code', 'manager')->first());

        $this->travel(45)->minutes(); // 45 min: over the manager limit, under the normal one
        $this->me($token)->assertOk();
    }

    public function test_refused_request_does_not_refresh_last_used_at(): void
    {
        $token = $this->loginToken($this->userWithRole('dist_admin'));
        $this->me($token)->assertOk();
        $before = $this->lastUsed($token);

        $this->travel(61)->minutes();
        $this->me($token)->assertStatus(401);
        $this->assertSame($before, $this->lastUsed($token));
        $this->me($token)->assertStatus(401); // stays 401
        $this->assertSame($before, $this->lastUsed($token));
    }

    public function test_callback_runs_before_last_used_at_written(): void
    {
        // If last_used_at were written first, the callback would see "now" and a 61 min idle token would pass.
        $user = $this->userWithRole('dist_admin');
        $token = $this->insertToken($user, ['web'], now()->addHours(5), now()->subMinutes(61), now()->subHours(2));
        $this->me($token)->assertStatus(401);

        $ok = $this->insertToken($user, ['web'], now()->addHours(5), now()->subMinutes(59), now()->subHours(2));
        $this->me($ok)->assertOk();
    }

    /**
     * A field token as T-073 issues it: bound to a device, owned by an active crew member with a field role. `/auth/me`
     * enforces the binding for field tokens (`EnforceDeviceBinding:ifField`), so the device id travels with each call.
     */
    private function boundFieldToken(User $user, $expiresAt): string
    {
        CrewMember::factory()->create(['user_id' => $user->id, 'is_active' => true]);
        $token = $this->insertToken($user, ['field'], $expiresAt);
        DB::table('personal_access_tokens')->where('id', explode('|', $token)[0])->update(['device_id' => self::DEVICE]);

        return $token;
    }

    private function fieldMe(string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => 'Bearer '.$token, 'X-Device-Id' => self::DEVICE])->getJson('/api/v1/auth/me');
    }

    public function test_field_token_idle_20h_still_works(): void
    {
        $user = $this->userWithRole('driver');
        $token = $this->boundFieldToken($user, now()->addHours(24));
        $this->fieldMe($token)->assertOk();
        $this->travel(20)->hours();
        $this->fieldMe($token)->assertOk();
        $this->travel(5)->hours(); // past 24 h absolute
        $this->fieldMe($token)->assertStatus(401);
    }

    public function test_field_token_refused_after_24h(): void
    {
        $user = $this->userWithRole('driver');
        $token = $this->boundFieldToken($user, now()->addHours(24));
        $this->fieldMe($token)->assertOk();
        $this->travel(24)->hours();
        $this->travel(1)->minutes();
        $this->fieldMe($token)->assertStatus(401);
    }

    public function test_deactivated_user_tokens_refused(): void
    {
        $user = $this->userWithRole('dist_admin');
        $web = $this->loginToken($user);
        $driver = $this->userWithRole('driver');
        $field = $this->boundFieldToken($driver, now()->addHours(24));
        $this->me($web)->assertOk();
        $this->fieldMe($field)->assertOk();

        $user->forceFill(['is_active' => false])->save();
        $driver->forceFill(['is_active' => false])->save();

        $this->me($web)->assertStatus(401);
        $this->fieldMe($field)->assertStatus(401);
    }
}
