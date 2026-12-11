<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** T-038: dms:revoke-all-tokens. */
class RevokeAllTokensTest extends TestCase
{
    use RefreshDatabase;

    private function insertToken(string $userId): void
    {
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => 'user', 'tokenable_id' => $userId, 'name' => 'x',
            'token' => Str::random(64), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function insertSession(?string $userId): void
    {
        DB::table('sessions')->insert([
            'id' => Str::random(40), 'user_id' => $userId, 'payload' => 'x', 'last_activity' => time(),
        ]);
    }

    public function test_deletes_and_audits_counts_and_operator(): void
    {
        $user = User::factory()->create();
        $this->insertToken($user->id);
        $this->insertToken($user->id);
        $this->insertSession($user->id);

        $this->artisan('dms:revoke-all-tokens', ['--force' => true, '--reason' => 'rotation'])->assertSuccessful();

        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->assertSame(0, DB::table('sessions')->count());
        $log = AuditLog::where('action', 'auth.revoke_all_tokens')->sole();
        $this->assertSame(2, $log->after['tokens_deleted']);
        $this->assertSame(1, $log->after['sessions_deleted']);
        foreach (['operator', 'host', 'forced', 'reason'] as $key) {
            $this->assertArrayHasKey($key, $log->after);
        }
        $this->assertTrue($log->after['forced']);
        $this->assertNotSame('', (string) $log->after['operator']);
        $this->assertNotSame('', (string) $log->after['host']);
        $this->assertSame('rotation', $log->after['reason']);

        // idempotent
        $this->artisan('dms:revoke-all-tokens', ['--force' => true])->assertSuccessful();
        $this->assertSame(2, AuditLog::where('action', 'auth.revoke_all_tokens')->count());
    }

    public function test_needs_confirmation(): void
    {
        $this->insertToken(User::factory()->create()->id);

        $this->artisan('dms:revoke-all-tokens')->expectsConfirmation(
            'This logs out every user: all tokens and sessions will be deleted. Continue?', 'no'
        )->assertFailed();
        $this->assertSame(1, DB::table('personal_access_tokens')->count());
        $this->assertSame(0, AuditLog::where('action', 'auth.revoke_all_tokens')->count());
    }
}
