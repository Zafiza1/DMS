<?php

namespace App\Domain\Integrations\Erp\Dto;

/** One page of the change stream, in the order the ERP returned it. */
final class ErpPage
{
    /** @param  list<ErpDocument|ErpRejectedDocument>  $entries */
    public function __construct(
        public readonly array $entries,
        public readonly ?ErpCursor $nextCursor,
        public readonly bool $hasMore,
    ) {}
}
