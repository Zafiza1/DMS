<?php

namespace App\Domain\Identity\Rbac;

use App\Domain\Identity\Models\Role;

/**
 * The permission catalogue and the role to permission matrix (SECURITY-PLAN §5.1, §5.2, §5.2a; T-049).
 *
 * This is the single source for the seeder. RbacCatalogueTest compares it, row by row, with the table in
 * docs/security/SECURITY-PLAN.md, so the two cannot drift. Cells read as: Y, v (read only), SoD and own
 * grant the code; the per-record rule (own record, separation of duties) is enforced in the Policy, not here.
 * Retired roles hold nothing and never appear in this matrix.
 */
final class PermissionCatalogue
{
    /**
     * code => [meaning, roles that hold it].
     *
     * @var array<string, array{0: string, 1: list<string>}>
     */
    public const PERMISSIONS = [
        'request:view' => ['List, read, history, schedule board, filters', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'request:enter' => ['Create, edit draft or revision, submit, complete ERP draft, cancel own draft, add location from request form', [Role::DIST_ADMIN]],
        'request:needs-approval' => ['Own submissions wait for validation; without it a submitted request is validated at once (never applies to Super Admin)', [Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'request:validate' => ['Validate, return for revision, reject, set operational priority', [Role::MANAGER, Role::SUPERVISOR]],
        'request:cancel' => ['Cancel a request in any non-terminal state', [Role::MANAGER, Role::SUPERVISOR]],
        'request:warnings' => ['View ERP and readiness warnings, including the cross-request feed', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'request:warnings-dismiss' => ['Acknowledge (dismiss) a warning', [Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'request:control-view' => ['Manual-intake control view (FR-003a)', [Role::SUPER_ADMIN, Role::MANAGER]],
        'plan:view' => ['Read plans, versions, changes, pool', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'plan:build' => ['Create, edit draft, allocate, validate, submit, cancel draft plan; raise plan change', [Role::MANAGER, Role::SUPERVISOR]],
        'plan:approve' => ['Approve or reject plan; cancel an `active` plan', [Role::MANAGER]],
        'plan_change:approve' => ['Decide plan change', [Role::MANAGER]],
        'plan:loading-check' => ['Record the loading check', [Role::SUPERVISOR]],
        'plan_change:cancel' => ['Withdraw own plan change request', [Role::MANAGER, Role::SUPERVISOR]],
        'trip_costs:manage' => ['Edit crew allowance per region and fuel prices', [Role::SUPER_ADMIN, Role::MANAGER]],
        'cargo_rules:view' => ['Read cargo rules', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'cargo_rules:manage' => ['Edit rules (never add or delete; HSE reference gate)', [Role::MANAGER]],
        'fleet:view' => ['Vehicles, availability, documents status, crew list (masked PII)', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'fleet:manage' => ['Create/edit vehicles, crew, documents, leave; status `maintenance`, `retired`, `available` (never `downtime`)', [Role::SUPER_ADMIN, Role::SUPERVISOR]],
        'fleet:clear-downtime' => ['Clear a `downtime` block (note ≥ 10 chars)', [Role::SUPERVISOR]],
        'fleet:downtime-create' => ['Create a `downtime` block by hand', [Role::SUPERVISOR]],
        'fleet:pii-view' => ['See crew phone, KTP and SIM number, ID/SIM photos (masked by default; reveal audited)', [Role::SUPER_ADMIN, Role::SUPERVISOR]],
        'location:view' => ['Read locations', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'location:manage' => ['Add, edit, deactivate locations', [Role::SUPER_ADMIN, Role::SUPERVISOR]],
        'customer:view' => ['Read the customer master', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'customer:manage' => ['Add, edit, deactivate customers', [Role::SUPER_ADMIN, Role::SUPERVISOR]],
        'employee:view' => ['Read the employee master (incl. phone and e-mail)', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'employee:manage' => ['Add, edit, deactivate employees', [Role::SUPER_ADMIN, Role::SUPERVISOR]],
        'readiness:view' => ['Readiness status, warnings, checklist template', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'readiness:needs-approval' => ['Trips of own submitted plans need the loading check before they start; without it the check is skipped (never applies to Super Admin)', [Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'readiness:record-on-behalf' => ['Web check-in on behalf of crew without device', [Role::SUPERVISOR]],
        'readiness:checklist-edit' => ['Edit checklist template items and labels; propose a change of a `critical` flag', [Role::SUPERVISOR]],
        'readiness:checklist-confirm' => ['Confirm a critical-flag change of the template', [Role::MANAGER]],
        'erp:sync' => ['"Sync now"', [Role::MANAGER, Role::DIST_ADMIN]],
        'erp:log-view' => ['Sync runs, status, quarantine list', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'erp:quarantine-retry' => ['Retry quarantined document', [Role::SUPER_ADMIN, Role::MANAGER]],
        'erp:connection' => ['Read (secret write-only), change, test connection', [Role::SUPER_ADMIN]],
        'admin:users-view' => ['Read users, roles and role changes (APR-0011)', [Role::SUPER_ADMIN, Role::MANAGER]],
        'admin:users' => ['Create, update, deactivate users, reset password, link crew', [Role::SUPER_ADMIN]],
        'admin:roles' => ['Request role change', [Role::SUPER_ADMIN]],
        'admin:role-confirm' => ['Confirm, reject role or credential change (APR-0011: Super Admin or Manager)', [Role::SUPER_ADMIN, Role::MANAGER]],
        'admin:field-devices' => ['Revoke a field device ‡ (API-SPEC only; no CR basis)', [Role::SUPER_ADMIN, Role::SUPERVISOR]],
        'field:assist' => ['Assist shared phone', [Role::SUPERVISOR]],
        'admin:settings' => ['Change request types and other settings', [Role::SUPER_ADMIN]],
        'settings:request-types-read' => ['Read the request type list (needed by the request form)', [Role::SUPER_ADMIN, Role::DIST_ADMIN]],
        'integration:outbox' => ['Outbox list and replay', [Role::SUPER_ADMIN]],
        'audit:view' => ['Audit log (incl. role changes, expiry edits, downtime clears, discards, assist wipes)', [Role::SUPER_ADMIN, Role::MANAGER]],
        'kpi:view' => ['KPI and reports', [Role::SUPER_ADMIN, Role::MANAGER]],
        'kpi:definitions' => ['Read versioned KPI formulas', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'recon:manage' => ['Reconciliation and POD', [Role::MANAGER, Role::DIST_ADMIN]],
        'trip:view' => ['Trip board, trip detail', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN]],
        'trip:events' => ['Supervisor review read: accepted and rejected events with codes, discard notices, flags (`onBehalf`, `lateAfterTokenExpiry`, `uploadedByAssist`), review status', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR]],
        'trip:evidence-view' => ['View evidence photos and signatures', [Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR]],
        'trip:loading' => ['Record warehouse stock and loaded quantities of a trip; buy a shortage from a supplier', [Role::DIST_ADMIN]],
        'trip:assign' => ['Assign vehicle, crew, schedule, stop order to a trip', [Role::MANAGER, Role::SUPERVISOR]],
        'trip:dispatch-check' => ['Verify loading and documents, set trip `Ready`', [Role::MANAGER, Role::SUPERVISOR]],
        'trip:cancel' => ['Cancel a trip that has not started', [Role::MANAGER, Role::SUPERVISOR]],
        'trip:field-read' => ['Own trips and detail', [Role::DRIVER, Role::HELPER]],
        'field:checkin' => ['Check in on own trip (and for a login-less helper on same trip: driver only)', [Role::DRIVER, Role::HELPER]],
        'field:checklist' => ['Pre-trip checklist', [Role::DRIVER]],
        'field:trip-start-finish' => ['Start, finish trip', [Role::DRIVER]],
        'field:stop-events' => ['Arrival, completion, departure, evidence', [Role::DRIVER, Role::HELPER]],
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::PERMISSIONS);
    }

    /**
     * Codes a user of this channel may hold (APR-0018): field codes are those only Driver and Helper hold by default;
     * every other code is a web code. A per-user grant outside the user's channel is ignored.
     *
     * @return list<string>
     */
    public static function forChannel(string $channel): array
    {
        $field = array_keys(array_filter(self::PERMISSIONS, fn (array $row) => $row[1] !== [] && array_diff($row[1], Role::FIELD) === []));

        return $channel === 'field' ? $field : array_values(array_diff(self::codes(), $field));
    }

    /** @return array<string, list<string>> role code => permission codes, for the six active roles. */
    public static function matrix(): array
    {
        $matrix = array_fill_keys(Role::ACTIVE, []);
        foreach (self::PERMISSIONS as $code => [, $roles]) {
            foreach ($roles as $role) {
                $matrix[$role][] = $code;
            }
        }

        return $matrix;
    }
}
