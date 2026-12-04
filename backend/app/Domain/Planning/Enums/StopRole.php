<?php

namespace App\Domain\Planning\Enums;

enum StopRole: string
{
    case Depot = 'depot';
    case Pickup = 'pickup';
    case Delivery = 'delivery';
    case ServicePoint = 'service_point';
    case Return = 'return';
}
