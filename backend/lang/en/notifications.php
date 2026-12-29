<?php

/*
 | English texts of in-app notifications (T-010). Keys are the `event` of the stored notification; `:code` is the
 | request, plan or role-change code. Events without a text here fall back to `fallback`.
 */

return [
    'fallback' => 'There is a new update',
    'events' => [
        'request.submitted' => 'Request :code is waiting for your validation',
        'request.validated' => 'Request :code was validated',
        'request.rejected' => 'Request :code was rejected',
        'request.revision' => 'Request :code was sent back for revision',
        'plan.submitted' => 'Plan :code is waiting for your approval',
        'plan.approved' => 'Plan :code was approved',
        'plan.rejected' => 'Plan :code was rejected and is a draft again',
        'plan_change.requested' => 'A change to plan :code is waiting for your decision',
        'plan_change.approved' => 'The change to plan :code was approved',
        'plan_change.rejected' => 'The change to plan :code was rejected',
        'plan_change.cancelled' => 'The change to plan :code was withdrawn',
        // T-084: `:code` carries the rule and its summary, or the weekly headline numbers.
        'security.alert' => 'Security alert :code',
        'security.weekly_report' => 'Weekly access report :code',
    ],
];
