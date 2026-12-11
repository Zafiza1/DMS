<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Auth\TokenRevoker;
use Illuminate\Support\Facades\DB;

/** T-051 / ST-64: absolute lifetime (PC-02). */
class TokenLifetimeTest extends AuthTokenTestCase
{
    public function test_expiration_config_is_null(): void
    {
        $this->assertNull(config('sanctum.expiration'));
    }

    public function test_every_creation_path_sets_expires_at(): void
    {
        // Static guard: nothing outside TokenIssuer may call createToken().
        $offenders = [];
        $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS));
        foreach ($iter as $file) {
            if ($file->getExtension() === 'php' && str_contains(file_get_contents($file->getPathname()), 'createToken(')
                && $file->getFilename() !== 'TokenIssuer.php') {
                $offenders[] = $file->getPathname();
            }
        }
        $this->assertSame([], $offenders, 'tokens must be created through TokenIssuer');

        // Dynamic: the login endpoint stores an expiry.
        $user = $this->userWithRole(null);
        $this->loginToken($user);
        $this->assertNotNull(DB::table('personal_access_tokens')->value('expires_at'));

        $field = TokenIssuer::issueField($user, 'phone');
        $this->assertNotNull($field->accessToken->expires_at);
    }

    public function test_null_expiry_refused(): void
    {
        $user = $this->userWithRole(null);
        $token = $this->insertToken($user, ['web'], null);
        $this->me($token)->assertStatus(401);
    }

    public function test_web_token_10h(): void
    {
        $user = $this->userWithRole(null);
        $this->loginToken($user);

        $row = DB::table('personal_access_tokens')->first();
        $this->assertSame(['web'], json_decode($row->abilities, true));
        $this->assertEqualsWithDelta(600 * 60, now()->diffInSeconds($row->expires_at, false), 5);
    }

    public function test_web_token_keeps_alive_across_idle_windows_but_not_past_10h(): void
    {
        $user = $this->userWithRole(null);
        $token = $this->loginToken($user);
        for ($i = 0; $i < 10; $i++) {
            $this->travel(55)->minutes();
            $this->me($token)->assertOk();
        }
        $this->travel(55)->minutes(); // 11 x 55 min = 10 h 5 min
        $this->me($token)->assertStatus(401);
    }

    public function test_revoke_all_makes_next_request_401(): void
    {
        $user = $this->userWithRole(null);
        $token = $this->loginToken($user);
        $this->me($token)->assertOk();
        $this->assertSame(1, TokenRevoker::revokeAll($user));
        $this->me($token)->assertStatus(401);
    }
}
