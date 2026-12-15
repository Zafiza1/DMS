<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Security\BoundedPayload;
use App\Domain\Integrations\Erp\Security\ErpIpGuard;
use App\Domain\Integrations\Erp\Security\ErpTargetGuard;
use App\Domain\Integrations\Erp\Security\ErpUrlPolicy;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ErpFixtures;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** T-071 review F1: the real curl handler against a local php -S server (no Http::fake): the pin is used, redirects are not followed. */
class ErpRealHandlerTest extends TestCase
{
    use ErpFixtures, RefreshDatabase;

    /** @var resource|null */
    private $proc = null;

    private string $dir;

    private int $port;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'erp-srv-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents($this->dir.'/router.php', <<<'PHP'
<?php
file_put_contents(__DIR__.'/hits.log', $_SERVER['REQUEST_URI']."\n", FILE_APPEND);
header('Content-Type: application/json');
if (str_starts_with($_SERVER['REQUEST_URI'], '/redir')) { http_response_code(302); header('Location: /landed'); return; }
if (str_starts_with($_SERVER['REQUEST_URI'], '/big')) { echo '{"pad":"'.str_repeat('a', 300000).'"}'; return; }
echo json_encode(['ok' => true, 'key' => $_SERVER['HTTP_X_API_KEY'] ?? null]);
PHP);
        $sock = stream_socket_server('tcp://127.0.0.1:0');
        $this->port = (int) substr(stream_socket_get_name($sock, false), strrpos(stream_socket_get_name($sock, false), ':') + 1);
        fclose($sock);
        $this->proc = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$this->port, $this->dir.'/router.php'], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
        for ($i = 0; $i < 50 && ! @fsockopen('127.0.0.1', $this->port); $i++) {
            usleep(100000);
        }
        $this->app['env'] = 'local';
        config(['erp.allowed_hosts' => ['erp.example.test:'.$this->port], 'erp.http.max_body_bytes' => 100000]);
    }

    protected function tearDown(): void
    {
        if ($this->proc) {
            proc_terminate($this->proc);
            proc_close($this->proc);
        }
        @unlink($this->dir.'/router.php');
        @unlink($this->dir.'/hits.log');
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function client(): GuardedErpHttp
    {
        // erp.example.test does not exist in DNS: only the pin can make the connection reach 127.0.0.1.
        $open = new class extends ErpIpGuard
        {
            public function isForbidden(string $ip): bool
            {
                return false;
            }
        };

        return new GuardedErpHttp(new ErpTargetGuard(new ErpUrlPolicy, $open, new FakeHostResolver(['erp.example.test' => [['127.0.0.1']]])), new BoundedPayload);
    }

    private function connection()
    {
        $c = $this->erpConnection('ERP-A', ['base_url' => 'http://erp.example.test:'.$this->port]);
        $c->forceFill(['secret' => 'S3CR3T-VALUE-123', 'secret_changed_at' => now()])->save();

        return $c->refresh();
    }

    public function test_the_pinned_address_is_used_and_the_credential_is_sent(): void
    {
        $this->assertSame(['ok' => true, 'key' => 'S3CR3T-VALUE-123'], $this->client()->getJson($this->connection(), '/changes'));
    }

    public function test_a_redirect_is_not_followed(): void
    {
        try {
            $this->client()->getJson($this->connection(), '/redir');
            $this->fail('expected a refusal');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::UNREACHABLE, $e->reason);
        }
        $this->assertSame("/redir\n", file_get_contents($this->dir.'/hits.log'));
    }

    public function test_an_oversized_body_is_cut_off_while_receiving(): void
    {
        try {
            $this->client()->getJson($this->connection(), '/big');
            $this->fail('expected a refusal');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::PAYLOAD_INVALID, $e->reason);
        }
    }
}
