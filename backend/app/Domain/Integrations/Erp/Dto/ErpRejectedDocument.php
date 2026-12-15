<?php

namespace App\Domain\Integrations\Erp\Dto;

use Carbon\CarbonImmutable;

/**
 * A payload that failed validation (ADR-0005 D7). Never reaches a model; the run logs it as `failed` with the
 * field names only, never the values.
 */
final class ErpRejectedDocument
{
    /** @param  list<string>  $fieldNames */
    public function __construct(
        public readonly ?string $docType,
        public readonly ?string $docNo,
        public readonly ?CarbonImmutable $changedAt,
        public readonly array $fieldNames,
        public readonly string $reason = 'PAYLOAD_INVALID',
    ) {}

    /** Identifiable when both parts of the key are known, so the failure can be counted and quarantined. */
    public function isIdentifiable(): bool
    {
        return $this->docType !== null && $this->docNo !== null;
    }

    public function key(): string
    {
        return ($this->docType ?? '').':'.ErpDocument::normaliseDocNo($this->docNo ?? '');
    }
}
