<?php

namespace App\Domain\Integrations\Erp\Dto;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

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
        /** @var list<string> ERP codes of the company warehouses the goods leave from or arrive at, when the ERP names them */
        public readonly array $warehouseCodes = [],
        /** Purchase orders only, null while nothing came in. Not part of the content: it is the ERP's own step. */
        public readonly ?ErpReceipt $receipt = null,
        /** @var list<array{warehouse: ?string, status: string, preparedAt: ?string, readyAt: ?string, handedOverAt: ?string}>|null sales orders only; not part of the content either */
        public readonly ?array $pickups = null,
        /** Name of the ERP account that made the document. Not part of the content: it never changes an order. */
        public readonly ?string $createdBy = null,
    ) {}

    /** Everything has left the warehouses: a new request would have nothing left to deliver. */
    public function isHandedOver(): bool
    {
        return $this->pickups !== null && $this->pickups !== [] && array_diff(array_column($this->pickups, 'status'), ['HANDED_OVER']) === [];
    }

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
            'warehouseCodes' => $this->warehouseCodes,
        ];
    }

    /**
     * True when `$snapshot` holds the same order. Revision and change time do not count: an ERP may move them for its own
     * steps (goods prepared, handed over). Nor do the warehouses, which are compared with the request's own stops.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function sameContentAs(array $snapshot): bool
    {
        $content = fn (array $s): array => Arr::except($s, ['revision', 'changedAt', 'warehouseCodes']);

        return $content($snapshot) == $content($this->snapshot()); // loose on purpose: a JSON column does not keep key order
    }
}
