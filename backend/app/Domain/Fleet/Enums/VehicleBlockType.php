<?php

namespace App\Domain\Fleet\Enums;

enum VehicleBlockType: string
{
    case Maintenance = 'maintenance';
    case Downtime = 'downtime';
}
