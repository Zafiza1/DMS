<?php

namespace App\Domain\Integrations\Erp\Exceptions;

use RuntimeException;

/** An active (`queued` or `running`, not stale) run exists for the system; T-072 maps this to 409 SYNC_IN_PROGRESS. */
class ErpSyncInProgress extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('SYNC_IN_PROGRESS');
    }
}
