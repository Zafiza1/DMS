<?php

namespace App\Domain\Integrations\Erp\Dto;

/** One delivery address of an ERP customer; `label` is the ERP's name for the place. */
final readonly class ErpCustomerAddress
{
    public function __construct(
        public int $id,
        public string $label,
        public string $address,
        public ?string $contactName,
        public ?string $contactPhone,
        public bool $isActive,
    ) {}
}
