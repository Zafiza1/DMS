<?php

namespace App\Domain\Planning\Enums;

enum TripJobStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case PickedUp = 'picked_up';
    case Partial = 'partial';
    case Failed = 'failed';
    case Deferred = 'deferred';
    case Escalated = 'escalated';
    case Cancelled = 'cancelled';
}
