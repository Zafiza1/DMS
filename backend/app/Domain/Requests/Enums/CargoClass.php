<?php

namespace App\Domain\Requests\Enums;

/**
 * Cargo class per request line — input for hard safety constraints (FR-013).
 * Provisional list pending company HSE validation (APR-0004).
 */
enum CargoClass: string
{
    case General = 'general';
    case PressurizedGas = 'pressurized_gas';
    case LiquidGas = 'liquid_gas';
    case Hazardous = 'hazardous';
    case Fragile = 'fragile';

    /** @return string[] */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
