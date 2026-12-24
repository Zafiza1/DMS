<?php

namespace App\Domain\Integrations\Erp\Dto;

/** One warehouse as the ERP knows it; `code` is its stable key there. */
final readonly class ErpWarehouse
{
    public function __construct(public string $code, public string $name, public ?string $address, public bool $isActive) {}
}
