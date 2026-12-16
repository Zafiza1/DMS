<?php

namespace App\Domain\Integrations\Erp\Security;

use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use JsonException;
use Psr\Http\Message\StreamInterface;

/**
 * Reads an ERP response body under hard limits (ADR-0005 D7/D9, SR-32): bytes from the wire, bytes after
 * decompression (a "zip bomb" is stopped while inflating, not after) and JSON nesting depth. Any breach is
 * `PAYLOAD_INVALID` with no body text in the exception.
 */
class BoundedPayload
{
    private readonly int $maxBytes;

    private readonly int $maxDepth;

    /** Limits default to `erp.http.*` (6 MB, depth 16); tests pass small ones. */
    public function __construct(?int $maxBytes = null, ?int $maxDepth = null)
    {
        $this->maxBytes = $maxBytes ?? (int) config('erp.http.max_body_bytes', 6 * 1024 * 1024);
        $this->maxDepth = $maxDepth ?? (int) config('erp.http.max_json_depth', 16);
    }

    /** @return array<mixed> */
    public function decode(StreamInterface $body, ?string $contentEncoding = null): array
    {
        $json = $this->inflate($this->readRaw($body), strtolower(trim((string) $contentEncoding)));

        try {
            // PHP counts the scalar leaf as a level: +1 makes `maxDepth` the number of nested containers allowed.
            $data = json_decode($json, true, $this->maxDepth + 1, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
        }

        return is_array($data) ? $data : throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
    }

    private function readRaw(StreamInterface $body): string
    {
        $size = $body->getSize();
        if ($size !== null && $size > $this->maxBytes) {
            throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
        }
        $raw = '';
        while (! $body->eof()) {
            $raw .= $body->read(65536);
            if (strlen($raw) > $this->maxBytes) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
        }

        return $raw;
    }

    private function inflate(string $raw, string $encoding): string
    {
        if ($encoding === '' || $encoding === 'identity') {
            return $raw;
        }
        if (! in_array($encoding, ['gzip', 'x-gzip'], true)) {
            throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
        }

        $context = @inflate_init(ZLIB_ENCODING_GZIP);
        if ($context === false) {
            throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
        }
        $out = '';
        // Feed small slices so one slice cannot expand past the cap before it is checked.
        for ($offset = 0, $length = strlen($raw); $offset < $length; $offset += 4096) {
            $chunk = @inflate_add($context, substr($raw, $offset, 4096), ZLIB_SYNC_FLUSH);
            if ($chunk === false) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
            $out .= $chunk;
            if (strlen($out) > $this->maxBytes) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
        }

        return $out;
    }
}
