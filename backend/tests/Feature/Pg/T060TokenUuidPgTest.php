<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Auth\TokenIssuer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-060 (independent QA, T-038): tokens with a UUID owner. SQLite stores every id as text and accepts anything in a
 * "bigint" morph column, so the Sanctum bigint defect (SQLSTATE 22P02 on insert) is invisible there: only PostgreSQL
 * can prove create, read and authenticate with a UUID owner.
 */
#[Group('pgsql')]
class T060TokenUuidPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function type(string $table, string $column): string
    {
        return DB::selectOne(
            "select data_type from information_schema.columns where table_schema = 'public' and table_name = ? and column_name = ?",
            [$table, $column]
        )->data_type;
    }

    public function test_every_token_owner_column_is_uuid_in_the_catalog(): void
    {
        $this->assertSame('uuid', $this->type('personal_access_tokens', 'tokenable_id'));
        $this->assertSame('uuid', $this->type('personal_access_tokens', 'device_id'));
        $this->assertSame('uuid', $this->type('sessions', 'user_id'));
        $this->assertSame('uuid', $this->type('users', 'id'));
    }

    public function test_create_read_and_authenticate_with_a_uuid_owner(): void
    {
        $user = User::factory()->create();
        $this->assertTrue(Str::isUuid($user->id));

        $new = TokenIssuer::issueWeb($user, 't060');
        $this->assertSame($user->id, DB::table('personal_access_tokens')->where('id', $new->accessToken->id)->value('tokenable_id'));

        $found = PersonalAccessToken::findToken($new->plainTextToken);
        $this->assertNotNull($found, 'token read back by its plain text');
        $this->assertInstanceOf(User::class, $found->tokenable);
        $this->assertSame($user->id, $found->tokenable->id);

        $this->withHeader('Authorization', 'Bearer '.$new->plainTextToken)
            ->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_an_expired_token_does_not_authenticate_and_a_wrong_one_neither(): void
    {
        $user = User::factory()->create();
        $new = TokenIssuer::issueWeb($user, 't060');
        DB::table('personal_access_tokens')->where('id', $new->accessToken->id)->update(['expires_at' => now()->subMinute()]);

        $this->withHeader('Authorization', 'Bearer '.$new->plainTextToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer 1|'.Str::random(40))->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_a_non_uuid_owner_is_rejected_by_postgres_itself(): void
    {
        foreach (['12345', 'not-a-uuid'] as $bad) {
            DB::beginTransaction();
            try {
                DB::table('personal_access_tokens')->insert([
                    'tokenable_type' => 'user', 'tokenable_id' => $bad, 'name' => 'x', 'token' => Str::random(64),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->fail("owner '{$bad}' must be rejected");
            } catch (QueryException $e) {
                $this->assertSame('22P02', $e->errorInfo[0] ?? null);
            } finally {
                DB::rollBack();
            }
        }
    }

    public function test_dms_app_can_create_read_and_delete_a_token_row_with_a_uuid_owner(): void
    {
        $owner = (string) Str::uuid();
        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->table('personal_access_tokens')->insert([
                'tokenable_type' => 'user', 'tokenable_id' => $owner, 'name' => 't060', 'token' => hash('sha256', 't060'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->assertSame(1, $app->table('personal_access_tokens')->where('tokenable_id', $owner)->count());
            $this->assertSame(1, $app->table('personal_access_tokens')->where('tokenable_id', $owner)->update(['last_used_at' => now()]));
            $this->assertSame(1, $app->table('personal_access_tokens')->where('tokenable_id', $owner)->delete());
        } finally {
            $app->rollBack();
        }
    }

    public function test_revoke_all_tokens_deletes_tokens_and_sessions_and_audits_counts_only(): void
    {
        $user = User::factory()->create();
        $new = TokenIssuer::issueWeb($user, 't060');
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);

        $exit = Artisan::call('dms:revoke-all-tokens', ['--force' => true, '--reason' => 'T-060']);

        $this->assertSame(0, $exit, Artisan::output());
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        $this->assertSame(0, DB::table('sessions')->count());
        $audit = DB::table('audit_logs')->where('action', 'auth.revoke_all_tokens')->latest('created_at')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString($new->plainTextToken, (string) $audit->after);
        $this->withHeader('Authorization', 'Bearer '.$new->plainTextToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
