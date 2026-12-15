<?php

namespace Tests\Feature\Auth;

use App\Support\Http\TrustedProxies;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

/** T-052 review F1: X-Forwarded-For is ignored unless the peer is a configured proxy; `*` is never accepted. */
class TrustedProxiesTest extends LoginTestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_parser_defaults_to_none_and_drops_wildcards(): void
    {
        $this->assertSame([], TrustedProxies::fromEnv(null));
        $this->assertSame([], TrustedProxies::fromEnv(''));
        $this->assertSame([], TrustedProxies::fromEnv('*'));
        $this->assertSame([], TrustedProxies::fromEnv('0.0.0.0/0, ::/0'));
        $this->assertSame(['10.0.0.5', '172.16.0.0/12'], TrustedProxies::fromEnv(' 10.0.0.5 , *, 172.16.0.0/12 ,'));
    }

    public function test_bootstrap_trusts_no_proxy_by_default(): void
    {
        $this->assertSame([], TrustedProxies::fromEnv(env('TRUSTED_PROXIES')));
    }

    public function test_spoofed_forwarded_for_from_an_untrusted_peer_cannot_rotate_the_lockout_key(): void
    {
        $user = $this->account();
        $last = null;
        for ($i = 1; $i <= 10; $i++) {
            $this->app['auth']->forgetGuards();
            $last = $this->withServerVariables(['REMOTE_ADDR' => self::IP])
                ->withHeaders(['X-Forwarded-For' => '203.0.113.'.$i])
                ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password-1']);
            $this->travel(9)->seconds();
        }
        $last->assertStatus(429); // one key (the TCP peer): the 10th failure locks, the rotating header changed nothing
    }

    public function test_forwarded_for_is_used_only_from_a_trusted_proxy(): void
    {
        $request = fn (string $peer) => Request::create('/x', 'GET', [], [], [], ['REMOTE_ADDR' => $peer, 'HTTP_X_FORWARDED_FOR' => '203.0.113.7', 'HTTP_X_FORWARDED_PROTO' => 'https']);
        $run = function (string $peer) use ($request) {
            $r = $request($peer);
            (new TrustProxies($this->app['config']))->handle($r, fn ($req) => response('ok'));

            return $r->ip();
        };

        TrustProxies::at(['10.0.0.5']);
        $this->assertSame('203.0.113.7', $run('10.0.0.5'), 'trusted proxy: client ip from the header');
        $this->assertSame('10.1.1.1', $run('10.1.1.1'), 'other peer: header ignored');
    }
}
