<?php

return [
    /*
     * Four-eyes for privileged user administration (SECURITY-PLAN 4.5, APR-0011/0012). Off by owner decision
     * (APR-0018): role changes and Manager/Super Admin credential or status changes apply at once, audited and
     * notified to the Manager and all Super Admins. Set DMS_ADMIN_FOUR_EYES=true to require a second person again.
     */
    'four_eyes' => (bool) env('DMS_ADMIN_FOUR_EYES', false),
];
