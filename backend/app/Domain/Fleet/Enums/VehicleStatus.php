<?php

namespace App\Domain\Fleet\Enums;

enum VehicleStatus: string
{
    case Available = 'available';
    case Assigned = 'assigned';
    case Maintenance = 'maintenance';
    case Downtime = 'downtime';
    case Retired = 'retired';
}
