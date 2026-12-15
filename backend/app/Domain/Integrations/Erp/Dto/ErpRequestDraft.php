<?php

namespace App\Domain\Integrations\Erp\Dto;

/** What a document becomes as a request: columns, lines, stops, and the fields still missing for `in_review`. */
final class ErpRequestDraft
{
    /**
     * @param  array<string, mixed>  $attributes  request columns the ERP may write (never trust columns)
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $stops
     * @param  list<string>  $missing  field names, the same as REQUEST_INCOMPLETE `details[].field`
     */
    public function __construct(
        public readonly array $attributes,
        public readonly array $items,
        public readonly array $stops,
        public readonly array $missing,
    ) {}

    public function isComplete(): bool
    {
        return $this->missing === [];
    }
}
