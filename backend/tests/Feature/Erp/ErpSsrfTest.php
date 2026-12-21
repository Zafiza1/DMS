<?php

namespace Tests\Feature\Erp;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Security\ErpIpGuard;
use App\Domain\Integrations\Erp\Security\ErpTargetGuard;
use App\Domain\Integrations\Erp\Security\ErpUrlPolicy;
use App\Domain\Integrations\Erp\Security\ErpUrlRejected;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ErpFixtures;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** T-071, SR-30/SR-31, ADR-0005 D9: SSRF controls. No real DNS or network: resolver and HTTP are faked. */
class ErpSsrfTest extends TestCase
{
    use ErpFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['erp.allowed_hosts' => ['erp.example.test']]);
    }

    private function guard(array $dns): ErpTargetGuard
    {
        return new ErpTargetGuard(new ErpUrlPolicy, new ErpIpGuard, new FakeHostResolver($dns));
    }

    private function reason(callable $fn): ?string
    {
        try {
            $fn();
        } catch (ErpUrlRejected $e) {
            return $e->reason;
        }

        return null;
    }

    /** @return array<string, array{0: string}> */
    public static function forbiddenAddresses(): array
    {
        return [
            'loopback v4' => ['127.0.0.1'], 'loopback range' => ['127.8.8.8'], 'metadata' => ['169.254.169.254'],
            'unspecified' => ['0.0.0.0'], 'this-network' => ['0.1.2.3'], 'cgnat' => ['100.64.0.1'], 'multicast' => ['224.0.0.1'],
            'reserved' => ['240.0.0.1'], 'broadcast' => ['255.255.255.255'], 'loopback v6' => ['::1'], 'unspecified v6' => ['::'],
            'unique local fc' => ['fc00::1'], 'unique local fd' => ['fd12:3456::1'], 'link local v6' => ['fe80::1'],
            'multicast v6' => ['ff02::1'], 'mapped loopback' => ['::ffff:127.0.0.1'], 'mapped metadata' => ['::ffff:169.254.169.254'],
            'mapped hex' => ['::ffff:7f00:1'], 'compat loopback' => ['::127.0.0.1'], 'nat64 metadata' => ['64:ff9b::a9fe:a9fe'],
            '6to4 loopback' => ['2002:7f00:1::1'], 'teredo' => ['2001:0:4136:e378:8000:63bf:3fff:fdd2'], 'nat64 local' => ['64:ff9b:1::1'], 'garbage' => ['not-an-ip'],
        ];
    }

    #[DataProvider('forbiddenAddresses')]
    public function test_host_resolving_to_a_forbidden_address_is_refused(string $ip): void
    {
        $reason = $this->reason(fn () => $this->guard(['erp.example.test' => [[$ip]]])->pin('https://erp.example.test/api'));

        $this->assertSame(ErpUrlRejected::BLOCKED_ADDRESS, $reason);
    }

    public function test_one_forbidden_address_among_public_ones_refuses_the_target(): void
    {
        $reason = $this->reason(fn () => $this->guard(['erp.example.test' => [['203.0.113.9', '10.0.0.5', '127.0.0.1']]])->pin('https://erp.example.test'));

        $this->assertSame(ErpUrlRejected::BLOCKED_ADDRESS, $reason);
    }

    public function test_public_and_company_network_addresses_are_accepted(): void
    {
        foreach (['93.184.216.34', '10.20.30.40', '192.168.1.5', '172.16.9.9', '2606:2800:220:1::1'] as $ip) {
            $pinned = $this->guard(['erp.example.test' => [[$ip]]])->pin('https://erp.example.test/api');
            $this->assertSame($ip, $pinned->ip);
        }
    }

    public function test_unresolvable_host_is_refused(): void
    {
        $this->assertSame(ErpUrlRejected::UNRESOLVABLE, $this->reason(fn () => $this->guard([])->pin('https://erp.example.test')));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function badUrls(): array
    {
        return [
            'plain http outside local' => ['http://erp.example.test/api', ErpUrlRejected::INSECURE],
            'ftp' => ['ftp://erp.example.test', ErpUrlRejected::INSECURE],
            'no scheme' => ['erp.example.test/api', ErpUrlRejected::INSECURE],
            'userinfo' => ['https://user:pw@erp.example.test/api', ErpUrlRejected::INSECURE],
            'userinfo trick' => ['https://erp.example.test@evil.test/api', ErpUrlRejected::INSECURE],
            'at in query' => ['https://evil.test?@erp.example.test/', ErpUrlRejected::INSECURE],
            'backslash authority' => ['https://evil.test\\@erp.example.test/', ErpUrlRejected::INSECURE],
            'backslash path' => ['https://erp.example.test\\evil', ErpUrlRejected::INSECURE],
            'whitespace' => ['https://erp.example.test/a b', ErpUrlRejected::INSECURE],
            'control char' => ["https://erp.example.test/\x00", ErpUrlRejected::INSECURE],
            'non ascii host' => ['https://erp.exämple.test', ErpUrlRejected::INSECURE],
            'query' => ['https://erp.example.test/api?x=1', ErpUrlRejected::INSECURE],
            'fragment' => ['https://erp.example.test/api#x', ErpUrlRejected::INSECURE],
            'dot dot' => ['https://erp.example.test/a/../b', ErpUrlRejected::INSECURE],
            'octal ip' => ['https://0177.0.0.1', ErpUrlRejected::INSECURE],
            'decimal ip' => ['https://2130706433', ErpUrlRejected::INSECURE],
            'hex ip' => ['https://0x7f.1', ErpUrlRejected::INSECURE],
            'huge port' => ['https://erp.example.test:99999', ErpUrlRejected::INSECURE],
            'host not listed' => ['https://other.example.test', ErpUrlRejected::HOST_NOT_ALLOWED],
            'suffix trick' => ['https://erp.example.test.evil.test', ErpUrlRejected::HOST_NOT_ALLOWED],
            'ip literal not listed' => ['https://127.0.0.1/api', ErpUrlRejected::HOST_NOT_ALLOWED],
            'ipv6 literal not listed' => ['https://[::1]/api', ErpUrlRejected::HOST_NOT_ALLOWED],
            'port not listed' => ['https://erp.example.test:8443', ErpUrlRejected::PORT_NOT_ALLOWED],
            'port 80 in production style' => ['https://erp.example.test:80', ErpUrlRejected::PORT_NOT_ALLOWED],
        ];
    }

    #[DataProvider('badUrls')]
    public function test_bad_urls_are_refused(string $url, string $reason): void
    {
        $this->assertSame($reason, $this->reason(fn () => (new ErpUrlPolicy)->validate($url)));
    }

    public function test_empty_allow_list_denies_everything(): void
    {
        config(['erp.allowed_hosts' => []]);

        $this->assertSame(ErpUrlRejected::HOST_NOT_ALLOWED, $this->reason(fn () => (new ErpUrlPolicy)->validate('https://erp.example.test')));
    }

    public function test_a_listed_port_is_granted_for_its_host_only(): void
    {
        config(['erp.allowed_hosts' => ['erp.example.test:8443', 'other.example.test']]);
        $policy = new ErpUrlPolicy;

        $this->assertSame(8443, $policy->validate('https://ERP.Example.Test:8443/api/')->port);
        $this->assertSame(ErpUrlRejected::PORT_NOT_ALLOWED, $this->reason(fn () => $policy->validate('https://erp.example.test')), 'a host listed with a port is not open on 443');
        $this->assertSame(ErpUrlRejected::PORT_NOT_ALLOWED, $this->reason(fn () => $policy->validate('https://other.example.test:8443')));
        $this->assertSame('https://other.example.test', $policy->validate('https://other.example.test:443')->baseUrl());
    }

    public function test_plain_http_is_allowed_only_in_the_local_environment(): void
    {
        $this->app['env'] = 'local';
        $this->assertSame('http', (new ErpUrlPolicy)->validate('http://erp.example.test')->scheme);

        $this->app['env'] = 'production';
        $this->assertSame(ErpUrlRejected::INSECURE, $this->reason(fn () => (new ErpUrlPolicy)->validate('http://erp.example.test')));
    }

    public function test_identity_separates_scheme_host_and_port(): void
    {
        $this->assertSame(ErpUrlPolicy::identityOf('https://erp.example.test/a'), ErpUrlPolicy::identityOf('HTTPS://ERP.EXAMPLE.TEST:443/b?x=1'));
        $this->assertNotSame(ErpUrlPolicy::identityOf('http://h.test:443'), ErpUrlPolicy::identityOf('https://h.test:443'), 'T-070 review F9: scheme counts');
        $this->assertNotSame(ErpUrlPolicy::identityOf('https://erp.example.test'), ErpUrlPolicy::identityOf('https://erp.example.test@evil.test'));
    }

    private function connection(string $authType = 'api_key'): ErpConnection
    {
        // Reuse a row made earlier in the same test: the application connection (dms_app) may not DELETE connections.
        $c = ErpConnection::query()->where('system', 'ERP-A')->first() ?? $this->erpConnection('ERP-A');
        $c->forceFill(['base_url' => 'https://erp.example.test/api', 'auth_type' => $authType, 'secret' => 'S3CR3T-VALUE-123', 'secret_changed_at' => now()])->save();

        return $c->refresh();
    }

    private function http(FakeHostResolver $dns): GuardedErpHttp
    {
        $this->app->instance(HostResolver::class, $dns);

        return $this->app->make(GuardedErpHttp::class);
    }

    public function test_dns_rebinding_cannot_swap_the_target(): void
    {
        // The first answer is public, any later lookup would answer loopback. The client must not look twice.
        $dns = new FakeHostResolver(['erp.example.test' => [['93.184.216.34'], ['127.0.0.1']]]);
        $seen = [];
        Http::fake(function (Request $request, array $options) use (&$seen) {
            $seen = $options;

            return Http::response(['ok' => true]);
        });

        $out = $this->http($dns)->getJson($this->connection(), '/changes');

        $this->assertSame(['ok' => true], $out);
        $this->assertSame(1, $dns->calls, 'one lookup, no second resolve');
        $this->assertSame(['erp.example.test:443:93.184.216.34'], $seen['curl'][CURLOPT_RESOLVE], 'the connection is pinned to the resolved address');
        $this->assertFalse($seen['allow_redirects']);
        $this->assertTrue($seen['verify']);
        $this->assertSame('', $seen['proxy']);
    }

    public function test_a_second_lookup_returning_an_internal_address_is_never_reached_but_a_mixed_first_answer_is_refused(): void
    {
        Http::fake();
        $dns = new FakeHostResolver(['erp.example.test' => [['93.184.216.34', '127.0.0.1']]]);

        try {
            $this->http($dns)->getJson($this->connection(), '/changes');
            $this->fail('expected a refusal');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::UNREACHABLE, $e->reason);
        }
        Http::assertNothingSent();
        // T-084 AL-10: the refusal is a security event (reason code only, no address).
        $audit = AuditLog::query()->where('action', 'erp.target_refused')->sole();
        $this->assertSame(['reason' => ErpUrlRejected::BLOCKED_ADDRESS], $audit->after);
    }

    public function test_a_redirect_to_an_internal_host_is_not_followed(): void
    {
        $dns = new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]);
        Http::fake(['*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data'])]);

        try {
            $this->http($dns)->getJson($this->connection(), '/changes');
            $this->fail('expected a refusal');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::UNREACHABLE, $e->reason);
        }
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://erp.example.test/api/changes'));
    }

    public function test_refused_target_never_reaches_the_http_client(): void
    {
        Http::fake();
        foreach (['https://other.example.test', 'http://erp.example.test', 'https://u:p@erp.example.test'] as $url) {
            $c = $this->connection();
            $c->forceFill(['base_url' => $url, 'secret' => 'S3CR3T-VALUE-123', 'secret_changed_at' => now()])->saveQuietly();
            try {
                $this->http(new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]))->getJson($c, '/changes');
                $this->fail("{$url} should be refused");
            } catch (ErpAdapterException $e) {
                $this->assertSame(ErpAdapterException::UNREACHABLE, $e->reason);
                $this->assertStringNotContainsString('example', $e->getMessage());
            }
        }
        Http::assertNothingSent();
    }

    public function test_path_cannot_leave_the_base_url(): void
    {
        Http::fake();
        foreach (['//evil.test/x', '/a/../b', 'http://evil.test', '/a?b=1', '/a\\b'] as $path) {
            try {
                $this->http(new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]))->getJson($this->connection(), $path);
                $this->fail("{$path} should be refused");
            } catch (ErpAdapterException) {
                $this->addToAssertionCount(1);
            }
        }
        Http::assertNothingSent();
    }

    public function test_credential_header_matches_the_auth_type_and_errors_map_to_codes(): void
    {
        $dns = fn () => new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]);

        $status = 200;
        Http::fake(function () use (&$status) {
            return Http::response($status === 200 ? ['a' => 1] : 'boom S3CR3T-VALUE-123', $status);
        });
        $this->http($dns())->getJson($this->connection('api_key'), '/x');
        Http::assertSent(fn (Request $r) => $r->header('X-Api-Key') === ['S3CR3T-VALUE-123'] && ! $r->hasHeader('Authorization'));

        $this->http($dns())->getJson($this->connection('bearer'), '/x');
        Http::assertSent(fn (Request $r) => $r->header('Authorization') === ['Bearer S3CR3T-VALUE-123']);

        foreach ([401 => ErpAdapterException::AUTH_FAILED, 403 => ErpAdapterException::AUTH_FAILED, 500 => ErpAdapterException::UNREACHABLE, 404 => ErpAdapterException::UNREACHABLE] as $code_status => $code) {
            $status = $code_status;
            try {
                $this->http($dns())->getJson($this->connection(), '/x');
                $this->fail('expected an error');
            } catch (ErpAdapterException $e) {
                $this->assertSame($code, $e->reason);
                $this->assertStringNotContainsString('S3CR3T', $e->getMessage());
            }
        }
    }

    public function test_connect_failures_become_codes_without_detail(): void
    {
        $dns = new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]);
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out for https://erp.example.test with S3CR3T-VALUE-123'));
        try {
            $this->http($dns)->getJson($this->connection(), '/x');
            $this->fail('expected an error');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::TIMEOUT, $e->reason);
            $this->assertSame('ERP_TIMEOUT', $e->getMessage());
        }
    }

    public function test_connection_without_a_secret_does_not_send(): void
    {
        Http::fake();
        $c = $this->erpConnection('ERP-A', ['base_url' => 'https://erp.example.test']);
        try {
            $this->http(new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]))->getJson($c, '/x');
            $this->fail('expected an error');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::AUTH_FAILED, $e->reason);
        }
        Http::assertNothingSent();
    }
}
