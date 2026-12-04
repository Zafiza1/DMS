<?php

namespace App\Domain\Planning\Enums;

enum TripStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case Assigned = 'assigned';
    case Ready = 'ready';
    case InTransit = 'in_transit';
    case PartiallyCompleted = 'partially_completed';
    case Completed = 'completed';
    case Returned = 'returned';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
}
