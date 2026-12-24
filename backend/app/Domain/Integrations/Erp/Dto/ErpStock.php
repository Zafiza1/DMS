<?php

namespace App\Domain\Integrations\Erp\Dto;

/** Stock of one item in one warehouse, in the ERP's own unit. `available` is `onHand` less what the ERP reserved. */
final readonly class ErpStock
{
    public function __construct(public float $onHand, public float $reserved, public float $available, public string $uom) {}
}
