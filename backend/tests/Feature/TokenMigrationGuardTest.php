<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-038: migration 018a guard and dms:revoke-all-tokens. */
#[Group('pg-owner')]
class TokenMigrationGuardTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php');
    }

    private function insertToken(string $userId, ?string $deviceId = null, ?string $expires = null): void
    {
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => 'user', 'tokenable_id' => $userId, 'name' => 'x',
            'token' => Str::random(64), 'device_id' => $deviceId, 'expires_at' => $expires,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function insertSession(?string $userId): void
    {
        DB::table('sessions')->insert([
            'id' => Str::random(40), 'user_id' => $userId, 'payload' => 'x', 'last_activity' => time(),
        ]);
    }

    public function test_schema_after_018a(): void
    {
        $this->assertTrue(Schema::hasColumn('personal_access_tokens', 'device_id'));
        $user = User::factory()->create();
        $this->insertToken($user->id);
        $this->insertSession($user->id);
        $this->assertSame(1, DB::table('personal_access_tokens')->count());
        $this->assertSame(1, DB::table('sessions')->count());
    }

    public function test_one_token_per_user_device(): void
    {
        $user = User::factory()->create();
        $device = (string) Str::uuid();
        $this->insertToken($user->id, $device, now()->addDay()->toDateTimeString());

        $this->expectException(QueryException::class);
        $this->insertToken($user->id, $device, now()->addDay()->toDateTimeString());
    }

    public function test_tokens_without_device_are_not_limited(): void
    {
        $user = User::factory()->create();
        $this->insertToken($user->id);
        $this->insertToken($user->id);
        $this->assertSame(2, DB::table('personal_access_tokens')->count());
    }

    public function test_migration_refuses_when_tokens_exist(): void
    {
        $this->insertToken(User::factory()->create()->id);

        try {
            $this->migration()->up();
            $this->fail('018a must refuse on a non-empty personal_access_tokens');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('dms:revoke-all-tokens', $e->getMessage());
        }
        $this->assertSame(1, DB::table('personal_access_tokens')->count());
    }

    public function test_migration_refuses_when_sessions_exist(): void
    {
        $this->insertSession(null);

        $this->expectException(\RuntimeException::class);
        $this->migration()->up();
    }

    public function test_down_only_when_empty(): void
    {
        $this->insertToken(User::factory()->create()->id);

        $this->expectException(\RuntimeException::class);
        $this->migration()->down();
    }

    public function test_down_then_up_on_empty_tables(): void
    {
        $migration = $this->migration();
        $migration->down();
        $this->assertFalse(Schema::hasColumn('personal_access_tokens', 'device_id'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('personal_access_tokens', 'device_id'));
    }
}
