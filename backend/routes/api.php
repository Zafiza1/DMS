<?php

use App\Domain\Field\Assist\Http\Controllers\FieldAssistController;
use App\Domain\Field\Assist\Http\Middleware\EnforceAssistToken;
use App\Domain\Field\Auth\Http\Controllers\FieldAuthController;
use App\Domain\Field\Auth\Http\Controllers\FieldDeviceAdminController;
use App\Domain\Field\Auth\Http\Middleware\ClientVersionGate;
use App\Domain\Field\Auth\Http\Middleware\EnforceDeviceBinding;
use App\Domain\Field\Auth\Http\Middleware\FieldAuthenticate;
use App\Domain\Field\Events\Http\Controllers\FieldEventController;
use App\Domain\Field\Reviews\Http\Controllers\FieldEventReviewController;
use App\Domain\Field\Reviews\Http\Controllers\TripEventController;
use App\Domain\Field\Trips\Http\Controllers\FieldTripController;
use App\Domain\Field\Uploads\Http\Controllers\FieldUploadController;
use App\Domain\Field\Uploads\Http\Controllers\TripEvidenceController;
use App\Domain\Fleet\Crew\Http\Controllers\AttendanceController;
use App\Domain\Fleet\Crew\Http\Controllers\CrewLeaveController;
use App\Domain\Fleet\Crew\Http\Controllers\CrewMemberController;
use App\Domain\Fleet\Crew\Http\Controllers\CrewPiiController;
use App\Domain\Fleet\Http\Controllers\VehicleController;
use App\Domain\Fleet\Schedule\ScheduleBoardController;
use App\Domain\Fleet\Vehicles\Http\Controllers\VehicleDocumentController;
use App\Domain\Identity\Admin\Http\Controllers\RoleAdminController;
use App\Domain\Identity\Admin\Http\Controllers\RoleChangeController;
use App\Domain\Identity\Admin\Http\Controllers\UserAdminController;
use App\Domain\Identity\Auth\EnforcePasswordChange;
use App\Domain\Identity\Http\Controllers\AuthController;
use App\Domain\Identity\Http\Controllers\DepartmentController;
use App\Domain\Integrations\Erp\DeliveryStatus\DeliveryStatusController;
use App\Domain\Integrations\Erp\DeliveryStatus\RequireErpStatusKey;
use App\Domain\Integrations\Erp\DeliveryStatus\StatusKeyController;
use App\Domain\Integrations\Erp\Http\ConnectionController;
use App\Domain\Integrations\Erp\Http\CustomerImportController;
use App\Domain\Integrations\Erp\Http\ItemController;
use App\Domain\Integrations\Erp\Http\MasterDataController;
use App\Domain\Integrations\Erp\Http\SyncController;
use App\Domain\Integrations\Erp\Http\WarehouseController;
use App\Domain\Locations\Http\Controllers\LocationController;
use App\Domain\Locations\Http\Controllers\LocationMigrationController;
use App\Domain\Locations\Http\Controllers\RequestLocationController;
use App\Domain\MasterData\Http\Controllers\CustomerController;
use App\Domain\MasterData\Http\Controllers\EmployeeController;
use App\Domain\Notifications\Http\Controllers\NotificationController;
use App\Domain\Planning\Changes\Http\PlanChangeController;
use App\Domain\Planning\Http\Controllers\CargoCompatibilityRuleController;
use App\Domain\Planning\Http\Controllers\LoadingDocumentController;
use App\Domain\Planning\Http\Controllers\PlanController;
use App\Domain\Planning\Http\Controllers\RouteMatrixController;
use App\Domain\Planning\Http\Controllers\TripController;
use App\Domain\Planning\Http\Controllers\TripCostRateController;
use App\Domain\Planning\Http\Controllers\WorkOrderController;
use App\Domain\Planning\Monitoring\KpiReportController;
use App\Domain\Planning\Monitoring\TripMonitorController;
use App\Domain\Readiness\Http\Controllers\LoadingCheckController;
use App\Domain\Readiness\Http\Controllers\ReadinessController;
use App\Domain\Readiness\Http\Controllers\ReadinessWarningController;
use App\Domain\Readiness\Http\Controllers\TripLoadingController;
use App\Domain\Requests\Http\Controllers\DistributionRequestController;
use App\Domain\Requests\Models\RequestType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
// Field login (T-073, ADR-0006 D4): 10/min per IP+username here (limiter `field-login`, so a depot NAT is not one bucket), lockout and backoff per username+IP in LoginThrottle (scope `field`).
Route::post('/auth/field-login', [FieldAuthController::class, 'login'])->middleware([ClientVersionGate::class, 'throttle:field-login']);
// Supervisor assist (T-076, SECURITY-PLAN 4.6): the Supervisor's own web credentials in the body (fresh password check, same lockout and limiter as a login);
// the token it returns has ability `field-assist` and reaches only the two routes of the group below.
Route::post('/auth/field-assist', [FieldAssistController::class, 'issue'])->middleware('throttle:field-login');
Route::middleware([FieldAuthenticate::class.':sanctum', 'abilities:field-assist', EnforceAssistToken::class])->prefix('field/assist')->group(function () {
    Route::post('/upload-queue', [FieldAssistController::class, 'uploadQueue'])->middleware('throttle:30,1');
    Route::post('/wipe-confirmation', [FieldAssistController::class, 'wipeConfirmation'])->middleware('throttle:30,1');
});

// Read by the ERP itself, with its own key and no user: delivery stages of its sales orders (owner decision 2026-12-28).
// The DMS never writes into the ERP. The throttle comes first, so guessing a key is slow.
Route::get('/erp/delivery-status', [DeliveryStatusController::class, 'index'])->middleware(['throttle:60,1,erp-delivery-status', RequireErpStatusKey::class]);

// Field routes: exactly the ability `field` (a `web` or `*` token is 403), password-change gate, device binding.
// An expired, revoked or mismatched session is 401 SESSION_EXPIRED (FieldAuthenticate, EnforceDeviceBinding).
Route::middleware([ClientVersionGate::class, FieldAuthenticate::class.':sanctum', EnforcePasswordChange::class, 'abilities:field', EnforceDeviceBinding::class])->prefix('field')->group(function () {
    Route::get('/session', [FieldAuthController::class, 'session']);
    // Own trips and the ordered, idempotent event replay (T-074, ADR-0006 D6/D8/D9).
    Route::get('/trips', [FieldTripController::class, 'index']);
    Route::get('/trips/{id}', [FieldTripController::class, 'show'])->whereUuid('id');
    Route::post('/events/batch', [FieldEventController::class, 'batch'])->middleware('throttle:60,1');
    Route::post('/events/discards', [FieldEventController::class, 'discards'])->middleware('throttle:60,1');
    Route::get('/events/{clientEventId}', [FieldEventController::class, 'show'])->whereUuid('clientEventId');
    // Photos and signatures (T-075, SR-47): type and size judged by content, idempotent by client_upload_id.
    Route::post('/uploads', [FieldUploadController::class, 'store'])->middleware('throttle:120,1');
    // Review of events recorded for the caller by an assisting Supervisor, decided at the next login (T-076, PC-10).
    Route::get('/event-reviews', [FieldEventReviewController::class, 'index']);
    Route::post('/event-reviews/{review}/confirm', [FieldEventReviewController::class, 'confirm'])->whereUuid('review')->middleware('throttle:60,1');
    Route::post('/event-reviews/{review}/dispute', [FieldEventReviewController::class, 'dispute'])->whereUuid('review')->middleware('throttle:30,1');
    Route::post('/change-password', [FieldAuthController::class, 'changePassword'])->middleware('throttle:10,1')->withoutMiddleware(EnforcePasswordChange::class);
});

// `EnforcePasswordChange` guards every authenticated route; only logout, me and change-password skip it (APR-0012).
Route::middleware(['auth:sanctum', EnforcePasswordChange::class])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->withoutMiddleware(EnforcePasswordChange::class)->middleware('throttle:30,1,auth-logout');
    // A field token must pass device binding here too (T-073 review F8); web tokens are unaffected.
    Route::get('/auth/me', [AuthController::class, 'me'])->middleware(EnforceDeviceBinding::class.':ifField')->withoutMiddleware(EnforcePasswordChange::class);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->middleware(['abilities:web', 'throttle:10,1'])->withoutMiddleware(EnforcePasswordChange::class);

    // Every office route needs a token with exactly the ability `web`: `field` and `*` tokens get 403 (T-053, T-051 review).
    Route::middleware('abilities:web')->group(function () {

        // In-app notifications of the caller (T-010); own rows only, no permission code.
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->middleware('throttle:60,1,notifications-read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->middleware('throttle:120,1,notifications-read');
        Route::get('/schedule-board', [ScheduleBoardController::class, 'index'])->middleware('throttle:60,1');
        Route::get('/departments', [DepartmentController::class, 'index']);

        // G-02: a lookup for the request form, list/queue/report filters and the order pool, so like /departments it
        // needs `request:view` (or the settings read). A web token alone is no longer enough.
        Route::get('/request-types', function (Request $request) {
            $user = $request->user();
            abort_unless($user->hasPermission('request:view') || $user->hasPermission('settings:request-types-read'), 403);

            return RequestType::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'requires_business_ref']);
        });

        Route::get('/requests', [DistributionRequestController::class, 'index']);
        Route::get('/requests/control-view', [DistributionRequestController::class, 'controlView']);
        Route::get('/requests/erp-items', [ItemController::class, 'index'])->middleware('throttle:60,1,erp-items');
        Route::get('/requests/summary', [DistributionRequestController::class, 'summary']);
        Route::get('/requests/history', [DistributionRequestController::class, 'history']);
        // Status-based trip monitoring and KPI report (UI redesign P2/P3; SECURITY-PLAN ST-01, API-SPEC §5.7).
        Route::get('/trips', [TripMonitorController::class, 'index'])->middleware('throttle:60,1');
        Route::get('/reports/kpis', [KpiReportController::class, 'index'])->middleware('throttle:30,1');
        Route::post('/requests', [DistributionRequestController::class, 'store'])->middleware('throttle:60,1,request-store');
        Route::get('/requests/{distributionRequest}', [DistributionRequestController::class, 'show']);
        Route::match(['patch', 'put'], '/requests/{distributionRequest}', [DistributionRequestController::class, 'update'])->middleware('throttle:60,1,request-update');
        Route::post('/requests/{distributionRequest}/submit', [DistributionRequestController::class, 'submit'])->middleware('throttle:60,1,request-submit');
        // Retired by CR-0001 (department approval, emergency path): 410 ENDPOINT_RETIRED for one release.
        Route::post('/requests/{distributionRequest}/decide', [DistributionRequestController::class, 'retired'])->middleware('throttle:30,1,request-decide');
        Route::post('/requests/{distributionRequest}/validate', [DistributionRequestController::class, 'validateRequest'])->middleware('throttle:60,1,request-validate');
        Route::post('/requests/{distributionRequest}/emergency-approve', [DistributionRequestController::class, 'retired'])->middleware('throttle:30,1,request-emergency');
        Route::post('/requests/{distributionRequest}/cancel', [DistributionRequestController::class, 'cancel'])->middleware('throttle:60,1,request-cancel');
        Route::get('/requests/{distributionRequest}/delivery', [DistributionRequestController::class, 'delivery'])->whereUuid('distributionRequest');
        Route::post('/requests/{distributionRequest}/close', [DistributionRequestController::class, 'close'])->whereUuid('distributionRequest')->middleware('throttle:60,1,request-close');
        Route::get('/requests/{distributionRequest}/warnings', [DistributionRequestController::class, 'warnings'])->whereUuid('distributionRequest');
        Route::post('/requests/{distributionRequest}/warnings/{code}/dismiss', [DistributionRequestController::class, 'dismissWarning'])->whereUuid('distributionRequest')->middleware('throttle:60,1,request-warning-dismiss');
        Route::post('/requests/{distributionRequest}/attachments', [DistributionRequestController::class, 'storeAttachment'])->whereUuid('distributionRequest')->middleware('throttle:30,1');
        // Locations master data (T-055, API-SPEC 5.4a). No DELETE route by design (405); uuid params 404 on other input.
        Route::get('/locations', [LocationController::class, 'index']);
        Route::post('/locations', [LocationController::class, 'store'])->middleware('throttle:60,1,locations-write');
        Route::post('/locations/migrate-from-requests', [LocationMigrationController::class, 'store'])->middleware('throttle:3,1,locations-migrate');
        Route::get('/locations/{location}', [LocationController::class, 'show'])->whereUuid('location');
        Route::patch('/locations/{location}', [LocationController::class, 'update'])->whereUuid('location')->middleware('throttle:60,1,locations-write');
        Route::post('/requests/{distributionRequest}/locations', [RequestLocationController::class, 'store'])->whereUuid('distributionRequest')->middleware('throttle:60,1,locations-write');
        // Customer and employee masters (API-SPEC 5.4b). No DELETE route by design: records are deactivated.
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::post('/customers', [CustomerController::class, 'store'])->middleware('throttle:60,1,customers-write');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereUuid('customer');
        Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->whereUuid('customer')->middleware('throttle:60,1,customers-write');
        Route::get('/employees', [EmployeeController::class, 'index']);
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('throttle:60,1,employees-write');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereUuid('employee');
        Route::patch('/employees/{employee}', [EmployeeController::class, 'update'])->whereUuid('employee')->middleware('throttle:60,1,employees-write');
        // Fleet master data (T-024, API-SPEC §5.4) — no delete routes by design.
        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::post('/vehicles', [VehicleController::class, 'store'])->middleware('throttle:60,1,vehicle-store');
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show'])->whereUuid('vehicle');
        Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update'])->whereUuid('vehicle')->middleware('throttle:60,1,vehicle-update');
        Route::post('/vehicles/{vehicle}/status', [VehicleController::class, 'changeStatus'])->whereUuid('vehicle')->middleware('throttle:60,1,vehicle-status');
        Route::get('/vehicles/{vehicle}/availability', [VehicleController::class, 'availability'])->whereUuid('vehicle');
        Route::post('/vehicles/{vehicle}/downtime/clear', [VehicleController::class, 'clearDowntime'])->whereUuid('vehicle')->middleware('throttle:30,1,vehicle-downtime-clear');
        Route::post('/vehicles/{vehicle}/documents', [VehicleDocumentController::class, 'store'])->whereUuid('vehicle')->middleware('throttle:30,1,vehicle-document-store');
        Route::get('/vehicles/{vehicle}/documents/{attachmentId}', [VehicleDocumentController::class, 'download'])->whereUuid(['vehicle', 'attachmentId']);
        Route::delete('/vehicles/{vehicle}/documents/{attachmentId}', [VehicleDocumentController::class, 'destroy'])->whereUuid(['vehicle', 'attachmentId'])->middleware('throttle:30,1,vehicle-document-delete');
        // ERP connection settings, super_admin only (T-071, API-SPEC 5.8). The secret is write-only.
        Route::get('/integrations/erp/connection', [ConnectionController::class, 'show']);
        Route::post('/integrations/erp/status-key', [StatusKeyController::class, 'store'])->middleware('throttle:10,1,erp-status-key');
        Route::delete('/integrations/erp/status-key', [StatusKeyController::class, 'destroy'])->middleware('throttle:10,1,erp-status-key');
        Route::put('/integrations/erp/connection', [ConnectionController::class, 'update'])->middleware('throttle:20,1,erp-connection');
        Route::get('/integrations/erp/master-data', [MasterDataController::class, 'show'])->middleware('throttle:60,1,erp-master-data');
        Route::post('/integrations/erp/master-data', [MasterDataController::class, 'store'])->middleware('throttle:10,1,erp-master-data-pull');
        Route::get('/integrations/erp/customers', [CustomerImportController::class, 'index'])->middleware('throttle:20,1,erp-customers');
        Route::post('/integrations/erp/customers', [CustomerImportController::class, 'store'])->middleware('throttle:10,1,erp-customers-import');
        Route::get('/integrations/erp/warehouses', [WarehouseController::class, 'index'])->middleware('throttle:20,1,erp-warehouses');
        Route::post('/integrations/erp/warehouses', [WarehouseController::class, 'store'])->middleware('throttle:10,1,erp-warehouses-import');
        Route::post('/integrations/erp/connection/test', [ConnectionController::class, 'test'])->middleware('throttle:6,1,erp-connection-test');
        // ERP sync (T-072, API-SPEC 5.8). Run ids are read as plain strings and looked up after authorization (no binding before `abilities:web`).
        Route::post('/integrations/erp/sync', [SyncController::class, 'store'])->middleware('throttle:6,1,erp-sync');
        Route::get('/integrations/erp/sync-runs', [SyncController::class, 'runs']);
        Route::get('/integrations/erp/sync-runs/{run}', [SyncController::class, 'run'])->whereUuid('run');
        Route::get('/integrations/erp/status', [SyncController::class, 'status']);
        Route::get('/integrations/erp/quarantine', [SyncController::class, 'quarantine']);
        Route::post('/integrations/erp/quarantine/{id}/retry', [SyncController::class, 'retry'])->whereUuid('id')->middleware('throttle:30,1,erp-quarantine-retry');

        Route::get('/readiness/warnings', [ReadinessWarningController::class, 'index']);
        Route::post('/readiness/warnings/{warning}/clear', [ReadinessWarningController::class, 'clear'])->whereUuid('warning')->middleware('throttle:30,1');
        Route::get('/crew', [CrewMemberController::class, 'index']);
        Route::post('/crew', [CrewMemberController::class, 'store'])->middleware('throttle:60,1,crew-store');
        Route::get('/crew/login-candidates', [CrewMemberController::class, 'loginCandidates']);
        Route::get('/crew/{crewMember}', [CrewMemberController::class, 'show']);
        Route::patch('/crew/{crewMember}', [CrewMemberController::class, 'update'])->middleware('throttle:60,1,crew-update');
        // Crew PII reveal (T-065, PC-03): one field of one record, audited, 30 per hour per user. POST so the value never rides in a URL.
        Route::post('/crew/{crewMember}/reveal', [CrewPiiController::class, 'reveal'])->whereUuid('crewMember')->middleware('throttle:60,1,pii-reveal'); // above the app's 30/hour rule (audited refusal, AL-08), so that rule decides
        Route::get('/crew/{crewMember}/leaves', [CrewLeaveController::class, 'index'])->whereUuid('crewMember');
        Route::post('/crew/{crewMember}/leaves', [CrewLeaveController::class, 'store'])->whereUuid('crewMember')->middleware('throttle:60,1,crew-leave-store');
        Route::delete('/crew/{crewMember}/leaves/{leave}', [CrewLeaveController::class, 'destroy'])->whereUuid(['crewMember', 'leave'])->middleware('throttle:60,1,crew-leave-delete');

        // Plans: builder (T-026) and lifecycle (T-027).
        Route::get('/plans', [PlanController::class, 'index']);
        Route::post('/plans', [PlanController::class, 'store'])->middleware('throttle:30,1');
        Route::get('/plans/pool', [PlanController::class, 'pool']); // before {plan}; FR-012a (T-068)
        Route::get('/plans/stock/{distributionRequest}', [TripLoadingController::class, 'requestStock'])->whereUuid('distributionRequest')->middleware('throttle:120,1,erp-plan-stock');
        Route::get('/plans/cost-rates', [TripCostRateController::class, 'show']); // before {plan}
        Route::put('/plans/cost-rates', [TripCostRateController::class, 'update'])->middleware('throttle:30,1');
        Route::post('/plans/route-matrix', RouteMatrixController::class)->middleware('throttle:60,1,route-matrix');
        Route::post('/plans/{plan}/trips/{tripCode}/loading-documents', [LoadingDocumentController::class, 'store'])->whereUuid('plan')->middleware('throttle:30,1');
        Route::get('/plans/{plan}/loading-documents/{documentId}', [LoadingDocumentController::class, 'download'])->whereUuid(['plan', 'documentId']);
        Route::delete('/plans/{plan}/loading-documents/{documentId}', [LoadingDocumentController::class, 'destroy'])->whereUuid(['plan', 'documentId'])->middleware('throttle:30,1');
        Route::get('/plans/{plan}', [PlanController::class, 'show']);
        Route::patch('/plans/{plan}', [PlanController::class, 'update'])->middleware('throttle:60,1');
        Route::post('/plans/{plan}/allocations', [PlanController::class, 'allocate'])->middleware('throttle:120,1'); // cylinder unit moves (T-068)
        Route::post('/plans/{plan}/validate', [PlanController::class, 'validatePlan'])->middleware('throttle:60,1');
        Route::post('/plans/{plan}/submit', [PlanController::class, 'submit'])->middleware('throttle:30,1');
        Route::post('/plans/{plan}/approve', [PlanController::class, 'approve'])->middleware('throttle:30,1');
        Route::post('/plans/{plan}/reject', [PlanController::class, 'reject'])->middleware('throttle:30,1');
        Route::post('/plans/{plan}/cancel', [PlanController::class, 'cancel'])->middleware('throttle:30,1');
        Route::get('/plans/{plan}/versions', [PlanController::class, 'versions']);

        // Controlled changes to active plans (T-028, FR-017).
        Route::get('/plans/{plan}/changes', [PlanChangeController::class, 'index']);
        Route::post('/plans/{plan}/changes', [PlanChangeController::class, 'store'])->middleware('throttle:30,1');
        Route::get('/plan-changes/{planChange}', [PlanChangeController::class, 'show']);
        Route::post('/plan-changes/{planChange}/approve', [PlanChangeController::class, 'approve'])->middleware('throttle:30,1');
        Route::post('/plan-changes/{planChange}/reject', [PlanChangeController::class, 'reject'])->middleware('throttle:30,1');
        // Work orders (SPK) and the crew chosen on them from the people present today.
        Route::get('/work-orders', [WorkOrderController::class, 'index'])->middleware('throttle:120,1');
        Route::get('/work-orders/{trip}', [WorkOrderController::class, 'show'])->whereUuid('trip');
        Route::get('/work-orders/{trip}/crew-options', [WorkOrderController::class, 'crewOptions'])->whereUuid('trip')->middleware('throttle:60,1');
        Route::put('/work-orders/{trip}/crew', [WorkOrderController::class, 'assignCrew'])->whereUuid('trip')->middleware('throttle:60,1');
        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::put('/attendance/{crewMember}', [AttendanceController::class, 'update'])->whereUuid('crewMember')->middleware('throttle:120,1');
        // Trip assign and cancel (T-063, R-2); both audit as plan.trip_* on the plan.
        Route::post('/trips/{trip}/assign', [TripController::class, 'assign'])->middleware('throttle:60,1');
        // Evidence photos (T-075, SR-47): policy check on every request, `nosniff`, fixed content type.
        // Supervisor review read and review decision (T-076, R-3 `trip:events`; dist_admin 403).
        Route::get('/trips/{trip}/events', [TripEventController::class, 'index'])->whereUuid('trip')->middleware('throttle:120,1');
        Route::post('/trips/{trip}/events/{clientEventId}/review', [TripEventController::class, 'review'])->whereUuid(['trip', 'clientEventId'])->middleware('throttle:60,1');
        Route::get('/trips/{trip}/evidence/{upload}', [TripEvidenceController::class, 'show'])->whereUuid(['trip', 'upload'])->middleware('throttle:240,1');
        Route::post('/trips/{trip}/cancel', [TripController::class, 'cancel'])->middleware('throttle:30,1');
        Route::post('/plan-changes/{planChange}/cancel', [PlanChangeController::class, 'cancel'])->middleware('throttle:30,1');

        // Day-of readiness (T-067, FR-025a): loading check (SOD-05), checklist template (SOD-18), trip readiness, web check-in on behalf.
        Route::put('/plans/{plan}/loading-check', [LoadingCheckController::class, 'update'])->middleware('throttle:60,1');
        Route::get('/readiness/trips/{trip}', [ReadinessController::class, 'show'])->whereUuid('trip');
        Route::get('/readiness/trips/{trip}/loading', [TripLoadingController::class, 'show'])->whereUuid('trip');
        Route::put('/readiness/trips/{trip}/loading', [TripLoadingController::class, 'update'])->whereUuid('trip')->middleware('throttle:60,1');
        Route::get('/readiness/trips/{trip}/loading/stock', [TripLoadingController::class, 'stock'])->whereUuid('trip')->middleware('throttle:20,1,erp-stock');
        Route::post('/readiness/trips/{trip}/loading/purchase', [TripLoadingController::class, 'purchase'])->whereUuid('trip')->middleware('throttle:30,1');
        Route::post('/readiness/trips/{trip}/check-in', [ReadinessController::class, 'checkIn'])->whereUuid('trip')->middleware('throttle:60,1');
        Route::get('/readiness/checklist-template', [ReadinessController::class, 'template']);
        Route::put('/readiness/checklist-template', [ReadinessController::class, 'updateTemplate'])->middleware('throttle:30,1');
        Route::post('/readiness/checklist-template/changes/{templateChange}/confirm', [ReadinessController::class, 'confirmChange'])->whereUuid('templateChange')->middleware('throttle:30,1');

        // Cargo compatibility matrix (T-025) — no create/delete by design.
        Route::get('/cargo-rules', [CargoCompatibilityRuleController::class, 'index']);
        Route::patch('/cargo-rules/{rule}', [CargoCompatibilityRuleController::class, 'update'])->middleware('throttle:30,1,cargo-rule-update');

        Route::get('/requests/attachments/{attachment}/download', [DistributionRequestController::class, 'downloadAttachment'])
            ->name('requests.attachments.download');

        // Role administration (T-053, API-SPEC 5.9). Reads: Super Admin, Manager. Writes: Super Admin. Confirm and reject: Super Admin or Manager (APR-0011).
        Route::get('/admin/users', [UserAdminController::class, 'index']);
        Route::post('/admin/users', [UserAdminController::class, 'store'])->middleware('throttle:30,1,admin-write');
        Route::get('/admin/users/{user}', [UserAdminController::class, 'show'])->whereUuid('user');
        Route::patch('/admin/users/{user}', [UserAdminController::class, 'update'])->whereUuid('user')->middleware('throttle:30,1,admin-write');
        Route::post('/admin/users/{user}/roles', [RoleAdminController::class, 'changeRoles'])->whereUuid('user')->middleware('throttle:30,1,admin-write');
        Route::put('/admin/users/{user}/permissions', [UserAdminController::class, 'permissions'])->whereUuid('user')->middleware('throttle:30,1,admin-write');
        Route::get('/admin/roles', [RoleAdminController::class, 'index']);
        Route::get('/admin/role-changes', [RoleChangeController::class, 'index']);
        Route::post('/admin/role-changes/{change}/confirm', [RoleChangeController::class, 'confirm'])->whereUuid('change')->middleware('throttle:30,1,admin-write');
        Route::post('/admin/role-changes/{change}/reject', [RoleChangeController::class, 'reject'])->whereUuid('change')->middleware('throttle:30,1,admin-write');
        // Field device control (T-073, ADR-0006 D12): `{fieldDevice}` is a `field_devices` row; the device id is revoked for every user.
        Route::get('/admin/field-devices', [FieldDeviceAdminController::class, 'index']);
        Route::post('/admin/field-devices/{fieldDevice}/revoke', [FieldDeviceAdminController::class, 'revoke'])->whereUuid('fieldDevice')->middleware('throttle:30,1,admin-write');
        Route::post('/admin/field-devices/{fieldDevice}/reenable', [FieldDeviceAdminController::class, 'reenable'])->whereUuid('fieldDevice')->middleware('throttle:30,1,admin-write');
        Route::post('/admin/role-changes/{change}/cancel', [RoleChangeController::class, 'cancel'])->whereUuid('change')->middleware('throttle:30,1,admin-write');
    });
});
