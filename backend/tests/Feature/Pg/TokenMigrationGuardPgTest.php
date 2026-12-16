<?php

namespace Tests\Feature\Pg;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-038: migration 018a guard on PostgreSQL (lock, refusal, down/up round trip). */
#[Group('pgsql')]
#[Group('pg-owner')]
class TokenMigrationGuardPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php');
    }

    private function type(string $table, string $column): string
    {
        return DB::selectOne(
            "select data_type from information_schema.columns where table_schema = 'public' and table_name = ? and column_name = ?",
            [$table, $column]
        )->data_type;
    }

    public function test_migration_refuses_when_tokens_exist(): void
    {
        $user = User::factory()->create();
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => 'user', 'tokenable_id' => $user->id, 'name' => 'x',
            'token' => Str::random(64), 'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            $this->migration()->up();
            $this->fail('018a must refuse on a non-empty personal_access_tokens');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('dms:revoke-all-tokens', $e->getMessage());
        }
        $this->assertSame('uuid', $this->type('personal_access_tokens', 'tokenable_id'));
    }

    public function test_migration_refuses_when_sessions_exist_and_down_refuses(): void
    {
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => null, 'payload' => 'x', 'last_activity' => time()]);

        foreach (['up', 'down'] as $direction) {
            try {
                $this->migration()->{$direction}();
                $this->fail("018a $direction must refuse on a non-empty sessions table");
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('refused', $e->getMessage());
            }
        }
        $this->assertSame('uuid', $this->type('sessions', 'user_id'));
    }

    public function test_down_then_up_round_trip(): void
    {
        $migration = $this->migration();
        $migration->down();
        $this->assertSame('bigint', $this->type('personal_access_tokens', 'tokenable_id'));
        $this->assertSame('bigint', $this->type('sessions', 'user_id'));
        $this->assertFalse(Schema::hasColumn('personal_access_tokens', 'device_id'));

        $migration->up();
        $this->assertSame('uuid', $this->type('personal_access_tokens', 'tokenable_id'));
        $this->assertSame('uuid', $this->type('sessions', 'user_id'));
        $this->assertTrue(Schema::hasColumn('personal_access_tokens', 'device_id'));
    }
}
