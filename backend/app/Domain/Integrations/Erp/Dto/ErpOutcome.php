<?php

namespace App\Domain\Integrations\Erp\Dto;

/** Result of one document, written to the run log as one item (ADR-0005 D8). Codes only, never payload. */
final class ErpOutcome
{
    /** @param  list<string>|null  $fieldNames  missing or invalid field names, never values */
    private function __construct(
        public readonly string $outcome,
        public readonly ?string $reasonCode,
        public readonly ?string $requestId,
        public readonly ?array $fieldNames,
        public readonly bool $warned = false,
    ) {}

    public static function created(string $requestId, ?array $fieldNames = null, bool $warned = false): self
    {
        return new self('created', null, $requestId, $fieldNames, $warned);
    }

    public static function updated(string $requestId, ?array $fieldNames = null, bool $warned = false): self
    {
        return new self('updated', null, $requestId, $fieldNames, $warned);
    }

    public static function skipped(string $reasonCode, ?string $requestId = null): self
    {
        return new self('skipped', $reasonCode, $requestId, null);
    }

    public static function warning(string $reasonCode, string $requestId, ?array $fieldNames = null): self
    {
        return new self('warning', $reasonCode, $requestId, $fieldNames, true);
    }

    public static function failed(string $reasonCode, ?array $fieldNames = null): self
    {
        return new self('failed', $reasonCode, null, $fieldNames);
    }

    public function isFailure(): bool
    {
        return $this->outcome === 'failed';
    }
}
