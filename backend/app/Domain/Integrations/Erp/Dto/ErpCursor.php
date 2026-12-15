<?php

namespace App\Domain\Integrations\Erp\Dto;

use Carbon\CarbonImmutable;

/** A position in the ERP change stream: the change time and the document key that breaks ties. */
final class ErpCursor
{
    public function __construct(
        public readonly CarbonImmutable $changedAt,
        public readonly string $docKey = '',
    ) {}

    /** True when `$at`/`$key` sorts strictly after this cursor. */
    public function isBefore(CarbonImmutable $at, string $key): bool
    {
        return $at->greaterThan($this->changedAt) || ($at->equalTo($this->changedAt) && strcmp($key, $this->docKey) > 0);
    }
}
