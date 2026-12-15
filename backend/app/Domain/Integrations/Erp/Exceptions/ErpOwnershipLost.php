<?php

namespace App\Domain\Integrations\Erp\Exceptions;

use RuntimeException;

/** The run no longer owns the cursor (taken over and closed as RUN_ABANDONED): stop without writing anything more. */
class ErpOwnershipLost extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('RUN_ABANDONED');
    }
}
