<?php

namespace App\Domain\Planning\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Superseded = 'superseded';
    case Cancelled = 'cancelled';
}
