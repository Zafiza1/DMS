<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;

/** An ERP adapter that can also tell the stock of an item in a warehouse. */
interface ErpStockSource
{
    /**
     * @return ErpStock|null null when the ERP has no such item in that warehouse
     *
     * @throws ErpAdapterException
     */
    public function stock(string $itemCode, string $warehouseCode): ?ErpStock;
}
