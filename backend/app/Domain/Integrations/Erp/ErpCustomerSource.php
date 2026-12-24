<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Dto\ErpCustomer;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;

/** An ERP adapter that can also list the customers and their delivery addresses. */
interface ErpCustomerSource
{
    /**
     * @return list<ErpCustomer>
     *
     * @throws ErpAdapterException
     */
    public function customers(): array;
}
