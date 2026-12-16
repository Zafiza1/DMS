<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Models\RoleChangeRequest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;
use Tests\Support\ProtectedRows;

/**
 * T-053 on top of T-046 (migration 027): `pending_credentials` refuses UPDATE by trigger but is consumed by DELETE, and
 * the consumption DELETE must run before any retention delete of its `role_change_requests` row (FK RESTRICT).
 */
#[Group('pgsql')]
class PendingCredentialsPgTest extends PgTestCase
{
    use DatabaseTransactions, ProtectedRows;

    /** @return array{0:string,1:array<string,string>} change id and the credential key */
    private function agedCredential(): array
    {
        $change = RoleChangeRequest::factory()->create(['created_at' => now()->subDays(200)]);
        $key = $this->protectedRow('pending_credentials');
        DB::table('pending_credentials')->where($key)->delete();
        DB::table('pending_credentials')->insert(['role_change_request_id' => $change->id, 'new_email' => 'aged@x.test',
            'password_hash' => 'hash', 'sets_password' => true, 'created_at' => now()]);

        return [$change->id, ['role_change_request_id' => $change->id]];
    }

    public function test_the_table_has_an_update_trigger_and_no_delete_or_truncate_trigger(): void
    {
        $names = array_column(DB::select("select tgname n from pg_trigger where not tgisinternal and tgrelid = 'pending_credentials'::regclass"), 'n');

        $this->assertSame(['dms_pending_credentials_update'], $names, 'consumption by DELETE must not meet dms_guard_delete (owner-only)');
    }

    #[Group('pg-owner')]

    public function test_update_is_refused_and_consumption_delete_works(): void
    {
        [, $key] = $this->agedCredential();

        $this->assertTriggerRefuses(fn () => DB::table('pending_credentials')->where($key)->update(['new_email' => 'other@x.test']), 'UPDATE pending_credentials');
        $this->assertSame(1, DB::table('pending_credentials')->where($key)->delete(), 'consumption DELETE passes without a retention horizon');
    }

    #[Group('pg-owner')]

    public function test_the_credential_is_consumed_before_a_retention_delete_of_its_request(): void
    {
        [$changeId, $key] = $this->agedCredential();
        DB::selectOne("select set_config('dms.retention_horizon', to_char((now() at time zone 'UTC') - interval '100 days', 'YYYY-MM-DD HH24:MI:SS'), true)");

        // wrong order: the RESTRICT FK refuses (and not the trigger: the request itself is old enough)
        try {
            DB::transaction(fn () => DB::table('role_change_requests')->where('id', $changeId)->delete());
            $this->fail('the request must not go while its credential exists');
        } catch (QueryException $e) {
            $this->assertSame('23503', $e->errorInfo[0] ?? null, $e->getMessage());
        }
        $this->assertTrue(DB::table('role_change_requests')->where('id', $changeId)->exists());

        // right order, as RoleChangeService::clearCredentials then the retention job
        $this->assertSame(1, DB::table('pending_credentials')->where($key)->delete());
        $this->assertSame(1, DB::table('role_change_requests')->where('id', $changeId)->delete());
    }
}
