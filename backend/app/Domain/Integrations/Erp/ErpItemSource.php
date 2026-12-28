<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Dto\ErpItem;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;

/** An ERP adapter whose item master can be searched. */
interface ErpItemSource
{
    /**
     * Active goods (no services) with the words in their code or name; the first matches only.
     *
     * @return list<ErpItem>
     *
     * @throws ErpAdapterException
     */
    public function searchItems(string $words): array;
}
