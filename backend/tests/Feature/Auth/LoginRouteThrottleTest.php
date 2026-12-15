<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SECURITY-PLAN 4.1: the existing per-IP limit of 10 requests a minute stays in front of the lockout. */
class LoginRouteThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_eleventh_login_request_in_a_minute_from_one_ip_is_429(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.2.2.2'])->postJson('/api/v1/auth/login', ['email' => "u{$i}@example.test", 'password' => 'x'])->assertStatus(422);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.2.2'])->postJson('/api/v1/auth/login', ['email' => 'u11@example.test', 'password' => 'x'])
            ->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
    }
}
