<?php

/*
 | Data retention (PC-05, SECURITY-PLAN 6.4/6.5, DATABASE-SCHEMA 15, T-085).
 |
 | The horizons are NOT here. They are `app_settings` rows `retention.<key>` (a positive whole number of days) that
 | a Super Admin sets once the company has approved a policy (APR-0009: nothing is deleted until a policy is set).
 | A missing, zero, negative or non-numeric value means "no policy": the step deletes nothing.
 | `proposed` is the documented proposal, for the setup runbook and the tests; it is never applied on its own.
 */
return [
    // Connection of the retention jobs. null = `pgsql_owner` (dms_owner) on PostgreSQL, the default connection
    // elsewhere. Append-only rows can only be deleted by the table owner (migration 021), never by dms_app.
    'connection' => env('RETENTION_DB_CONNECTION'),

    // false where the app process holds no owner credentials (Cloud Run, APR-0017): `dms:retention-prune` then runs
    // as its own job with the dms_owner password instead of from the app's scheduler.
    'in_app_scheduler' => (bool) env('RETENTION_IN_APP_SCHEDULER', true),

    'proposed' => [
        'photos_days' => 365,          // photos: 12 months after the trip is closed
        'signatures_days' => 730,      // signatures: 24 months after the trip is closed
        'crew_pii_days' => 365,        // crew PII: employment end + 12 months
        'erp_items_days' => 90,        // erp_sync_run_items (ADR-0005 D8)
        'erp_runs_days' => 180,        // erp_sync_runs (ADR-0005 D8)
    ],

    // Trip statuses that count as "closed" for the photo and signature clocks.
    'closed_trip_statuses' => ['completed', 'returned', 'closed', 'cancelled'],

    // Expired Sanctum tokens are deleted this many hours after expires_at (DATABASE-SCHEMA 15: 7 days).
    'token_grace_hours' => 168,
];
