<?php

namespace Tests\Support;

/**
 * SECURITY-PLAN §5.2a: the two explicit lists the Super Admin test is built on. A permission code must be in
 * exactly one list (RbacCatalogueTest::every_permission_is_classified), so a new permission cannot be added
 * without someone deciding whether it is operational.
 */
final class RbacLists
{
    /** Super Admin must hold none of these. `field:*` and `trip:field-read` are spelled out one by one. */
    public const OPERATIONAL_PERMISSIONS = [
        'request:enter', 'request:needs-approval', 'request:validate', 'request:cancel', 'request:warnings-dismiss',
        'plan:build', 'plan:approve', 'plan_change:approve', 'plan_change:cancel', 'plan:loading-check',
        'cargo_rules:manage', 'fleet:downtime-create', 'fleet:clear-downtime',
        'readiness:needs-approval', 'readiness:record-on-behalf', 'readiness:checklist-edit', 'readiness:checklist-confirm',
        'trip:loading', 'trip:assign', 'trip:dispatch-check', 'trip:cancel', 'erp:sync', 'recon:manage',
        'field:assist', 'field:checkin', 'field:checklist', 'field:trip-start-finish', 'field:stop-events',
        'trip:field-read',
    ];

    /** Super Admin may hold these (read access, master data, administration). */
    public const NON_OPERATIONAL_PERMISSIONS = [
        // the view permissions
        'request:view', 'request:warnings', 'request:control-view', 'plan:view', 'cargo_rules:view', 'fleet:view',
        'location:view', 'customer:view', 'employee:view', 'readiness:view', 'trip:view',
        // named in the §5.2a non-operational bullet
        'fleet:manage', 'fleet:pii-view', 'location:manage', 'customer:manage', 'employee:manage', 'trip_costs:manage', 'erp:log-view', 'erp:quarantine-retry', 'erp:connection',
        'admin:users-view', 'admin:users', 'admin:roles', 'admin:role-confirm', 'admin:field-devices', 'admin:settings',
        'settings:request-types-read', 'integration:outbox', 'audit:view', 'kpi:view', 'kpi:definitions',
        'trip:events', 'trip:evidence-view',
    ];
}
