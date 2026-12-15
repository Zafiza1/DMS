<?php

namespace App\Domain\Integrations\Erp\Dto;

final class ErpLine
{
    public function __construct(
        public readonly ?string $itemCode,
        public readonly string $description,
        public readonly string $qty,
        public readonly string $uom,
        public readonly ?string $weightKg,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'itemCode' => $this->itemCode, 'description' => $this->description, 'qty' => $this->qty,
            'uom' => $this->uom, 'weightKg' => $this->weightKg,
        ];
    }
}
