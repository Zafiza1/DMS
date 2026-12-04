<?php

namespace App\Domain\Requests\Enums;

enum RequestStatus: string
{
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case Validated = 'validated';
    case Revision = 'revision';
    case Rejected = 'rejected';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Reconciliation = 'reconciliation';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Cancelled, self::Rejected], true);
    }
}
