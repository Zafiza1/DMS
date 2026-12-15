# Graph Report - dms-t057  (2026-12-15)

## Corpus Check
- 473 files · ~427,166 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 5147 nodes · 12638 edges · 227 communities (131 shown, 96 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 239 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d0ee423a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- DistributionPlan
- RequestStatus
- Illuminate\Database\QueryException
- RbacCatalogueTest
- composer.json
- require-dev
- scripts
- .userWithRole
- Illuminate\Database\Eloquent\Model
- RequestListQuery.php
- config
- RoleCutover
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- FieldUpload
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- .createDraft
- PlanDetail.jsx
- with
- LocationFactory.php
- ApiProblem
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- Illuminate\Http\JsonResponse
- LocationType
- App\Domain\Identity\Models\Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RuntimeException
- FieldTablesSchemaTest.php
- VehicleController.php
- App\Models\User
- ErpCursor
- FleetMasterDataTest.php
- Illuminate\Support\Facades\DB
- DistributionRequestController.php
- LocationMigrationTest
- PlanChangeApplier
- pg.sh
- Icon
- PlanLifecycleTest
- RoleChangeRequestFactory.php
- PlanChangeQaTest
- run.sh
- backend/package.json
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- RoleChangeRequest
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- RoleChangeController
- FleetDetailSchemaPgTest.php
- ErpDocument
- ErpSyncServiceTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- Illuminate\Foundation\Auth\Access\AuthorizesRequests
- CrewPiiMigrationTest
- Illuminate\Foundation\Http\FormRequest
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- ConstraintEngineTest.php
- ErrorCatalogueTest.php
- .of
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- App\Domain\Identity\Models\Role
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- ConstraintViolation
- Closure
- PlanLifecycle
- RbacSeeder.php
- Illuminate\Validation\Validator
- CrewPiiMigrationTest.php
- LocationsSchemaTest
- ChangePasswordTest
- IntakeService
- ErrorCodeScanner
- Reencrypt.php
- 2026_12_05_190000_019_create_role_tables.php
- PlanChangeTest.php
- .message
- .as
- CrewRole
- VehicleStatus
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Illuminate\Support\Str
- CrewRoleReportTest.php
- ReadinessSchemaPgTest
- MockErpAdapterTest
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- RequestFilterTest
- ErpRequestMapper.php
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- Queue.jsx
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- VehicleAttachment
- FieldDevice
- DowntimePermissionTest
- ErpSchemaTest
- ErpMapperTest
- RequestListQuery
- TripJobStatus
- TripReadinessWarning
- Shipment
- VehicleRequest
- PlanConstraintChecker.php
- ErrorCatalogueTest
- VehicleBlockMigrationTest
- PlanChangeQaTest.php
- .withTwoOfEach
- MultiRoleSodTest
- backend/vite.config.js
- Tests\Support\PgTestCase
- bootstrap/app.php
- UserAdminService.php
- env
- DbGrantsTest.php
- ErpConnectionSecretTest
- .windowDays
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- SuspendsHardening
- ErrorFormatTest
- AppServiceProvider
- AdminTestCase
- TokenMigrationGuardTest
- App\Support\Errors\ApiProblem
- AdminChangeNotification
- ErrorCatalogue
- 2026_12_03_050200_create_audit_outbox_tables.php
- .rcr
- VehicleDetailResource.php
- VehicleController
- Vehicle
- 2026_12_03_050100_create_distribution_requests_tables.php
- VehicleDocumentController
- 2026_12_05_270000_027_protect_role_admin_tables.php
- scripts
- 2026_12_05_250000_025_users_must_change_password.php
- scripts
- .role
- TokenLifetimeTest
- VehicleAvailability
- RequestPriority
- PrivilegedRolesConfigTest
- VehicleBlockType
- PlanChangeSource
- VehicleOwnership
- 0001_01_01_000001_create_cache_table.php
- .rawVehicle
- PendingCredentialsPgTest
- 2026_12_04_100000_create_fleet_tables.php
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- UserFactory

## God Nodes (most connected - your core abstractions)
1. `User` - 235 edges
2. `DistributionRequest` - 116 edges
3. `DistributionPlan` - 91 edges
4. `Vehicle` - 86 edges
5. `RoleChangeRequest` - 56 edges
6. `Icon()` - 51 edges
7. `TestCase` - 50 edges
8. `Trip` - 48 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `CrewMember` - 45 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#10}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#11}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (227 total, 96 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.11
Nodes (4): PlanBuilderApiTest, {closure#1}(), RequestQueueQaTest, RequestQueueTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "DistributionPlan"
Cohesion: 0.05
Nodes (17): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, {closure#2}(), PlanController (+9 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (23): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+15 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.07
Nodes (7): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, TokenMigrationGuardPgTest, PgRequirement, PgTestCase

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (24): AuditLog, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#2}(), {closure#1}(), ErpConnection, ErpSyncCursor (+16 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (6): {closure#11}(), {closure#17}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#38}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.09
Nodes (10): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), RoleCutoverRollback, {closure#1}() (+2 more)

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 22 - "FieldUpload"
Cohesion: 0.10
Nodes (6): FieldUpload, {closure#10}(), TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (10): VehicleResource, PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, ManualIntakeControlQuery, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+2 more)

### Community 37 - ".createDraft"
Cohesion: 0.06
Nodes (4): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ApiProblem"
Cohesion: 0.24
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.06
Nodes (7): FieldAssistSession, RoleMigrationBatch, Trip, FieldAssistSessionFactory, RoleMigrationBatchFactory, TripFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+18 more)

### Community 50 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (7): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService, AuthController

### Community 51 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 53 - "App\Domain\Identity\Models\Role"
Cohesion: 0.11
Nodes (7): {closure#1}(), PendingCredential, Permission, Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "RuntimeException"
Cohesion: 0.11
Nodes (11): ErpAdapterResolver, ErpSourceAdapter, ErpOwnershipLost, ErpSyncInProgress, ErpFailureTracker, {closure#1}(), ErpRunRegistry, {closure#1}() (+3 more)

### Community 60 - "App\Models\User"
Cohesion: 0.12
Nodes (19): {closure#1}(), DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

### Community 61 - "ErpCursor"
Cohesion: 0.09
Nodes (10): ErpCursor, ErpDocument, ErpPage, ErpPartner, ErpRejectedDocument, ErpAdapterException, {closure#1}(), {closure#4}() (+2 more)

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (10): CargoRuleHseGateTest, ErpPriorityTest, ErpRunLogTest, ExampleTest, VehicleTestCase, RealLoginTest, RevokeAllTokensTest, ErpSyncFixtures (+2 more)

### Community 66 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 69 - "PlanLifecycleTest"
Cohesion: 0.06
Nodes (3): PlanChangeTest, PlanLifecycleTest, PlanningAuthorizationTest

### Community 73 - "backend/package.json"
Cohesion: 0.17
Nodes (15): devDependencies, concurrently@^10.0.3, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite, vite (+7 more)

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.29
Nodes (7): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME

### Community 76 - "api"
Cohesion: 0.15
Nodes (18): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), fieldErrors(), getToken() (+10 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "VehicleBlock"
Cohesion: 0.11
Nodes (6): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlock, VehicleBlockFactory

### Community 80 - "RoleChangeRequest"
Cohesion: 0.09
Nodes (14): {closure#3}(), {closure#2}(), {closure#1}(), ExpireRoleChanges, AdminNotifier, {closure#1}(), {closure#2}(), {closure#3}() (+6 more)

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.12
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.24
Nodes (4): {closure#28}(), {closure#29}(), PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "ErpDocument"
Cohesion: 0.09
Nodes (7): ErpOutcome, ErpRequestDraft, ErpRequestMapper, {closure#1}(), {closure#2}(), ErpDocumentProcessor, RequestWarnings

### Community 90 - "ErpSyncServiceTest"
Cohesion: 0.15
Nodes (3): MockErpAdapter, __construct(), ErpSyncServiceTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 93 - "Illuminate\Foundation\Auth\Access\AuthorizesRequests"
Cohesion: 0.09
Nodes (9): {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, CrewMemberResource, LocationMigrationController, LocationMigrationTool, CargoCompatibilityRuleController (+1 more)

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 96 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (7): CancelDistributionRequest, IndonesianMessages, IntakeRules, StoreDistributionRequest, UpdateDistributionRequest, UploadRequestAttachment, ValidateDistributionRequest

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}(), {closure#20}() (+9 more)

### Community 100 - "ConstraintEngineTest.php"
Cohesion: 0.10
Nodes (9): ViolationCode, CargoCompatibilityRule, {closure#1}(), CargoClass, Fragile, General, Hazardous, LiquidGas (+1 more)

### Community 103 - ".of"
Cohesion: 0.12
Nodes (14): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+6 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (17): FieldEventDiscard, FieldEventReview, AppSetting, CrewLeave, Shift, DataMigrationLog, AppSettingFactory, CrewLeaveFactory (+9 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.19
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.05
Nodes (24): AuditLogger, LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}() (+16 more)

### Community 117 - "ConstraintViolation"
Cohesion: 0.17
Nodes (7): {closure#1}(), ConstraintRefusal, ConstraintViolation, RuleSeverity, Error, Warning, GET /api/v1/_c/rules()

### Community 118 - "Closure"
Cohesion: 0.07
Nodes (9): {closure#1}(), EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, SelectableLocation, CorrelationId, RejectMalformedJson, POST /api/v1/_t/validate() (+1 more)

### Community 119 - "PlanLifecycle"
Cohesion: 0.16
Nodes (6): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), PlanLifecycle, PlanSnapshot

### Community 120 - "RbacSeeder.php"
Cohesion: 0.13
Nodes (6): RetiredRoles, PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder

### Community 121 - "Illuminate\Validation\Validator"
Cohesion: 0.16
Nodes (3): {closure#2}(), {closure#1}(), {closure#1}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.10
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 124 - "ChangePasswordTest"
Cohesion: 0.15
Nodes (3): TokenIssuer, ChangePasswordTest, RoleRemovedTokenTest

### Community 125 - "IntakeService"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), IntakeService, {closure#4}()

### Community 127 - "Reencrypt.php"
Cohesion: 0.06
Nodes (9): {closure#1}(), {closure#2}(), Reencrypt, EncryptedColumns, ReencryptRefused, ReencryptPgTest, ReencryptCommandTest, ReencryptCoverageTest (+1 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "PlanChangeTest.php"
Cohesion: 0.04
Nodes (5): {closure#1}(), AvailabilityRedactionTest, {closure#1}(), {closure#6}(), {closure#7}()

### Community 130 - ".message"
Cohesion: 0.13
Nodes (5): RequestProblem, AttachmentService, {closure#1}(), {closure#3}(), UrgentReason

### Community 131 - ".as"
Cohesion: 0.09
Nodes (4): DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest

### Community 132 - "CrewRole"
Cohesion: 0.10
Nodes (11): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, StopRole, Delivery, Depot (+3 more)

### Community 133 - "VehicleStatus"
Cohesion: 0.15
Nodes (10): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#24}(), {closure#27}() (+2 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.16
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 146 - "ErpRequestMapper.php"
Cohesion: 0.24
Nodes (5): {closure#1}(), ErpLine, {closure#2}(), {closure#1}(), {closure#3}()

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.14
Nodes (5): RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff, report(), up()

### Community 149 - "Illuminate\Foundation\Testing\DatabaseTransactions"
Cohesion: 0.06
Nodes (4): ErpAppRolePgTest, ErpConcurrencyPgTest, TokenLifetimePgTest, VehicleApiPgTest

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.19
Nodes (3): RoleCutoverPgTest, RoleCutoverRollbackTest, CutoverScenario

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 158 - "User"
Cohesion: 0.09
Nodes (7): RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "VehicleAttachment"
Cohesion: 0.18
Nodes (3): {closure#1}(), VehicleAttachment, {closure#1}()

### Community 165 - "ErpSchemaTest"
Cohesion: 0.12
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 167 - "RequestListQuery"
Cohesion: 0.22
Nodes (4): {closure#16}(), {closure#26}(), {closure#27}(), RequestListQuery

### Community 168 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (43): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), ShipmentStatus, Cancelled (+35 more)

### Community 171 - "VehicleRequest"
Cohesion: 0.20
Nodes (3): {closure#25}(), VehicleRequest, VehicleExpiryService

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.13
Nodes (7): {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#37}(), {closure#5}()

### Community 175 - "PlanChangeQaTest.php"
Cohesion: 0.07
Nodes (5): Department, PlanVersion, RequestType, DistributionRequestFactory, DmsSeeder

### Community 176 - ".withTwoOfEach"
Cohesion: 0.20
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 178 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 180 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 181 - "UserAdminService.php"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 197 - "ErrorCatalogue"
Cohesion: 0.33
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 198 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 200 - "VehicleDetailResource.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#3}(), VehicleDetailResource

### Community 201 - "VehicleController"
Cohesion: 0.39
Nodes (3): VehicleController, VehicleBlockService, VehicleNotifier

### Community 202 - "Vehicle"
Cohesion: 0.06
Nodes (10): CrewMember, {closure#1}(), Vehicle, FleetPolicy, CrewMemberFactory, {closure#3}(), {closure#5}(), VehicleFactory (+2 more)

### Community 203 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 209 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 214 - "RequestPriority"
Cohesion: 0.33
Nodes (5): RequestPriority, High, Low, Normal, Urgent

### Community 216 - "VehicleBlockType"
Cohesion: 0.40
Nodes (4): VehicleBlockType, Downtime, Maintenance, {closure#1}()

### Community 217 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **124 isolated node(s):** `DriverException`, `Planner`, `WarehouseDeviation`, `Approved`, `Cancelled` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1543 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **96 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanChangeTest.php`, `PlanBuilderApiTest`, `CrewRole`, `DistributionPlan`, `Illuminate\Database\QueryException`, `Illuminate\Support\Str`, `Illuminate\Database\Eloquent\Model`, `FieldEvent`, `RoleCutover`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `FieldUpload`, `AdminProblem`, `LocationsSchemaPgTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `FieldDevice`, `Illuminate\Http\Request`, `Shipment`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanChangeQaTest.php`, `.withTwoOfEach`, `Illuminate\Http\JsonResponse`, `UserAdminService.php`, `App\Domain\Identity\Models\Role`, `LocationApiTest`, `DbGrantsTest.php`, `RoleAdminPgTest`, `Illuminate\Support\Facades\DB`, `AdminTestCase`, `AdminChangeNotification`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `Vehicle`, `VehicleBlock`, `RoleChangeRequest`, `TokenLifetimeTest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RetentionPathPgTest.php`, `ConstraintEngineTest.php`, `ErrorCatalogueTest.php`, `.of`, `App\Domain\Identity\Models\Role`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `Location`, `Closure`, `PlanLifecycle`, `CrewPiiMigrationTest.php`, `ChangePasswordTest`?**
  _High betweenness centrality (0.120) - this node is a cross-community bridge._
- **What connects `DriverException`, `Planner`, `WarehouseDeviation` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Model` to `PlanBuilderApiTest`, `.message`, `PlanChangeTest.php`, `DistributionPlan`, `RequestStatus`, `Illuminate\Database\QueryException`, `Illuminate\Support\Str`, `ErpRequestMapper.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `LocationsSchemaPgTest`, `User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `.createDraft`, `RequestListQuery`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `PlanChangeQaTest.php`, `LocationApiTest`, `ErpCursor`, `FleetMasterDataTest.php`, `Illuminate\Support\Facades\DB`, `DistributionRequestController.php`, `Vehicle`, `ErpDocument`, `ErpSyncServiceTest`, `RequestIntakeSchemaTest.php`, `ConstraintEngineTest.php`, `.of`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `IntakeService`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `PlanBuilderApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.1111111111111111 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `Vehicle` to `PlanChangeTest.php`, `PlanBuilderApiTest`, `.as`, `VehicleStatus`, `Illuminate\Support\Facades\Schema`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `VehicleAttachment`, `Shipment`, `VehicleRequest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanConstraintChecker.php`, `ConstraintEngineTest`, `PlanChangeQaTest.php`, `Illuminate\Http\JsonResponse`, `VehicleController.php`, `VehicleAvailability.php`, `FleetMasterDataTest.php`, `Illuminate\Support\Facades\DB`, `App\Support\Errors\ApiProblem`, `PlanLifecycleTest`, `VehicleDetailResource.php`, `VehicleDocumentController`, `PlanGherkinGapsTest`, `VehicleBlock`, `App\Domain\Planning\Models\Trip`, `VehicleAvailability`, `FleetDetailSchemaPgTest.php`, `ConstraintEngineTest.php`, `.of`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Validation\Validator`?**
  _High betweenness centrality (0.045) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._