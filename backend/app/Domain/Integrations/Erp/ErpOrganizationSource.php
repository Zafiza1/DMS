<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Dto\ErpEmployee;
use App\Domain\Integrations\Erp\Dto\ErpWarehouse;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;

/** An ERP that lists the company's own sites and employees. */
interface ErpOrganizationSource
{
    /**
     * @return list<ErpWarehouse> a site has the fields of a warehouse
     *
     * @throws ErpAdapterException
     */
    public function sites(): array;

    /**
     * @return list<ErpEmployee>
     *
     * @throws ErpAdapterException
     */
    public function employees(): array;
}
