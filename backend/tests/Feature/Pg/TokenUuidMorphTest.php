<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Auth\TokenIssuer;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-038 (DATABASE-SCHEMA 8.5): the S8 token defect and its fix, on PostgreSQL only. */
#[Group('pgsql')]
#[Group('pg-owner')]
class TokenUuidMorphTest extends PgTestCase
{
    use DatabaseTransactions;

    private function pat(string $userId, ?string $device = null, ?string $expires = null): array
    {
        return [
            'tokenable_type' => 'user', 'tokenable_id' => $userId, 'name' => 'x', 'token' => Str::random(64),
            'device_id' => $device, 'expires_at' => $expires, 'created_at' => now(), 'updated_at' => now(),
        ];
    }

    /** Runs a statement that must fail inside a savepoint so the surrounding transaction survives. */
    private function failsWith(string $sqlstate, callable $fn): void
    {
        DB::beginTransaction();
        try {
            $fn();
            $this->fail("expected SQLSTATE $sqlstate");
        } catch (QueryException $e) {
            $this->assertSame($sqlstate, $e->getCode(), $e->getMessage());
        } finally {
            DB::rollBack();
        }
    }

    public function test_stock_morphs_schema_rejects_uuid_owner(): void
    {
        // Laravel's stock Sanctum shape (morphs = bigint), built in a scratch schema inside the test transaction.
        DB::statement('create schema t038_scratch');
        DB::statement('set local search_path to t038_scratch, public');
        Schema::create('stock_pat', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
        });
        $this->assertSame('bigint', DB::selectOne(
            "select data_type from information_schema.columns where table_schema = 't038_scratch' and table_name = 'stock_pat' and column_name = 'tokenable_id'"
        )->data_type);

        $this->failsWith('22P02', fn () => DB::table('t038_scratch.stock_pat')
            ->insert(['tokenable_type' => 'user', 'tokenable_id' => (string) Str::uuid()]));
    }

    public function test_token_column_types_are_uuid(): void
    {
        $type = fn (string $t, string $c) => DB::selectOne(
            "select data_type from information_schema.columns where table_schema = 'public' and table_name = ? and column_name = ?", [$t, $c]
        )->data_type;

        $this->assertSame('uuid', $type('personal_access_tokens', 'tokenable_id'));
        $this->assertSame('uuid', $type('personal_access_tokens', 'device_id'));
        $this->assertSame('uuid', $type('sessions', 'user_id'));
    }

    public function test_token_create_read_authenticate_on_uuid_owner(): void
    {
        $user = User::factory()->create();
        $plain = TokenIssuer::issueWeb($user, 't')->plainTextToken;

        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count());
        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_web_login_works_on_postgres(): void
    {
        $user = User::factory()->create(['email' => 'pg.login@dms.local']);

        $res = $this->postJson('/api/v1/auth/login', ['email' => 'pg.login@dms.local', 'password' => 'password'])->assertOk();

        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count());
        $this->withHeader('Authorization', 'Bearer '.$res->json('token'))
            ->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_session_row_accepts_uuid_user(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());
    }

    public function test_one_token_per_user_device(): void
    {
        $user = User::factory()->create();
        $device = (string) Str::uuid();
        DB::table('personal_access_tokens')->insert($this->pat($user->id, $device, now()->addDay()->toDateTimeString()));

        $this->failsWith('23505', fn () => DB::table('personal_access_tokens')
            ->insert($this->pat($user->id, $device, now()->addDay()->toDateTimeString())));
    }

    public function test_device_token_needs_expiry(): void
    {
        $user = User::factory()->create();

        $this->failsWith('23514', fn () => DB::table('personal_access_tokens')
            ->insert($this->pat($user->id, (string) Str::uuid(), null)));
    }
}
