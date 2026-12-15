<?php

namespace Tests\Feature\Auth;

use App\Domain\Audit\Models\AuditLog;

/** SEC-10: login audit rows name the actor (success) or the target (failure) and carry no e-mail address. */
class LoginAuditTest extends LoginTestCase
{
    public function test_successful_login_records_the_actor(): void
    {
        $user = $this->account();
        $this->attempt($user->email, self::PASSWORD)->assertOk();

        $row = AuditLog::where('action', 'auth.login')->sole();
        $this->assertSame($user->id, $row->actor_user_id);
        $this->assertSame($user->id, $row->entity_id);
        $this->assertSame(self::IP, $row->ip);
    }

    public function test_failed_login_of_a_known_user_names_the_target_not_an_actor(): void
    {
        $user = $this->account();
        $this->attempt($user->email)->assertStatus(422);

        $row = AuditLog::where('action', 'auth.login_failed')->sole();
        $this->assertNull($row->actor_user_id, 'nobody proved who they are');
        $this->assertSame($user->id, $row->entity_id);
        $this->assertSame(['failures' => 1], $row->after);
        $this->assertSame(self::IP, $row->ip);
    }

    public function test_failed_login_of_an_unknown_name_keeps_a_keyed_reference_not_the_address(): void
    {
        $this->attempt('nobody.here@example.test')->assertStatus(422);

        $row = AuditLog::where('action', 'auth.login_failed')->sole();
        $this->assertNull($row->actor_user_id);
        $this->assertNull($row->entity_id);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $row->after['usernameRef']);
        $this->assertStringNotContainsString('nobody.here', json_encode($row->toArray()));
    }

    public function test_lock_is_audited_once_and_blocked_attempts_are_not_flooding_the_log(): void
    {
        $user = $this->account();
        $this->failTimes($user->email, 10);
        for ($i = 0; $i < 5; $i++) {
            $this->attempt($user->email, self::PASSWORD)->assertStatus(429);
        }

        $this->assertSame(10, AuditLog::where('action', 'auth.login_failed')->count());
        $lock = AuditLog::where('action', 'auth.locked')->sole();
        $this->assertSame($user->id, $lock->entity_id);
        $this->assertSame(900, $lock->after['lockSeconds']);
        $this->assertStringNotContainsString($user->email, json_encode(AuditLog::all()->toArray()));
    }
}
