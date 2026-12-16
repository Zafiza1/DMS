<?php

namespace App\Domain\Integrations\Erp\Security;

/** A validated connection target: components of the one parse, so the client never re-parses the raw string. */
final readonly class ErpTarget
{
    public function __construct(
        public string $scheme,
        public string $host,
        public int $port,
        public string $path,
    ) {}

    /** Origin plus path rebuilt from the validated parts (default port omitted). */
    public function baseUrl(): string
    {
        $default = $this->scheme === 'https' ? 443 : 80;
        $host = str_contains($this->host, ':') ? '['.$this->host.']' : $this->host;

        return $this->scheme.'://'.$host.($this->port === $default ? '' : ':'.$this->port).rtrim($this->path, '/');
    }

    /** Stable identity used to decide "is this a new host" (scheme, host and port; path and query are not part of it). */
    public function identity(): string
    {
        return $this->scheme.'://'.$this->host.':'.$this->port;
    }
}
