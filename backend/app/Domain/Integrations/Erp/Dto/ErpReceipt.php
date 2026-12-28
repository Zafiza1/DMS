<?php

namespace App\Domain\Integrations\Erp\Dto;

/** How far a purchase order has come in at the warehouse according to the ERP. */
final readonly class ErpReceipt
{
    public const PARTIAL = 'partial';

    public const FULL = 'full';

    /** Ended in the ERP without (all) goods coming in. */
    public const CLOSED = 'closed';

    /** @param list<string> $outstanding what is still to come, in words, for a partial receipt */
    public function __construct(public string $state, public array $outstanding = []) {}
}
