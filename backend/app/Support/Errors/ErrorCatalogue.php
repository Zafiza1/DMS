<?php

namespace App\Support\Errors;

use App\Support\Language\Language;
use LogicException;

/**
 * The error and warning catalogue of API-SPEC section 4a (CR-09, NFR-009, NFR-011): every stable code the API
 * can emit, with its kind, HTTP status and the task that owns it while it is not raised yet.
 *
 * Texts live in `lang/id/errors.php` (Indonesian, `:name` placeholders); the spec is the source of truth for both.
 * `owner` is set while no code path emits the code (`pending`); the task that starts emitting it sets it to null,
 * and `ErrorCatalogueTest` then demands a test that raises it. `retiredBy` marks codes the code base still emits
 * under an old name (API-SPEC 4a B, F4 renames): they stay valid until that task removes them.
 */
final class ErrorCatalogue
{
    /** Answered with this HTTP status and the standard envelope. */
    public const HTTP = 'http';

    /** Never an HTTP error: `warnings[]`, notifications, banners. */
    public const WARNING = 'warning';

    /** Constraint engine finding in `violations[]` (severity error or warning). */
    public const VIOLATION = 'violation';

    /** Field app event rejected or blocked (the batch answers 200 with a per-event result). */
    public const EVENT = 'event';

    /** Reason on an ERP sync run or run item. */
    public const RUN_ITEM = 'run_item';

    /** Value of `details[].issue` under a generic top-level code. */
    public const ISSUE = 'issue';

    /** Only produced by the client (no server emission). */
    public const CLIENT = 'client';

    /** Documented as no longer emitted. */
    public const REMOVED = 'removed';

    /** Old name still emitted by the code base until `retiredBy` renames it (F4). */
    public const LEGACY = 'legacy';

    /** @var array<string, array{kind: string, status: ?int, owner: ?string, retiredBy?: string}>|null */
    private static ?array $entries = null;

    /** @return array<string, array{kind: string, status: ?int, owner: ?string, retiredBy?: string}> */
    public static function entries(): array
    {
        return self::$entries ??= self::build();
    }

    public static function has(string $code): bool
    {
        return array_key_exists($code, self::entries());
    }

    public static function status(string $code): int
    {
        return self::entry($code)['status'] ?? 500;
    }

    /** @param  array<string, scalar|null>  $params */
    public static function message(string $code, array $params = []): string
    {
        self::entry($code);
        if (is_string($params['status'] ?? null)) {
            $params['status'] = Language::term($params['status']);
        }
        $key = 'errors.'.$code;
        $text = trans($key, $params, Language::current());

        return $text === $key ? $code : $text;
    }

    /** @return array{kind: string, status: ?int, owner: ?string, retiredBy?: string} */
    public static function entry(string $code): array
    {
        return self::entries()[$code] ?? throw new LogicException("Error code {$code} is not in the catalogue (API-SPEC 4a); add it to ErrorCatalogue, lang/id/errors.php and lang/en/errors.php.");
    }

    /** @return list<string> codes that can be emitted today (not pending, not removed, not client-only) */
    public static function emittable(): array
    {
        return array_keys(array_filter(
            self::entries(),
            fn (array $e) => $e['owner'] === null && ! in_array($e['kind'], [self::REMOVED, self::CLIENT], true),
        ));
    }

    /** @return array<string, array{kind: string, status: ?int, owner: ?string, retiredBy?: string}> */
    private static function build(): array
    {
        $e = [];
        $add = function (string $code, string $kind, ?int $status, ?string $owner = null, ?string $retiredBy = null) use (&$e): void {
            $e[$code] = ['kind' => $kind, 'status' => $status, 'owner' => $owner];
            if ($retiredBy !== null) {
                $e[$code]['retiredBy'] = $retiredBy;
            }
        };

        // E. Generic (API-SPEC 4). METHOD_NOT_ALLOWED is an addition: the API answers 405 for routes without a verb.
        foreach ([
            'BAD_REQUEST' => 400, 'UNAUTHENTICATED' => 401, 'FORBIDDEN' => 403, 'NOT_FOUND' => 404,
            'METHOD_NOT_ALLOWED' => 405, 'CONFLICT' => 409, 'VALIDATION_FAILED' => 422,
            'BUSINESS_RULE_VIOLATION' => 422, 'RATE_LIMITED' => 429, 'INTERNAL_ERROR' => 500,
        ] as $code => $status) {
            $add($code, self::HTTP, $status);
        }
        $add('NETWORK_ERROR', self::CLIENT, null);

        // A. Request, intake and ERP
        $add('URGENT_REASON_REQUIRED', self::HTTP, 422);
        $add('URGENT_REASON_TOO_LONG', self::HTTP, 422);
        $add('EVIDENCE_REQUIRED', self::REMOVED, null); // evidence is optional since 2026-12-23
        $add('REQUEST_INCOMPLETE', self::HTTP, 422);
        $add('CARGO_DIMENSIONS_REQUIRED', self::HTTP, 422); // T-091 (CR-0002): request validation and plan check
        $add('SOD_OWN_ENTRY', self::HTTP, 403);
        $add('SOD_OWN_COMPLETION', self::HTTP, 403);
        $add('REQUEST_STATE_INVALID', self::HTTP, 409);
        $add('LOCATION_INACTIVE', self::ISSUE, 422);
        $add('LOCATION_NOT_FOUND', self::ISSUE, 422); // addition: SelectableLocation (T-055)
        $add('LOCATION_IN_USE', self::REMOVED, null);
        $add('LOCATION_CODE_TAKEN', self::HTTP, 422);
        $add('ERP_PARTNER_CODE_TAKEN', self::ISSUE, 422); // addition (T-055)
        $add('POSSIBLE_DUPLICATE', self::ISSUE, 422); // addition (T-055)
        $add('ATTACHMENT_TOO_LARGE', self::ISSUE, 422); // addition (T-056): intake attachment rules
        $add('ATTACHMENT_TYPE_NOT_ALLOWED', self::ISSUE, 422); // addition (T-056)
        $add('ATTACHMENT_LIMIT_REACHED', self::ISSUE, 422); // addition (T-056)
        $add('SYNC_IN_PROGRESS', self::HTTP, 409);
        $add('ERP_NOT_CONFIGURED', self::HTTP, 422);
        $add('ERP_UNREACHABLE', self::HTTP, 502, 'T-070');
        $add('ERP_TIMEOUT', self::HTTP, 504, 'T-070');
        $add('ERP_AUTH_FAILED', self::HTTP, 502, 'T-070');
        $add('ENDPOINT_RETIRED', self::HTTP, 410);
        foreach (['ERP_NEEDS_COMPLETION', 'ERP_REVISION_AVAILABLE', 'ERP_REVISION_AFTER_VALIDATION', 'ERP_DOCUMENT_CANCELLED', 'ERP_ANOMALY', 'ERP_PO_PARTLY_RECEIVED', 'ERP_PO_RECEIVED', 'ERP_PO_CLOSED'] as $code) {
            $add($code, self::WARNING, null, 'T-070');
        }
        $add('ERP_SYNC_FAILED', self::WARNING, null);
        $add('WEIGHT_MISSING_ENTRY', self::WARNING, null);
        $add('CHECKLIST_NONCRITICAL_FAILED', self::WARNING, null); // addition (T-067): start-gate warning and the Supervisor-cleared not_ready flag
        foreach (['UNMAPPED_DOC_TYPE', 'STALE_REVISION', 'CANCELLED_BEFORE_IMPORT', 'GOODS_RECEIVED', 'GOODS_HANDED_OVER', 'REQUEST_TERMINAL', 'PAYLOAD_INVALID', 'RUN_ABANDONED', 'CHANGED_AT_IN_FUTURE', 'ERP_ORDER_VIOLATION', 'RUN_CAP_REACHED', 'QUARANTINED'] as $code) {
            $add($code, self::RUN_ITEM, null, 'T-070');
        }
        $add('QUARANTINE_NOT_FOUND', self::HTTP, 404);
        $add('ERP_MOCK_IN_PRODUCTION', self::HTTP, 403);
        $add('SECRET_REQUIRED_FOR_NEW_HOST', self::HTTP, 422); // addition (T-071)
        $add('HOST_NOT_ALLOWED', self::ISSUE, 422); // addition (T-071)
        $add('PORT_NOT_ALLOWED', self::ISSUE, 422); // addition (T-071)
        $add('URL_INSECURE', self::ISSUE, 422); // addition (T-071)

        // B. Plan, capacity, readiness (constraint engine)
        $add('CAPACITY_EXCEEDED', self::VIOLATION, 422); // T-091: weight, volume and area, `details[].dimension`
        $add('VEHICLE_CAPACITY_MISSING', self::VIOLATION, 422); // T-091 (CR-0002)
        $add('WEIGHT_MISSING', self::VIOLATION, 422, 'T-068');
        $add('QTY_MISMATCH', self::VIOLATION, 422);
        $add('CARGO_NOT_ELIGIBLE', self::VIOLATION, 422);
        $add('CARGO_INCOMPATIBLE', self::VIOLATION, 422);
        $add('VEHICLE_DOCUMENT_EXPIRED', self::VIOLATION, 422);
        $add('CREW_DOCUMENT_EXPIRED', self::VIOLATION, 422);
        $add('SIM_CLASS_MISMATCH', self::ISSUE, 422, 'T-066');
        $add('SIM_MISSING', self::ISSUE, 422, 'T-066');
        $add('VEHICLE_BLOCKED', self::VIOLATION, 422);
        $add('CREW_ON_LEAVE', self::VIOLATION, 422);
        $add('CREW_INACTIVE', self::VIOLATION, 422);
        $add('VEHICLE_DOUBLE_BOOKED', self::VIOLATION, 422);
        $add('CREW_DOUBLE_BOOKED', self::VIOLATION, 422);
        $add('VEHICLE_TENTATIVELY_BOOKED', self::VIOLATION, null);
        $add('CREW_TENTATIVELY_BOOKED', self::VIOLATION, null);
        $add('DOCUMENT_EXPIRING', self::WARNING, null);
        $add('TIME_WINDOW_MISSED', self::VIOLATION, null);
        $add('DEADLINE_MISSED', self::VIOLATION, null);
        $add('DEADLINE_AT_RISK', self::WARNING, null, 'T-068');
        foreach (['TRIP_NO_VEHICLE', 'TRIP_NO_DRIVER', 'TRIP_MULTIPLE_DRIVERS', 'TRIP_NO_SCHEDULE', 'TRIP_NO_JOBS', 'SHIPMENT_NOT_ON_TRIP', 'SHIPMENT_ON_MULTIPLE_TRIPS', 'INVALID_SHIPMENT_LINE'] as $code) {
            $add($code, self::VIOLATION, 422);
        }
        $add('CYLINDER_MOVE_TOO_MANY', self::HTTP, 422);
        $add('CYLINDER_MOVE_INVALID', self::HTTP, 422);
        // T-091 (CR-0002): the engine no longer emits these; capacity is CAPACITY_EXCEEDED, a missing request value CARGO_DIMENSIONS_REQUIRED.
        foreach (['CAPACITY_VOLUME', 'VOLUME_UNKNOWN', 'CAPACITY_WEIGHT', 'WEIGHT_UNKNOWN'] as $code) {
            $add($code, self::REMOVED, null);
        }
        $add('VEHICLE_UNAVAILABLE', self::REMOVED, 422, null, 'T-066'); // renamed to VEHICLE_BLOCKED

        // B2. Plan lifecycle conflicts and separation of duties (T-058, for product confirmation): the plan services
        // used generic 409/403 HTTP exceptions whose English text said what happened; the codes keep that meaning.
        $add('PLAN_STATE_INVALID', self::HTTP, 409);
        $add('STOCK_SHORT', self::HTTP, 409);
        $add('PLAN_CHANGE_STALE', self::HTTP, 409);
        $add('PLAN_CHANGE_LIMIT_REACHED', self::HTTP, 409);
        $add('PLAN_CHANGE_ALREADY_DECIDED', self::HTTP, 409);
        $add('PLAN_TRIPS_UNDER_WAY', self::HTTP, 409);
        $add('TRIP_STARTED', self::HTTP, 409); // T-063: cancel of a trip that already departed
        $add('CREW_NOT_PRESENT', self::HTTP, 422); // work order: only people present today can be chosen
        $add('TRIP_STATE_INVALID', self::HTTP, 409); // T-063: assign or cancel of a trip that is already cancelled
        $add('REQUESTS_CHANGED', self::HTTP, 409);
        $add('PLAN_CHANGE_ONLY_REQUESTER', self::HTTP, 403);
        $add('SOD_OWN_CHANGE_REQUEST', self::HTTP, 403);
        $add('SOD_OWN_PLAN', self::HTTP, 403);

        // C. Field app and day of trip (AD-03)
        foreach (['PLAN_CHANGED', 'VEHICLE_DOWNTIME', 'CHECKLIST_INCOMPLETE', 'CREW_NOT_CHECKED_IN', 'LOADING_INCOMPLETE', 'LOADING_CHECK_MISSING', 'ONLY_DRIVER_CAN_START', 'CHECKIN_TOO_EARLY', 'TRIP_ALREADY_STARTED', 'STOP_ALREADY_COMPLETED', 'TRIP_NOT_STARTED', 'TRIP_CANCELLED', 'TRIP_NOT_ASSIGNED', 'DEPENDS_ON_REJECTED_EVENT'] as $code) {
            $add($code, self::EVENT, null); // T-074 emits them (FieldEventProcessor)
        }
        $add('TRIP_NOT_FOUND', self::HTTP, 404);
        $add('EVENT_ID_REUSED', self::HTTP, 409);
        $add('UPLOAD_TOO_LARGE', self::HTTP, 413);
        $add('UPLOAD_TYPE_NOT_ALLOWED', self::HTTP, 415);
        $add('UPLOAD_LIMIT_REACHED', self::HTTP, 422);
        $add('FIELD_ONLY_ACCOUNT', self::HTTP, 403); // web login refuses field-only users (T-052); T-073 reuses it
        $add('ROLE_NOT_ALLOWED_ON_FIELD', self::HTTP, 403);
        $add('SESSION_EXPIRED', self::HTTP, 401);
        $add('ACCOUNT_INACTIVE', self::HTTP, 403);
        $add('DEVICE_REVOKED', self::HTTP, 403); // T-073: a Supervisor revoked this device; re-enabled by a Supervisor or Super Admin
        $add('CLIENT_TOO_OLD', self::HTTP, 426); // T-073, PC-09: minimum PWA version raised
        $add('EVENTS_UNSYNCED', self::CLIENT, null, 'T-083');
        $add('CLOCK_SKEW', self::WARNING, null);

        // D. Readiness, master data, roles
        $add('SOD_LOADING_CHECK', self::HTTP, 403);
        $add('NOTE_REQUIRED', self::HTTP, 422);
        $add('NOT_IN_DOWNTIME', self::HTTP, 409);
        $add('CREW_LEAVE_OVERLAP', self::HTTP, 409);
        $add('DOWNTIME_ACTIVE', self::HTTP, 409);
        $add('RANGE_TOO_LARGE', self::HTTP, 422); // addition (T-069): schedule board range over 14 days
        $add('CRITICAL_CHANGE_NEEDS_MANAGER', self::HTTP, 409);
        $add('ACCOUNT_CHANGE_CONFIRMATION_REQUIRED', self::REMOVED, null); // four-eyes answers 202 (§5.9), T-053
        $add('ON_BEHALF_NOT_ALLOWED', self::HTTP, 403);
        $add('LOCATION_CREATE_RESTRICTED', self::HTTP, 403);
        $add('CHECKLIST_ALREADY_SUBMITTED', self::HTTP, 409);
        $add('SOD_OWN_ROLE', self::HTTP, 403);
        $add('PRIMARY_SUPER_ADMIN_LOCKED', self::HTTP, 403); // APR-0018
        $add('SOD_ASSIST_OWN_PLAN', self::HTTP, 403);
        $add('ASSIST_LIMIT_REACHED', self::HTTP, 409);
        $add('CLIENT_AT_AFTER_ASSIST', self::EVENT, null);
        $add('CONFIRMATION_REQUIRED', self::REMOVED, null); // four-eyes answers 202 (§5.9), T-053
        $add('CONFIRMATION_SAME_USER', self::HTTP, 403);
        $add('LAST_PRIVILEGED_ROLE', self::HTTP, 409); // also a warning in `warnings[]` during setup mode
        $add('ROLE_CHANGE_STALE', self::HTTP, 409);
        // T-053 x T-058 (for product confirmation): password gate and the role administration issue codes.
        $add('PASSWORD_CHANGE_REQUIRED', self::HTTP, 403);
        // T-052: login and password rules, issues under VALIDATION_FAILED (details[].issue).
        foreach (['INVALID_CREDENTIALS', 'CURRENT_PASSWORD_WRONG', 'PASSWORD_TOO_COMMON'] as $code) {
            $add($code, self::ISSUE, 422);
        }
        $add('ROLE_CHANGE_PENDING', self::ISSUE, 409);
        foreach (['NO_CHANGE', 'ROLE_IN_ADD_AND_REMOVE', 'ROLE_UNAVAILABLE', 'ONE_SENSITIVE_CHANGE'] as $code) {
            $add($code, self::ISSUE, 422);
        }
        $add('EXPIRY_EDIT_NEAR_TRIP', self::WARNING, null, 'T-064');

        return $e;
    }
}
