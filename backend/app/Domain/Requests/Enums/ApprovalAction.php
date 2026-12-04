<?php

namespace App\Domain\Requests\Enums;

enum ApprovalAction: string
{
    case Approve = 'approve';
    case Reject = 'reject';
    case Revision = 'revision';
    case EmergencyApprove = 'emergency_approve';
    case Validate = 'validate';
}
