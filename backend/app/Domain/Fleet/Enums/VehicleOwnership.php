<?php

namespace App\Domain\Fleet\Enums;

enum VehicleOwnership: string
{
    case Own = 'own';
    case Rental = 'rental';
    case Vendor = 'vendor';
}
