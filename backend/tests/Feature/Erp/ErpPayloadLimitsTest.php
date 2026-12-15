<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mapping\ErpPayloadMapper;
use App\Domain\Integrations\Erp\Security\BoundedPayload;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;
use Tests\Support\ErpFixtures;
use Tests\Support\ErpSyncFixtures;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** T-071, SR-32, ADR-0005 D7/D9: stream, decompression and nesting limits plus the field bounds of the mapper. */
class ErpPayloadLimitsTest extends TestCase
{
    use ErpFixtures, ErpSyncFixtures, RefreshDatabase;

    private function decode(string $body, ?string $encoding = null, int $max = 1000, int $depth = 16): array
    {
        return (new BoundedPayload($max, $depth))->decode(Utils::streamFor($body), $encoding);
    }

    private function assertInvalid(callable $fn): void
    {
        try {
            $fn();
            $this->fail('expected PAYLOAD_INVALID');
        } catch (ErpAdapterException $e) {
            $this->assertSame(ErpAdapterException::PAYLOAD_INVALID, $e->reason);
            $this->assertSame('PAYLOAD_INVALID', $e->getMessage(), 'no body text in the exception');
        }
    }

    public function test_default_limits_are_six_megabytes_and_depth_sixteen(): void
    {
        $this->assertSame(6 * 1024 * 1024, config('erp.http.max_body_bytes'));
        $this->assertSame(16, config('erp.http.max_json_depth'));
    }

    public function test_stream_over_the_limit_is_refused_and_at_the_limit_is_read(): void
    {
        $at = json_encode(['pad' => str_repeat('a', 1000 - strlen('{"pad":""}'))]);
        $this->assertSame(1000, strlen($at));
        $this->assertArrayHasKey('pad', $this->decode($at));

        $this->assertInvalid(fn () => $this->decode(json_encode(['pad' => str_repeat('a', 1000)])));
    }

    public function test_a_body_with_no_declared_size_is_cut_off_while_reading(): void
    {
        $endless = new class implements StreamInterface
        {
            use StreamDecoratorTrait;

            public int $served = 0;

            public function __construct()
            {
                $this->stream = Utils::streamFor('');
            }

            public function getSize(): ?int
            {
                return null;
            }

            public function eof(): bool
            {
                return false;
            }

            public function read(int $length): string
            {
                $this->served += $length;
                if ($this->served > 10_000_000) {
                    throw new \LogicException('the reader did not stop');
                }

                return str_repeat('a', $length);
            }
        };

        $this->assertInvalid(fn () => (new BoundedPayload(1000, 16))->decode($endless));
        $this->assertLessThan(200_000, $endless->served);
    }

    public function test_a_decompression_bomb_is_stopped_while_inflating(): void
    {
        $bomb = gzencode(json_encode(['pad' => str_repeat('0', 5_000_000)]), 9);
        $this->assertLessThan(10_000, strlen($bomb), 'tiny on the wire');

        $this->assertInvalid(fn () => $this->decode($bomb, 'gzip', max: 1_000_000));
        $this->assertSame(['a' => 1], $this->decode(gzencode('{"a":1}'), 'gzip'), 'a normal gzip body still works');
    }

    public function test_unknown_or_corrupt_encodings_are_refused(): void
    {
        $this->assertInvalid(fn () => $this->decode('{"a":1}', 'br'));
        $this->assertInvalid(fn () => $this->decode('{"a":1}', 'deflate'));
        $this->assertInvalid(fn () => $this->decode('not gzip at all', 'gzip'));
    }

    public function test_json_depth_sixteen_is_read_and_seventeen_is_refused(): void
    {
        $nested = fn (int $depth) => str_repeat('[', $depth).str_repeat(']', $depth);

        $this->assertIsArray($this->decode($nested(16), max: 10_000));
        $this->assertInvalid(fn () => $this->decode($nested(17), max: 10_000));
    }

    public function test_not_json_or_not_an_object_or_array_is_refused(): void
    {
        $this->assertInvalid(fn () => $this->decode('<html>'));
        $this->assertInvalid(fn () => $this->decode('"text"'));
        $this->assertInvalid(fn () => $this->decode('12'));
        $this->assertInvalid(fn () => $this->decode(''));
    }

    public function test_the_http_client_applies_the_limits_to_a_real_response_stream(): void
    {
        config(['erp.allowed_hosts' => ['erp.example.test'], 'erp.http.max_body_bytes' => 2048]);
        $this->app->instance(HostResolver::class, new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]));
        $connection = $this->erpConnection('ERP-A', ['base_url' => 'https://erp.example.test']);
        $connection->forceFill(['secret' => 'S3CR3T-VALUE-123', 'secret_changed_at' => now()])->save();

        Http::fake(fn () => Http::response(json_encode(['pad' => str_repeat('a', 5000)]), 200, ['Content-Type' => 'application/json']));
        $this->assertInvalid(fn () => $this->app->make(GuardedErpHttp::class)->getJson($connection, '/changes'));

        Http::fake(fn () => Http::response(gzencode(json_encode(['pad' => str_repeat('0', 400_000)]), 9), 200, ['Content-Encoding' => 'gzip']));
        $this->assertInvalid(fn () => $this->app->make(GuardedErpHttp::class)->getJson(ErpConnection::first(), '/changes'));
    }

    private function map(array $override): ErpDocument|ErpRejectedDocument
    {
        return (new ErpPayloadMapper)->map('ERP-A', array_merge($this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00'), $override));
    }

    public function test_line_quantity_and_weight_bounds(): void
    {
        $line = fn (array $extra) => ['lines' => [array_merge(['description' => 'a', 'qty' => 1, 'uom' => 'pcs'], $extra)]];

        $this->assertInstanceOf(ErpDocument::class, $this->map(['lines' => array_fill(0, 500, ['description' => 'a', 'qty' => 1, 'uom' => 'pcs'])]), '500 lines are accepted');
        $this->assertInstanceOf(ErpRejectedDocument::class, $this->map(['lines' => array_fill(0, 501, ['description' => 'a', 'qty' => 1, 'uom' => 'pcs'])]), '501 lines are refused');
        $this->assertInstanceOf(ErpDocument::class, $this->map($line(['qty' => 1000000, 'weight_kg' => 1000000])));
        foreach ([['qty' => 0], ['qty' => -1], ['qty' => 1000000.5], ['qty' => 'abc'], ['weight_kg' => 0], ['weight_kg' => -5], ['weight_kg' => 1000001], ['weight_kg' => 'heavy']] as $bad) {
            $this->assertInstanceOf(ErpRejectedDocument::class, $this->map($line($bad)), json_encode($bad));
        }
    }

    public function test_control_characters_are_removed_and_html_stays_inert_text(): void
    {
        $doc = $this->map(['remarks' => "x\x00y\x1Bz <img src=x onerror=alert(1)> \u{202E}evil", 'doc_no' => "SO\u{200B}-1\x07"]);

        $this->assertInstanceOf(ErpDocument::class, $doc);
        $this->assertSame('xyz <img src=x onerror=alert(1)> evil', $doc->remarks, 'kept as text for the UI to escape, never interpreted');
        $this->assertSame('SO-1', $doc->docNo);
    }
}
