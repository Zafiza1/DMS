<?php

namespace App\Domain\Integrations\Erp\Security;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The only way ERP code may talk HTTP (ADR-0005 D9, SR-30..SR-32). The adapter hands over the connection row and a
 * relative path; this class validates and pins the target, attaches the credential, refuses redirects, caps and
 * parses the body. TLS verification is always on and no option can turn it off. Failures surface as an
 * `ErpAdapterException` code only: no URL, address, header, secret or ERP text is carried or logged.
 */
class GuardedErpHttp
{
    private bool $overflowed = false;

    public function __construct(private readonly ErpTargetGuard $guard, private readonly BoundedPayload $payload) {}

    /**
     * @param  array<string, scalar>  $query
     * @return array<mixed> decoded JSON
     *
     * @throws ErpAdapterException
     */
    public function getJson(ErpConnection $connection, string $path, array $query = []): array
    {
        if (preg_match('#\A/[A-Za-z0-9._~/-]*\z#', $path) !== 1 || str_contains($path, '..') || str_contains($path, '//')) {
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }

        try {
            $pinned = $this->guard->pin((string) $connection->base_url);
        } catch (ErpUrlRejected $e) {
            // T-084 AL-10 "host refused": the run keeps the generic code, the refusal itself is a security event.
            AuditLogger::record('erp.target_refused', $connection, null, ['reason' => $e->reason]);
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }

        try {
            $request = $this->request($pinned, $connection);
            $response = $request->get($pinned->target->baseUrl().$path, $query);
        } catch (ErpAdapterException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            if ($this->overflowed) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
            throw ErpAdapterException::because(str_contains($e->getMessage(), 'cURL error 28') ? ErpAdapterException::TIMEOUT : ErpAdapterException::UNREACHABLE);
        } catch (Throwable) {
            if ($this->overflowed) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }

            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }

        $status = $response->status();
        if ($status === 401 || $status === 403) {
            throw ErpAdapterException::because(ErpAdapterException::AUTH_FAILED, "{$path}: HTTP {$status}, ".($status === 401 ? 'API key salah, dicabut atau kedaluwarsa.' : 'API key tidak punya hak untuk data ini.'));
        }
        if ($status < 200 || $status > 299) { // includes every 3xx: redirects are never followed
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE, "{$path}: HTTP {$status}".match (true) {
                $status === 429 => ', terlalu banyak permintaan; dicoba lagi pada sinkronisasi berikutnya.',
                $status >= 500 => ', gangguan di sisi ERP.',
                default => ', alamat atau parameter tidak diterima ERP.',
            });
        }

        $psr = $response->toPsrResponse();

        try {
            return $this->payload->decode($psr->getBody(), $psr->getHeaderLine('Content-Encoding'));
        } catch (ErpAdapterException $e) {
            throw ErpAdapterException::because($e->reason, "{$path}: bukan JSON yang dapat dibaca atau terlalu besar.");
        }
    }

    private function request(PinnedTarget $pinned, ErpConnection $connection): PendingRequest
    {
        try {
            $secret = $connection->secret;
        } catch (DecryptException) {
            throw ErpAdapterException::because(ErpAdapterException::AUTH_FAILED);
        }
        if (! is_string($secret) || $secret === '') {
            throw ErpAdapterException::because(ErpAdapterException::AUTH_FAILED);
        }

        $max = (int) config('erp.http.max_body_bytes', 6 * 1024 * 1024);
        // Abort the transfer as soon as more than the cap has been received (works without a Content-Length).
        $this->overflowed = false;
        $progress = function ($total, $now) use ($max): void {
            if ($now > $max) {
                $this->overflowed = true;

                throw new \RuntimeException('limit');
            }
        };
        $request = Http::withOptions([
            'verify' => true,
            'allow_redirects' => false,
            'decode_content' => false,
            'proxy' => '', // an environment proxy would route around the pinned address
            'connect_timeout' => (int) config('erp.http.connect_timeout', 10),
            'timeout' => (int) config('erp.http.timeout', 30),
            'protocols' => $pinned->target->scheme === 'https' ? ['https'] : ['http', 'https'],
            'progress' => $progress,
            'curl' => [CURLOPT_RESOLVE => [$pinned->curlResolve()]],
        ])->withHeaders(['Accept' => 'application/json', 'Accept-Encoding' => 'gzip'])
            ->withoutRedirecting();

        return $connection->auth_type === 'bearer'
            ? $request->withToken($secret)
            : $request->withHeaders(['X-Api-Key' => $secret]);
    }
}
