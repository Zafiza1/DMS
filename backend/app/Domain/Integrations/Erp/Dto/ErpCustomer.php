<?php

namespace App\Domain\Integrations\Erp\Dto;

/** One customer as the ERP knows it, with its delivery addresses. */
final readonly class ErpCustomer
{
    /** @param  list<ErpCustomerAddress>  $addresses */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $address,
        public ?string $phone,
        public ?string $email,
        public bool $isActive,
        public array $addresses,
    ) {}
}
