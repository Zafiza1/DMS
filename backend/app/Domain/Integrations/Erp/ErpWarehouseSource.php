<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;

/** An ERP adapter that can also list the company's warehouses. */
interface ErpWarehouseSource
{
    /**
     * @return list<ErpWarehouse>
     *
     * @throws ErpAdapterException
     */
    public function warehouses(): array;
}
