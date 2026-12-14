<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Models\Role;

/** PC-01, ST-85 (server half): a lock only refuses new password logins; a token already issued keeps working. */
class LockoutDoesNotBlockIssuedTokenTest extends LoginTestCase
{
    public function test_token_issued_before_10_failed_logins_still_works_while_locked(): void
    {
        $user = $this->account(Role::DIST_ADMIN);
        $token = $this->attempt($user->email, self::PASSWORD)->assertOk()->json('token');
        $this->travel(9)->seconds();

        $this->failTimes($user->email, 10);
        $this->attempt($user->email, self::PASSWORD)->assertStatus(429); // the lock is on

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.id', $user->id);
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->getJson('/api/v1/request-types')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }
}
