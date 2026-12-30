<?php

namespace App\Domain\Integrations\Erp\Dto;

final class ErpEmployee
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $position,
        public readonly ?string $department,
        public readonly ?string $siteCode,
        public readonly bool $isActive,
        public readonly ?string $phone = null,
    ) {}
}
