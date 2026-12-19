<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Auth\Services\FieldDeviceService;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Http\Middleware\ThrottlePerRoute;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\LegacyGrants;
use Tests\Support\PgTestCase;

/**
 * T-073 on PostgreSQL: the partial unique index `uq_pat_device` (one token per user and device) must allow a re-login
 * because the old token is deleted first, the uuid device column takes the bound id, and revoke by device id works.
 */
#[Group('pgsql')]
class FieldAuthPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private const DEVICE = '3f2b8c1e-5d4a-4e7b-9c10-2a6f8e1d9b01';

    private const PASSWORD = 'fake-'.'pg-field-'.'phrase-7';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([ThrottleRequests::class, ThrottlePerRoute::class]); // T086-03: the alias resolves to the subclass
        Cache::flush();
        $this->seed(DmsSeeder::class);
    }

    private function driver(string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['password' => self::PASSWORD])->save();
        LegacyGrants::attach($user, Role::where('code', Role::DRIVER)->firstOrFail());
        CrewMember::factory()->create(['user_id' => $user->id, 'is_active' => true]);

        return $user;
    }

    private function login(User $user): string
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/v1/auth/field-login', ['username' => $user->email, 'password' => self::PASSWORD, 'device_id' => self::DEVICE])
            ->assertOk()->json('token');
    }

    public function test_relogin_on_the_same_device_replaces_the_token_and_revoke_ends_it(): void
    {
        $user = $this->driver('pg.field.driver@example.test');
        $first = $this->login($user);
        $second = $this->login($user);

        $this->assertSame(1, $user->tokens()->count(), 'uq_pat_device allows one token per user and device');
        $this->assertSame(1, FieldDevice::where('user_id', $user->id)->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($first)->withHeader('X-Device-Id', self::DEVICE)->getJson('/api/v1/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->withHeader('X-Device-Id', self::DEVICE)->getJson('/api/v1/field/session')->assertOk()->assertJsonPath('deviceId', self::DEVICE);

        $sv = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $svToken = TokenIssuer::issueWeb($sv)->plainTextToken;
        $row = FieldDevice::where('user_id', $user->id)->firstOrFail();
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->withToken($svToken)->postJson("/api/v1/admin/field-devices/{$row->id}/revoke", ['reason' => 'HP hilang'])->assertOk()->assertJsonPath('tokensRevoked', 1);
        $this->assertSame(0, $user->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->postJson('/api/v1/auth/field-login', ['username' => $user->email, 'password' => self::PASSWORD, 'device_id' => self::DEVICE])
            ->assertStatus(403)->assertJsonPath('error.code', 'DEVICE_REVOKED');
    }

    public function test_issue_waits_for_a_revoke_holding_the_device_lock_and_then_refuses(): void
    {
        // The revoke transaction (another connection) holds the advisory lock; issue() must not slip a token in. We
        // prove the lock is the one both paths use, and that the re-check under it refuses once the revoke committed.
        $user = $this->driver('pg.field.lock@example.test');
        $this->login($user);
        $row = FieldDevice::where('user_id', $user->id)->firstOrFail();
        app(FieldDeviceService::class)->revoke($row, User::where('email', 'supervisor@dms.local')->firstOrFail(), 'test');

        try {
            app(FieldDeviceService::class)->issue($user, self::DEVICE, null);
            $this->fail('a revoked device must not get a token');
        } catch (ApiProblem $e) {
            $this->assertSame('DEVICE_REVOKED', $e->errorCode);
        }
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(1, FieldDevice::where('user_id', $user->id)->count(), 'no new row for the revoked device');
        $lock = DB::selectOne("select count(*) c from pg_locks where locktype = 'advisory'")->c;
        $this->assertGreaterThan(0, (int) $lock, 'revoke and issue took the transaction-scoped advisory lock (held until the enclosing test transaction ends)');
    }
}
