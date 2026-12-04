<?php

namespace App\Domain\Planning\Enums;

enum PlanChangeSource: string
{
    case Planner = 'planner';
    case WarehouseDeviation = 'warehouse_deviation';
    case DriverException = 'driver_exception';
}
