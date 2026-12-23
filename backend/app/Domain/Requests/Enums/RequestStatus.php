<?php

namespace App\Domain\Requests\Enums;

enum RequestStatus: string
{
    case Draft = 'draft';
    /** Retired: no code path produces it since CR-0001 (migration 015 moves legacy rows to in_review). */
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
        return in_array($this, [self::Closed, self::Cancelled], true);
    }

    /** Statuses in which the Admin may edit, attach and (re)submit; a rejected request can be corrected (owner decision 2026-12-23). */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Revision, self::Rejected], true);
    }

    /** Statuses in which the cancel endpoint may act (API-SPEC 5.1: not for `planned`, cancel the plan first). */
    public function isCancellable(): bool
    {
        return in_array($this, [self::Draft, self::InReview, self::Revision, self::Validated], true);
    }
}
