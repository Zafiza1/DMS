<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Models\Role;

/**
 * T-050: the RBAC route matrix as DATA, in one place. Derived from SECURITY-PLAN §5.1 (permission codes), §5.1a
 * (corrections that win over API-SPEC) and §4.2/§4.3 (token abilities); API-SPEC §3/§4 for statuses and error codes.
 * The matrix is authoritative: where the code disagrees, the row keeps the documented expectation and carries a
 * `gap` id (see GAPS), so the case is reported incomplete (not green, not red) until production catches up. A gap
 * whose mismatch has disappeared fails the suite, so a fixed gap cannot be forgotten.
 *
 * A route is "METHOD uri" with the `/api/v1` prefix removed, one row per HTTP method (HEAD and OPTIONS are ignored).
 *
 * Row:   kind    public | auth_any | office_any | office  (see KINDS)
 *        perm    SECURITY-PLAN permission code (documentation; the roles are what is asserted)
 *        group   'planning' rows are run by PlanningRbacMatrixTest (exact success statuses), the rest by RouteRbacMatrixTest
 *        cases   one or more of: label, roles, with, payload, ok, denied, gap
 *
 * Case:  roles   active role codes that must reach the action (not 401/403/405/5xx), or ACTIVE for every active user
 *        with    fixture request, see RbacFixtures::build()
 *        payload payload key, see RbacFixtures::payload() (default none)
 *        ok      exact success status for the allowed roles (null: anything except 401/403/405/5xx)
 *        denied  status for every other principal (default 403; 404 for object scope such as a field user's own trips)
 *        gap     key of GAPS when the code does not yet do what the plan says
 *
 * Principals outside `roles` (the other active roles, the seven retired roles) must get `denied`; a deactivated user
 * must get 401 or 403; an anonymous caller must get 401.
 *
 * ADDING A ROUTE: add one row here, in the same change. The coverage test names every route that has no row.
 */
final class RbacMatrix
{
    public const KINDS = [
        'public' => 'no token (login); throttled',
        'erp_key' => 'no user at all: only the ERP status key (401 for everyone else); throttled',
        'auth_any' => 'any valid token whatever its ability (/auth/me, /auth/logout)',
        'office_any' => 'abilities:web, no permission (any role): change-password',
        'office' => 'abilities:web plus a permission from SECURITY-PLAN 5.1',
    ];

    /** Every active user, whatever the role (kinds auth_any and office_any). */
    public const ACTIVE = '*active';

    private const SA = Role::SUPER_ADMIN;

    private const MG = Role::MANAGER;

    private const SV = Role::SUPERVISOR;

    private const DA = Role::DIST_ADMIN;

    private const DR = Role::DRIVER;

    private const HP = Role::HELPER;

    /** The four web roles. */
    private const WEB4 = [self::SA, self::MG, self::SV, self::DA];

    /**
     * Known code versus plan differences. Findings, not production changes (T-050 rule): each is reported in the
     * T-050 report and owned by the task named here. The matrix row keeps the documented expectation.
     *
     * @var array<string, string>
     */
    public const GAPS = [
    ];

    /** Gap ids that are asserted outside the route rows (the rows check only the gaps they carry). */
    public const GAPS_OUTSIDE_ROWS = [];

    /** Routes that are not part of the API surface under test, with the reason. */
    public const IGNORED_ROUTES = [
        'GET /' => 'web welcome page',
        'POST /field/assist/upload-queue' => 'field-assist token only (T-076, tests/Feature/Field/Assist/FieldAssistTest: wrong token kinds, wrong device, expired, ended session)',
        'POST /field/assist/wipe-confirmation' => 'field-assist token only (T-076, tests/Feature/Field/Assist/FieldAssistTest)',
        'GET /up' => 'framework health probe',
        'GET /storage/{path}' => 'framework local-disk file server (dev only, signed)',
        'PUT /storage/{path}' => 'framework local-disk file server (dev only, signed)',
        'GET /sanctum/csrf-cookie' => 'Sanctum SPA cookie bootstrap, no data',
        'POST /_boost/browser-logs' => 'dev-only Laravel Boost route (not registered in production)',
    ];

    /**
     * R-1 (SECURITY-PLAN 5.1 `recon:manage`, deny by absence): reconciliation, POD, shipment and Surat Jalan routes are NOT
     * registered until the warehouse module is built. RouteRbacMatrixTest asserts that no registered URI matches this
     * pattern. When the module lands, that test fails on purpose: remove the pattern, promote WAREHOUSE_PENDING into
     * routes() and enforce it. Voiding a Surat Jalan is Manager only (recon:manage holders are manager and dist_admin;
     * void is narrowed to manager), every other role 403.
     */
    public const ABSENT_URI_PATTERN = '/surat-?jalan|delivery-order|reconcil|\bvoid|shipments|\bpod\b/i';

    /** Documented rows for the later warehouse module (absent today, see ABSENT_URI_PATTERN). Not enforced. */
    public const WAREHOUSE_PENDING = [
        'POST /surat-jalan/{id}/void' => ['perm' => 'recon:manage (void: manager only)', 'roles' => [Role::MANAGER], 'denied' => 403],
    ];

    /**
     * Routes the plan documents but no branch has merged yet (T-052 auth, T-054 cutover, T-056 intake, field API ...).
     * While unregistered they are skipped. The moment the route exists the coverage test fails until the row moves
     * into `routes()` as an enforced row. The field rows document the object scope: another user's trip is 404.
     *
     * @return array<string, array{task: string, perm: string, roles: list<string>, denied: int, note: string}>
     */
    public static function pending(): array
    {
        return [
            // ST-01 routes (SECURITY-PLAN ST-01): enforced the moment each route exists (pending rows are promoted, see the coverage test).
            'GET /trips/{id}' => ['task' => 'T-0xx trips', 'perm' => 'trip:view', 'roles' => self::WEB4, 'denied' => 403, 'note' => 'abilities:web; drivers use GET /field/trips/{id}'],
            'POST /trips/{id}/dispatch-check' => ['task' => 'T-0xx trips', 'perm' => 'plan:loading-check', 'roles' => [self::MG, self::SV], 'denied' => 403, 'note' => 'abilities:web'],
            'POST /trips/{id}/depart' => ['task' => 'T-0xx trips', 'perm' => 'trip correction', 'roles' => [self::SV], 'denied' => 403, 'note' => 'web correction by supervisor only; the driver departs through the field trip.start event'],
            'POST /trips/{id}/return' => ['task' => 'T-0xx trips', 'perm' => 'trip correction', 'roles' => [self::SV], 'denied' => 403, 'note' => 'web correction by supervisor only; the driver returns through the field trip.finish event'],
            'GET /audit-logs' => ['task' => 'T-0xx audit', 'perm' => 'audit:view', 'roles' => [self::SA, self::MG], 'denied' => 403, 'note' => 'abilities:web'],
            'GET /reports/kpis/definitions' => ['task' => 'T-0xx reports', 'perm' => 'kpi:definitions', 'roles' => self::WEB4, 'denied' => 403, 'note' => 'R-4: the four web roles (not "all"); field roles 403, anonymous 401'],
        ];
    }

    /**
     * The enforced rows. Key "METHOD uri" without /api/v1.
     *
     * @return array<string, array{kind: string, perm: string, group: string, cases: list<array<string, mixed>>}>
     */
    public static function routes(): array
    {
        $W4 = self::WEB4;
        $MS = [self::MG, self::SV];
        $SS = [self::SA, self::SV];

        return [
            // ----- auth (API-SPEC §3) -----
            'POST /auth/login' => self::row('public', '-', 'office', [['label' => 'anonymous', 'roles' => []]]),
            'POST /auth/field-login' => self::row('public', '-', 'office', [['label' => 'anonymous', 'roles' => []]]),
            'POST /auth/logout' => self::row('auth_any', '-', 'office', [['roles' => [self::ACTIVE]]]),
            'GET /auth/me' => self::row('auth_any', '-', 'office', [['roles' => [self::ACTIVE]]]),
            'POST /auth/change-password' => self::row('office_any', '-', 'office', [['roles' => [self::ACTIVE]]]),

            // ----- in-app notifications (T-010): own rows, any role -----
            'GET /notifications' => self::row('office_any', '-', 'office', [['roles' => [self::ACTIVE], 'ok' => 200]]),
            'GET /notifications/unread-count' => self::row('office_any', '-', 'office', [['roles' => [self::ACTIVE], 'ok' => 200]]),
            'POST /notifications/read-all' => self::row('office_any', '-', 'office', [['roles' => [self::ACTIVE], 'ok' => 200]]),
            'POST /notifications/{notification}/read' => self::row('office_any', '-', 'office', [['roles' => [self::ACTIVE], 'ok' => 404]]),

            // ----- schedule board (T-069) -----
            'GET /schedule-board' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200, 'payload' => 'schedule-board']]),

            // ----- T-076: supervisor assist and event reviews -----
            'POST /auth/field-assist' => self::row('public', 'field:assist', 'office', [['label' => 'anonymous', 'roles' => []]]),
            'GET /trips/{trip}/events' => self::row('office', 'trip:events', 'office', [['roles' => [self::SA, self::MG, self::SV], 'ok' => 200]]),
            'POST /trips/{trip}/events/{clientEventId}/review' => self::row('office', 'trip:events (APR-0018: every holder may decide)', 'office', [['roles' => [self::SA, self::MG, self::SV], 'ok' => 404]]),
            // ----- trip evidence (T-075, SR-47): role first, then the lookup; an unknown upload is 404 -----
            'GET /trips/{trip}/evidence/{upload}' => self::row('office', 'trip:evidence-view', 'office', [['roles' => [self::SA, self::MG, self::SV], 'ok' => 404]]),

            // ----- departments lookup (T-078 follow-up) -----
            'GET /departments' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            // ----- request-types lookup (G-02 closed: like /departments, request:view or the settings read) -----
            'GET /request-types' => self::row('office', 'request:view | settings:request-types-read', 'office', [['roles' => $W4, 'ok' => 200]]),

            // ----- requests (request:*) -----
            'GET /requests' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'POST /requests' => self::row('office', 'request:enter', 'office', [['roles' => [self::DA], 'ok' => 422]]),
            'GET /requests/{distributionRequest}' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'PATCH /requests/{distributionRequest}' => self::row('office', 'request:enter', 'office', [
                ['label' => 'own revision request', 'roles' => [self::DA], 'with' => ['request' => ['status' => 'revision', 'owner' => self::DA]], 'payload' => 'request_patch', 'ok' => 200],
            ]),
            'PUT /requests/{distributionRequest}' => self::row('office', 'request:enter', 'office', [
                ['label' => 'own revision request', 'roles' => [self::DA], 'with' => ['request' => ['status' => 'revision', 'owner' => self::DA]], 'payload' => 'request_patch', 'ok' => 200],
            ]),
            'POST /requests/{distributionRequest}/submit' => self::row('office', 'request:enter', 'office', [
                ['label' => 'own revision request', 'roles' => [self::DA], 'with' => ['request' => ['status' => 'revision', 'owner' => self::DA]], 'ok' => 422],
            ]),
            'POST /requests/{distributionRequest}/decide' => self::row('office', 'retired (410 ENDPOINT_RETIRED)', 'office', [
                ['label' => 'retired for every role', 'roles' => [], 'denied' => 410, 'with' => ['request' => ['status' => 'submitted']]],
            ]),
            'POST /requests/{distributionRequest}/validate' => self::row('office', 'request:validate', 'office', [
                ['label' => 'in review, other requester', 'roles' => $MS, 'with' => ['request' => ['status' => 'in_review']], 'ok' => 422],
            ]),
            'POST /requests/{distributionRequest}/emergency-approve' => self::row('office', 'retired (410 ENDPOINT_RETIRED)', 'office', [
                ['label' => 'retired for every role', 'roles' => [], 'denied' => 410, 'with' => ['request' => ['status' => 'submitted', 'emergency' => true]]],
            ]),
            // request:cancel is Manager and Supervisor (any cancellable request); dist_admin only their OWN DRAFT (SP 5.1; G-03 is closed).
            'POST /requests/{distributionRequest}/cancel' => self::row('office', 'request:cancel', 'office', [
                ['label' => 'validated request of someone else', 'roles' => $MS, 'ok' => 200, 'payload' => 'request_cancel', 'with' => ['request' => ['status' => 'validated']]],
                ['label' => 'dist_admin on own non-draft request (own DRAFT only)', 'roles' => $MS, 'ok' => 200, 'payload' => 'request_cancel', 'with' => ['request' => ['status' => 'validated', 'owner' => self::DA]]],
                ['label' => 'dist_admin on own DRAFT', 'roles' => [self::MG, self::SV, self::DA], 'ok' => 200, 'payload' => 'request_cancel', 'with' => ['request' => ['status' => 'draft', 'owner' => self::DA]]],
            ]),
            'GET /requests/{distributionRequest}/delivery' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'POST /requests/{distributionRequest}/close' => self::row('office', 'request:validate', 'office', [
                ['label' => 'delivered, without the quantities', 'roles' => $MS, 'with' => ['request' => ['status' => 'reconciliation']], 'ok' => 422],
            ]),
            'GET /requests/erp-items' => self::row('office', 'request:enter', 'office', [['roles' => [self::DA], 'ok' => 422]]),
            'GET /requests/summary' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /requests/history' => self::row('office', 'request:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /trips' => self::row('office', 'plan:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /reports/kpis' => self::row('office', 'kpi:view', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200]]),
            'GET /requests/control-view' => self::row('office', 'request:control-view', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200]]),
            'GET /requests/{distributionRequest}/warnings' => self::row('office', 'request:warnings', 'office', [['roles' => $W4, 'ok' => 200]]),
            // The code in the path is made up, so an allowed role gets 404.
            'POST /requests/{distributionRequest}/warnings/{code}/dismiss' => self::row('office', 'request:warnings-dismiss', 'office', [['roles' => [self::MG, self::SV, self::DA], 'ok' => 404]]),
            'POST /requests/{distributionRequest}/attachments' => self::row('office', 'request:enter (own request or ERP draft)', 'office', [
                ['label' => 'own revision request, with file', 'roles' => [self::DA], 'ok' => 201, 'payload' => 'upload', 'with' => ['request' => ['status' => 'revision', 'owner' => self::DA]]],
            ]),
            'POST /requests/{distributionRequest}/locations' => self::row('office', 'request:enter', 'office', [
                ['label' => 'own revision request', 'roles' => [self::DA], 'with' => ['request' => ['status' => 'revision', 'owner' => self::DA]], 'ok' => 422, 'payload' => 'location_create'],
            ]),
            'GET /requests/attachments/{attachment}/download' => self::row('office', 'request:view', 'office', [
                ['roles' => $W4, 'ok' => 200, 'with' => ['attachment' => true]],
            ]),

            // ----- locations (location:*) -----
            'GET /locations' => self::row('office', 'location:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /locations/{location}' => self::row('office', 'location:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'POST /locations' => self::row('office', 'location:manage', 'office', [['roles' => $SS, 'ok' => 422, 'payload' => 'location_create']]),
            'PATCH /locations/{location}' => self::row('office', 'location:manage', 'office', [['roles' => $SS, 'ok' => 200, 'payload' => 'location_patch']]),
            'POST /locations/migrate-from-requests' => self::row('office', 'location:manage (super_admin only)', 'office', [['roles' => [self::SA], 'ok' => 200]]),

            // ----- customer and employee masters -----
            'GET /customers' => self::row('office', 'customer:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /customers/{customer}' => self::row('office', 'customer:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'POST /customers' => self::row('office', 'customer:manage', 'office', [['roles' => $SS, 'ok' => 422]]),
            'PATCH /customers/{customer}' => self::row('office', 'customer:manage', 'office', [['roles' => $SS, 'ok' => 200]]),
            'GET /employees' => self::row('office', 'employee:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /employees/{employee}' => self::row('office', 'employee:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'POST /employees' => self::row('office', 'employee:manage', 'office', [['roles' => $SS, 'ok' => 422]]),
            'PATCH /employees/{employee}' => self::row('office', 'employee:manage', 'office', [['roles' => $SS, 'ok' => 200]]),

            // ----- fleet (fleet:*), planning group: exact statuses -----
            'GET /vehicles' => self::row('office', 'fleet:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            'GET /vehicles/{vehicle}' => self::row('office', 'fleet:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            'GET /vehicles/{vehicle}/availability' => self::row('office', 'fleet:view', 'planning', [['roles' => $W4, 'ok' => 200, 'payload' => 'availability']]),
            'POST /vehicles' => self::row('office', 'fleet:manage', 'planning', [['roles' => $SS, 'ok' => 201, 'payload' => 'vehicle_create']]),
            'PATCH /vehicles/{vehicle}' => self::row('office', 'fleet:manage', 'planning', [['roles' => $SS, 'ok' => 200, 'payload' => 'vehicle_patch']]),
            'POST /vehicles/{vehicle}/status' => self::row('office', 'fleet:manage / fleet:downtime-create', 'planning', [
                ['label' => 'maintenance', 'roles' => $SS, 'ok' => 200, 'payload' => 'vehicle_status'],
                ['label' => 'downtime (supervisor only, §5.1a)', 'roles' => [self::SV], 'ok' => 200, 'payload' => 'vehicle_downtime'],
            ]),
            // ----- trips (T-063; TripPolicy: trip:assign / trip:cancel, a trip of an ACTIVE plan is Manager only, R-2) -----
            'GET /work-orders' => self::row('office', 'trip:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /work-orders/{trip}' => self::row('office', 'trip:view', 'office', [['roles' => $W4, 'ok' => 200, 'with' => ['plan' => 'active']]]),
            'GET /work-orders/{trip}/crew-options' => self::row('office', 'trip:assign', 'office', [['roles' => $MS, 'ok' => 200, 'with' => ['plan' => 'active']]]),
            'PUT /work-orders/{trip}/crew' => self::row('office', 'trip:assign', 'office', [['roles' => $MS, 'ok' => 200, 'payload' => 'work_order_crew', 'with' => ['plan' => 'active']]]),
            'GET /attendance' => self::row('office', 'fleet:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'PUT /attendance/{crewMember}' => self::row('office', 'trip:assign', 'office', [['roles' => $MS, 'ok' => 200, 'payload' => 'attendance']]),
            'POST /trips/{trip}/assign' => self::row('office', 'trip:assign', 'office', [['roles' => $MS, 'ok' => 200, 'payload' => 'trip_assign', 'with' => ['plan' => 'draft']]]),
            'POST /trips/{trip}/cancel' => self::row('office', 'trip:cancel (+ plan:approve when the plan is active)', 'office', [
                ['label' => 'trip of a pending plan', 'roles' => $MS, 'ok' => 200, 'payload' => 'trip_cancel', 'with' => ['plan' => 'pending', 'trips' => 2]],
                ['label' => 'trip of an active plan (manager only)', 'roles' => [self::MG], 'ok' => 200, 'payload' => 'trip_cancel', 'with' => ['plan' => 'active', 'trips' => 2]],
            ]),

            // T-067 day-of readiness. Loading check: the matrix rewrites the plan's builder to another user (see RunsRbacMatrix::build), so
            // the Supervisor passes SOD-05 and reaches validation; the fixture carries general cargo, which needs no check (422 after authorization).
            'PUT /plans/{plan}/loading-check' => self::row('office', 'plan:loading-check (SOD-05 inside the service)', 'office', [['roles' => [self::SV], 'ok' => 422, 'payload' => 'loading_check', 'with' => ['plan' => 'active', 'plan_builder' => 'other']]]),
            'GET /readiness/trips/{trip}' => self::row('office', 'readiness:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /readiness/trips/{trip}/loading' => self::row('office', 'readiness:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'GET /readiness/trips/{trip}/loading/stock' => self::row('office', 'trip:loading', 'office', [['roles' => [self::DA], 'ok' => 200]]),
            'PUT /readiness/trips/{trip}/loading' => self::row('office', 'trip:loading', 'office', [['roles' => [self::DA], 'ok' => 422]]),
            'POST /readiness/trips/{trip}/loading/purchase' => self::row('office', 'trip:loading and request:enter', 'office', [['roles' => [self::DA], 'ok' => 422]]),
            'POST /readiness/trips/{trip}/check-in' => self::row('office', 'readiness:record-on-behalf', 'office', [['roles' => [self::SV], 'ok' => 201, 'payload' => 'check_in', 'with' => ['plan' => 'active']]]),
            'GET /readiness/checklist-template' => self::row('office', 'readiness:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'PUT /readiness/checklist-template' => self::row('office', 'readiness:checklist-edit (supervisor only; super_admin 403)', 'office', [['roles' => [self::SV], 'ok' => 200, 'payload' => 'template_edit']]),
            'POST /readiness/checklist-template/changes/{templateChange}/confirm' => self::row('office', 'readiness:checklist-confirm (manager only, SOD-18)', 'office', [['roles' => [self::MG], 'ok' => 200]]),

            // T-064 vehicle backend. Documents follow FleetPolicy: view = fleet:view, upload and delete = fleet:manage.
            // The empty upload fails validation (422) AFTER authorization, so 422 proves the role passed.
            'POST /vehicles/{vehicle}/documents' => self::row('office', 'fleet:manage', 'office', [['roles' => $SS, 'ok' => 422]]),
            'GET /vehicles/{vehicle}/documents/{attachmentId}' => self::row('office', 'fleet:view', 'office', [['roles' => $W4, 'ok' => 200, 'with' => ['vehicle_attachment' => true]]]),
            'DELETE /vehicles/{vehicle}/documents/{attachmentId}' => self::row('office', 'fleet:manage', 'office', [['roles' => $SS, 'ok' => 204, 'with' => ['vehicle_attachment' => true]]]),
            'POST /vehicles/{vehicle}/downtime/clear' => self::row('office', 'fleet:clear-downtime (SOD-09: supervisor only)', 'office', [['roles' => [self::SV], 'ok' => 422]]),
            'GET /integrations/erp/connection' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 200]]),
            'PUT /integrations/erp/connection' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            'POST /integrations/erp/status-key' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 404]]), // no connection saved yet
            'DELETE /integrations/erp/status-key' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 404]]),
            'GET /erp/delivery-status' => self::row('erp_key', '-', 'office', [['label' => 'anonymous', 'roles' => []]]),
            'POST /integrations/erp/connection/test' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 200]]),
            'GET /integrations/erp/master-data' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 200]]),
            'POST /integrations/erp/master-data' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            'GET /integrations/erp/customers' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 200]]),
            'POST /integrations/erp/customers' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            'GET /integrations/erp/warehouses' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 200]]),
            'POST /integrations/erp/warehouses' => self::row('office', 'erp:connection', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            // T-072 ERP sync. The matrix has no active connection, so Sync now answers 422 ERP_NOT_CONFIGURED once authorised.
            'POST /integrations/erp/sync' => self::row('office', 'erp:sync', 'office', [['roles' => [self::MG, self::DA], 'ok' => 422]]),
            'GET /integrations/erp/sync-runs' => self::row('office', 'erp:log-view', 'office', [['roles' => self::WEB4, 'ok' => 200]]),
            'GET /integrations/erp/sync-runs/{run}' => self::row('office', 'erp:log-view', 'office', [['label' => 'unknown run', 'roles' => self::WEB4, 'ok' => 404]]),
            'GET /integrations/erp/status' => self::row('office', 'erp:log-view', 'office', [['roles' => self::WEB4, 'ok' => 200]]),
            'GET /integrations/erp/quarantine' => self::row('office', 'erp:log-view', 'office', [['roles' => self::WEB4, 'ok' => 200]]),
            'POST /integrations/erp/quarantine/{id}/retry' => self::row('office', 'erp:quarantine-retry', 'office', [['label' => 'unknown document', 'roles' => [self::SA, self::MG], 'ok' => 404]]),
            'GET /readiness/warnings' => self::row('office', 'readiness:view (APR-0018: the permission decides)', 'planning', [['roles' => $W4, 'ok' => 200]]),
            // T-067 review F1: Supervisor clears the checklist not_ready flag (fixture row; no note in the matrix body, so 422 once allowed).
            'POST /readiness/warnings/{warning}/clear' => self::row('office', 'fleet:clear-downtime', 'planning', [['roles' => [self::SV], 'ok' => 422]]),
            'GET /crew' => self::row('office', 'fleet:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            'GET /crew/login-candidates' => self::row('office', 'fleet:manage', 'planning', [['roles' => $SS, 'ok' => 200]]),
            'GET /crew/{crewMember}' => self::row('office', 'fleet:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            'POST /crew' => self::row('office', 'fleet:manage', 'planning', [['roles' => $SS, 'ok' => 201, 'payload' => 'crew_create']]),
            'PATCH /crew/{crewMember}' => self::row('office', 'fleet:manage', 'planning', [['roles' => $SS, 'ok' => 200, 'payload' => 'crew_patch']]),
            // T-065 crew backend: unmask needs fleet:pii-view; leave dates are for all four web roles, writes need fleet:manage.
            'POST /crew/{crewMember}/reveal' => self::row('office', 'fleet:pii-view', 'office', [['roles' => $SS, 'ok' => 200, 'payload' => 'crew_reveal']]),
            'GET /crew/{crewMember}/leaves' => self::row('office', 'fleet:view', 'office', [['roles' => $W4, 'ok' => 200]]),
            'POST /crew/{crewMember}/leaves' => self::row('office', 'fleet:manage', 'office', [['roles' => $SS, 'ok' => 201, 'payload' => 'crew_leave']]),
            'DELETE /crew/{crewMember}/leaves/{leave}' => self::row('office', 'fleet:manage', 'office', [['roles' => $SS, 'ok' => 204]]),

            // ----- plans (plan:*), planning group -----
            'GET /plans' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            // T-068: the pool is a builder tool (plan:build), so supervisor and manager only; allocations need a draft plan.
            // An empty-moves body fails validation (422) AFTER authorization, so 422 proves the role passed.
            'GET /plans/pool' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 200]]),
            'GET /plans/stock/{distributionRequest}' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 200]]),
            'POST /plans/{plan}/allocations' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 422, 'payload' => 'plan_allocate', 'with' => ['plan' => 'draft']]]),
            'GET /plans/cost-rates' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            'POST /plans/route-matrix' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 422]]),
            'PUT /plans/cost-rates' => self::row('office', 'trip_costs:manage', 'planning', [['roles' => [self::SA, self::MG], 'ok' => 422]]),
            // No such trip code / document: 404 AFTER authorization proves the role passed.
            'POST /plans/{plan}/trips/{tripCode}/loading-documents' => self::row('office', 'plan:build or plan:loading-check', 'planning', [['roles' => $MS, 'ok' => 404, 'with' => ['plan' => 'draft']]]),
            'GET /plans/{plan}/loading-documents/{documentId}' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 404, 'with' => ['plan' => 'draft']]]),
            'DELETE /plans/{plan}/loading-documents/{documentId}' => self::row('office', 'plan:build or plan:loading-check', 'planning', [['roles' => $MS, 'ok' => 404, 'with' => ['plan' => 'draft']]]),
            'GET /plans/{plan}' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 200, 'with' => ['plan' => 'draft']]]),
            'POST /plans' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 201, 'payload' => 'plan_create']]),
            'PATCH /plans/{plan}' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 200, 'payload' => 'plan_patch', 'with' => ['plan' => 'draft']]]),
            'POST /plans/{plan}/validate' => self::row('office', 'plan:build', 'planning', [
                ['label' => 'draft plan', 'roles' => $MS, 'ok' => 200, 'with' => ['plan' => 'draft']],
                ['label' => 'pending plan', 'roles' => $MS, 'ok' => 200, 'with' => ['plan' => 'pending']],
            ]),
            'POST /plans/{plan}/submit' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 200, 'with' => ['plan' => 'draft']]]),
            'POST /plans/{plan}/approve' => self::row('office', 'plan:approve', 'planning', [['roles' => [self::MG], 'ok' => 200, 'payload' => 'approve', 'with' => ['plan' => 'pending']]]),
            'POST /plans/{plan}/reject' => self::row('office', 'plan:approve', 'planning', [['roles' => [self::MG], 'ok' => 200, 'payload' => 'note', 'with' => ['plan' => 'pending']]]),
            'POST /plans/{plan}/cancel' => self::row('office', 'plan:build / plan:approve (active)', 'planning', [
                ['label' => 'draft plan', 'roles' => $MS, 'ok' => 200, 'payload' => 'note', 'with' => ['plan' => 'draft']],
                ['label' => 'pending plan', 'roles' => $MS, 'ok' => 200, 'payload' => 'note', 'with' => ['plan' => 'pending']],
                ['label' => 'active plan (manager only)', 'roles' => [self::MG], 'ok' => 200, 'payload' => 'note', 'with' => ['plan' => 'active']],
            ]),
            'GET /plans/{plan}/versions' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 200, 'with' => ['plan' => 'active']]]),
            'GET /plans/{plan}/changes' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 200, 'with' => ['plan' => 'active']]]),
            'POST /plans/{plan}/changes' => self::row('office', 'plan:build', 'planning', [['roles' => $MS, 'ok' => 201, 'payload' => 'change_create', 'with' => ['plan' => 'active']]]),
            'GET /plan-changes/{planChange}' => self::row('office', 'plan:view', 'planning', [['roles' => $W4, 'ok' => 200, 'with' => ['plan' => 'active', 'change' => true]]]),
            'POST /plan-changes/{planChange}/approve' => self::row('office', 'plan_change:approve', 'planning', [['roles' => [self::MG], 'ok' => 200, 'with' => ['plan' => 'active', 'change' => true]]]),
            'POST /plan-changes/{planChange}/reject' => self::row('office', 'plan_change:approve', 'planning', [['roles' => [self::MG], 'ok' => 200, 'payload' => 'note', 'with' => ['plan' => 'active', 'change' => true]]]),
            'POST /plan-changes/{planChange}/cancel' => self::row('office', 'plan_change:cancel (requester only)', 'planning', [['label' => 'raised by the supervisor', 'roles' => [self::SV], 'ok' => 200, 'with' => ['plan' => 'active', 'change' => true]]]),
            'GET /cargo-rules' => self::row('office', 'cargo_rules:view', 'planning', [['roles' => $W4, 'ok' => 200]]),
            'PATCH /cargo-rules/{rule}' => self::row('office', 'cargo_rules:manage', 'planning', [['roles' => [self::MG], 'ok' => 200, 'payload' => 'rule_patch']]),

            // ----- role administration (admin:*) -----
            'GET /admin/users' => self::row('office', 'admin:users-view', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200]]),
            'GET /admin/users/{user}' => self::row('office', 'admin:users-view', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200]]),
            'POST /admin/users' => self::row('office', 'admin:users', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            'PATCH /admin/users/{user}' => self::row('office', 'admin:users', 'office', [['roles' => [self::SA], 'ok' => 200]]),
            'POST /admin/users/{user}/roles' => self::row('office', 'admin:roles', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            'PUT /admin/users/{user}/permissions' => self::row('office', 'admin:roles', 'office', [['roles' => [self::SA], 'ok' => 422]]),
            'GET /admin/roles' => self::row('office', 'admin:users-view', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200]]),
            'GET /admin/role-changes' => self::row('office', 'admin:users-view', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200]]),
            'POST /admin/role-changes/{change}/confirm' => self::row('office', 'admin:role-confirm', 'office', [['roles' => [self::SA, self::MG], 'ok' => 409, 'with' => ['role_change' => ['by' => 'other']]]]),
            'POST /admin/role-changes/{change}/reject' => self::row('office', 'admin:role-confirm', 'office', [['roles' => [self::SA, self::MG], 'ok' => 200, 'with' => ['role_change' => ['by' => 'other']]]]),
            'GET /admin/field-devices' => self::row('office', 'admin:field-devices', 'office', [['roles' => $SS, 'ok' => 200]]),
            'POST /admin/field-devices/{fieldDevice}/revoke' => self::row('office', 'admin:field-devices', 'office', [['roles' => $SS, 'ok' => 200, 'with' => ['field_device' => true]]]),
            'POST /admin/field-devices/{fieldDevice}/reenable' => self::row('office', 'admin:field-devices', 'office', [['roles' => $SS, 'ok' => 200, 'with' => ['field_device' => true]]]),
            'POST /admin/role-changes/{change}/cancel' => self::row('office', 'admin:roles (requester only)', 'office', [['label' => 'raised by the super admin', 'roles' => [self::SA], 'ok' => 200, 'with' => ['role_change' => ['by' => self::SA]]]]),
        ];
    }

    /**
     * Routes that need a `field` token plus the matching `X-Device-Id` (T-073). Run by FieldRouteRbacMatrixTest:
     * the listed field roles reach the action (200), every web role and every web token is 403 (`abilities:field`),
     * anonymous and a wrong or missing device id are 401 (`SESSION_EXPIRED`).
     *
     * @return array<string, array{perm: string, roles: list<string>, reach?: list<int>}>
     */
    public static function fieldRoutes(): array
    {
        return [
            'GET /field/session' => ['perm' => 'trip:field-read', 'roles' => [self::DR, self::HP]],
            // T-075: reaches the action (422 on the empty body); another user's trip or stop is 404 (FieldUploadTest).
            'POST /field/uploads' => ['perm' => 'field:stop-events', 'roles' => [self::DR, self::HP]],
            'POST /field/change-password' => ['perm' => '-', 'roles' => [self::DR, self::HP]],
            // T-074: own assigned trips only; an unknown or foreign id is 404 TRIP_NOT_FOUND / NOT_FOUND (`reach` lists the extra statuses that still prove the action was reached).
            'GET /field/trips' => ['perm' => 'trip:field-read', 'roles' => [self::DR, self::HP]],
            'GET /field/trips/{id}' => ['perm' => 'trip:field-read', 'roles' => [self::DR, self::HP], 'reach' => [404]],
            'POST /field/events/batch' => ['perm' => 'field:stop-events', 'roles' => [self::DR, self::HP]],
            'POST /field/events/discards' => ['perm' => 'field:stop-events', 'roles' => [self::DR, self::HP]],
            // T-076: the caller's own assist reviews; an unknown id is 404 NOT_FOUND, `dispute` is also 422 without a reason.
            'GET /field/event-reviews' => ['perm' => 'trip:field-read', 'roles' => [self::DR, self::HP]],
            'POST /field/event-reviews/{review}/confirm' => ['perm' => 'field:stop-events', 'roles' => [self::DR, self::HP], 'reach' => [404]],
            'POST /field/event-reviews/{review}/dispute' => ['perm' => 'field:stop-events', 'roles' => [self::DR, self::HP], 'reach' => [404, 422]],
            'GET /field/events/{clientEventId}' => ['perm' => 'trip:field-read', 'roles' => [self::DR, self::HP], 'reach' => [404]],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $cases
     * @return array{kind: string, perm: string, group: string, cases: list<array<string, mixed>>}
     */
    private static function row(string $kind, string $perm, string $group, array $cases): array
    {
        return ['kind' => $kind, 'perm' => $perm, 'group' => $group, 'cases' => array_map(
            fn (array $c) => $c + ['label' => 'default', 'with' => [], 'payload' => 'none', 'ok' => null, 'denied' => 403, 'gap' => null],
            $cases
        )];
    }
}
