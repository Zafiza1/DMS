<?php

namespace App\Domain\Integrations\Erp\Dto;

/** Customer (SO) or supplier (PO) as the ERP names it; the code is matched with `locations.erp_partner_code` (FR-008). */
final class ErpPartner
{
    public function __construct(
        public readonly string $code,
        public readonly ?string $name,
        /** Where this document goes, when the ERP says so; tells apart the places of one partner. */
        public readonly ?string $address = null,
    ) {}
}
