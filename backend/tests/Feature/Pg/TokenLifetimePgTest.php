<?php

namespace Tests\Feature\Pg;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-051 on PostgreSQL: real login, expiry, idle limit and fail-closed null expiry on uuid owners. */
#[Group('pgsql')]
class TokenLifetimePgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function me(string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me');
    }

    public function test_login_sets_expiry_and_idle_limit_applies(): void
    {
        $user = User::factory()->create(['email' => 'pg.idle@dms.local']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'pg.idle@dms.local', 'password' => 'password'])
            ->assertOk()->json('token');

        $this->assertNotNull(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->value('expires_at'));
        $this->me($token)->assertOk();
        $this->travel(59)->minutes();
        $this->me($token)->assertOk();
        $this->travel(61)->minutes();
        $this->me($token)->assertStatus(401);
    }

    public function test_null_expiry_refused_on_postgres(): void
    {
        $user = User::factory()->create();
        $plain = bin2hex(random_bytes(20));
        $id = DB::table('personal_access_tokens')->insertGetId([
            'tokenable_type' => $user->getMorphClass(), 'tokenable_id' => $user->id, 'name' => 'legacy', 'token' => hash('sha256', $plain),
            'abilities' => json_encode(['*']), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->me($id.'|'.$plain)->assertStatus(401);
    }

    public function test_deactivated_user_refused_on_postgres(): void
    {
        $user = User::factory()->create(['email' => 'pg.off@dms.local']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'pg.off@dms.local', 'password' => 'password'])
            ->assertOk()->json('token');
        $this->me($token)->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->me($token)->assertStatus(401);
    }
}
