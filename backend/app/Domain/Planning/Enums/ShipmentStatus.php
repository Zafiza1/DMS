<?php

namespace App\Domain\Planning\Enums;

enum ShipmentStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Loaded = 'loaded';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case PickedUp = 'picked_up';
    case Reconciled = 'reconciled';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
