<?php

namespace App\Domain\Integrations\Erp;

/** An ERP that names the account which made each sales order. */
interface ErpOrderAuthorSource
{
    /** @return array<string, string> name of the account by order number, for every order since the go-live date */
    public function orderAuthors(): array;
}
