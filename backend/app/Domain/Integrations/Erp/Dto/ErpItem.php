<?php

namespace App\Domain\Integrations\Erp\Dto;

/** One item of the ERP's item master. */
final readonly class ErpItem
{
    public function __construct(public string $code, public string $name, public ?string $uom) {}
}
