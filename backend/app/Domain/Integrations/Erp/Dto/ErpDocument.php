<?php

namespace App\Domain\Integrations\Erp\Dto;

use Carbon\CarbonImmutable;

/**
 * One ERP document in DMS names (ADR-0005 D1). Immutable; only an adapter builds it, through `ErpPayloadMapper`.
 * `docNo` is kept as the ERP wrote it for display; the key always uses the normalised form (D5, review L3).
 */
final class ErpDocument
{
    /** @param  list<ErpLine>  $lines */
    public function __construct(
        public readonly string $system,
        public readonly string $docType,
        public readonly string $docNo,
        public readonly int $revision,
        public readonly CarbonImmutable $changedAt,
        public readonly bool $isCancelled,
        public readonly ?CarbonImmutable $neededBy,
        public readonly ErpPartner $partner,
        public readonly array $lines,
        public readonly ?string $remarks,
        public readonly string $rawHash,
    ) {}

    /** Trim, collapse inner whitespace, uppercase: `so-1001 ` and `SO-1001` are one document. */
    public static function normaliseDocNo(string $docNo): string
    {
        return mb_strtoupper(trim((string) preg_replace('/\s+/u', ' ', $docNo)));
    }

    public function docNoKey(): string
    {
        return self::normaliseDocNo($this->docNo);
    }

    /** Stable key used for the cursor tie-break and the failure table. */
    public function key(): string
    {
        return $this->docType.':'.$this->docNoKey();
    }

    /** Sanitised snapshot kept on the request for revision diffing (D7); never written to the sync log. */
    public function snapshot(): array
    {
        return [
            'docType' => $this->docType, 'docNo' => $this->docNo, 'revision' => $this->revision,
            'changedAt' => $this->changedAt->toIso8601String(), 'cancelled' => $this->isCancelled,
            'neededBy' => $this->neededBy?->toIso8601String(),
            'partner' => ['code' => $this->partner->code, 'name' => $this->partner->name],
            'lines' => array_map(fn (ErpLine $line) => $line->toArray(), $this->lines),
            'remarks' => $this->remarks,
        ];
    }
}
