# Graph Report - dms-t063  (2026-12-15)

## Corpus Check
- 480 files · ~430,315 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 5194 nodes · 12868 edges · 225 communities (131 shown, 94 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 247 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `aa0d884c`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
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
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- Illuminate\Http\JsonResponse
- CodeSequence
- AppServiceProvider.php
- App\Domain\Planning\Models\DistributionPlan
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- App\Domain\Integrations\Models\ErpSyncRun
- FieldTablesSchemaTest.php
- VehicleController.php
- App\Models\User
- ErpDocument
- Vehicle
- Illuminate\Support\Facades\DB
- IntakeService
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
- .record
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- TripService.php
- FleetDetailSchemaPgTest.php
- ErpDocument
- ErpSyncServiceTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- ErpConnection
- CrewPiiMigrationTest
- Illuminate\Foundation\Http\FormRequest
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeService.php
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- App\Domain\Identity\Models\Role
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSyncServiceTest.php
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- Location
- ErrorFormatTest.php
- LocationsSchemaTest
- RuntimeException
- Role
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- IntakeService.php
- RoleChangeRequest
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- PlanLifecycle.php
- .message
- .as
- CrewMemberController.php
- PlanChangeTest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- ErpSchemaPgTest.php
- RoleChangeService
- ReadinessSchemaPgTest
- CrewPii
- ErpSchemaPgTest
- CrewRoleReportTest.php
- FieldEvent
- MockErpAdapterTest
- ErpRequestMapper.php
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Tests\TestCase
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- Queue.jsx
- ErrorCatalogueTest
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- ErrorCodeScanner
- FieldDevice
- CutoverScenario.php
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeRequest
- ErrorCatalogue
- CrewPiiPgTest
- VehicleBlockMigrationTest.php
- Shipment
- FieldAssistSession
- PlanConstraintChecker.php
- Reencrypt.php
- VehicleBlockMigrationTest
- Illuminate\Database\Eloquent\Factories\Factory
- .withTwoOfEach
- TripCancelTest
- backend/vite.config.js
- 2026_12_05_220000_022_encrypt_crew_pii.php
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- ErpConnectionSecretTest
- ErrorFormatTest
- TokenMigrationGuardTest
- api.php
- VehicleAvailability.php
- PlanVersion
- 2026_12_03_050100_create_distribution_requests_tables.php
- UserAdminService
- .as
- Illuminate\Support\Facades\Route
- EncryptedColumns
- AdminChangeNotification
- 0001_01_01_000002_create_jobs_table.php
- CargoRuleHseGateTest
- .rcr
- FieldEventFactory
- 0001_01_01_000000_create_users_table.php
- VehicleFactory.php
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- scripts
- 2026_12_05_250000_025_users_must_change_password.php
- scripts
- .role
- TokenMigrationGuardPgTest
- RoleChangeService.php
- VehicleBlockOrigin
- PlanChangeSource
- 0001_01_01_000001_create_cache_table.php
- VehicleOwnership
- TokenLifetimePgTest
- .rawVehicle
- RevokeAllTokensTest
- ReadinessResourceType

## God Nodes (most connected - your core abstractions)
1. `User` - 220 edges
2. `DistributionRequest` - 126 edges
3. `Vehicle` - 79 edges
4. `DistributionPlan` - 75 edges
5. `RoleChangeRequest` - 55 edges
6. `Icon()` - 51 edges
7. `TestCase` - 50 edges
8. `Trip` - 46 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `RoleChangeService` - 43 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#20}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Requests/Http/Queries/RequestListQuery.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (225 total, 94 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (6): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "DistributionPlan"
Cohesion: 0.06
Nodes (14): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, {closure#2}(), PlanController (+6 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (21): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+13 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, PgRequirement

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.05
Nodes (6): PermissionCatalogue, {closure#1}(), {closure#2}(), RoleAdminPgTest, RbacCatalogueTest, RbacLists

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 12 - ".userWithRole"
Cohesion: 0.12
Nodes (6): TokenRevoker, TokenValidity, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (24): FieldEventDiscard, AppSetting, Shift, TripReadinessWarning, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot (+16 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (8): RequestPriority, High, Low, Normal, Urgent, {closure#11}(), {closure#19}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.10
Nodes (8): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), RoleCutoverRollback, {closure#1}()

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
Cohesion: 0.12
Nodes (4): FieldUpload, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (12): {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource (+4 more)

### Community 37 - ".createDraft"
Cohesion: 0.05
Nodes (5): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest, IntakeFixtures

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ApiProblem"
Cohesion: 0.24
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

### Community 44 - "DistributionRequest"
Cohesion: 0.06
Nodes (5): Department, RoleMigrationBatch, DistributionRequest, {closure#4}(), RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (29): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+21 more)

### Community 50 - "Illuminate\Http\JsonResponse"
Cohesion: 0.06
Nodes (10): {closure#1}(), VehicleAttachment, {closure#1}(), VehicleDocumentController, AuthController, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}() (+2 more)

### Community 53 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.10
Nodes (7): {closure#2}(), {closure#3}(), PlanEditorTrail, {closure#1}(), {closure#2}(), PlanLifecycle, {closure#5}()

### Community 54 - "LocationApiTest"
Cohesion: 0.05
Nodes (19): {closure#1}(), EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, SelectableLocation, {closure#15}(), CorrelationId, RejectMalformedJson (+11 more)

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "App\Domain\Integrations\Models\ErpSyncRun"
Cohesion: 0.10
Nodes (9): ErpAdapterResolver, ErpFailureTracker, ErpRunRegistry, {closure#1}(), {closure#2}(), {closure#3}(), ErpSyncService, ErpSyncFailure (+1 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.03
Nodes (28): VehicleBlockType, Downtime, Maintenance, VehicleStatus, Assigned, Available, Downtime, Maintenance (+20 more)

### Community 60 - "App\Models\User"
Cohesion: 0.11
Nodes (20): PlanChangeRequestPolicy, TripPolicy, DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+12 more)

### Community 61 - "ErpDocument"
Cohesion: 0.08
Nodes (11): {closure#1}(), ErpDocument, ErpLine, ErpPartner, ErpRejectedDocument, {closure#1}(), {closure#2}(), {closure#4}() (+3 more)

### Community 62 - "Vehicle"
Cohesion: 0.13
Nodes (3): {closure#1}(), Vehicle, FleetPolicy

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.04
Nodes (9): {closure#4}(), AuditLog, CrewMember, DmsSeeder, ExampleTest, RealLoginTest, LegacyGrants, PgTestCase (+1 more)

### Community 64 - "IntakeService"
Cohesion: 0.10
Nodes (9): {closure#1}(), {closure#2}(), DistributionRequestController, CancelDistributionRequest, DistributionRequestResource, AttachmentService, IntakeService, RequestService (+1 more)

### Community 66 - "PlanChangeApplier"
Cohesion: 0.18
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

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

### Community 78 - "PlanGherkinGapsTest"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#6}(), {closure#7}(), PlanGherkinGapsTest

### Community 80 - ".record"
Cohesion: 0.32
Nodes (6): {closure#3}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#6}(), {closure#7}()

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.13
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.16
Nodes (5): {closure#28}(), {closure#29}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 87 - "TripService.php"
Cohesion: 0.13
Nodes (4): PlanSnapshot, {closure#1}(), {closure#2}(), TripService

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.18
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "ErpDocument"
Cohesion: 0.13
Nodes (4): ErpOutcome, ErpRequestDraft, ErpRequestMapper, ErpDocumentProcessor

### Community 90 - "ErpSyncServiceTest"
Cohesion: 0.18
Nodes (3): MockErpAdapter, __construct(), ErpSyncServiceTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 93 - "ErpConnection"
Cohesion: 0.15
Nodes (3): {closure#1}(), ErpConnection, ErpSyncCursor

### Community 96 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.05
Nodes (19): {closure#2}(), StorePlanChangeRequest, StopRole, Delivery, Depot, Pickup, Return, ServicePoint (+11 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}(), {closure#20}() (+9 more)

### Community 103 - "PlanChangeService.php"
Cohesion: 0.08
Nodes (15): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService, PlanChangeStatus, Approved (+7 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.23
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "ErpSyncServiceTest.php"
Cohesion: 0.15
Nodes (5): ErpCursor, ErpPage, ErpSourceAdapter, ErpAdapterException, fetchChanges()

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.05
Nodes (10): AppendOnlyTriggerTest, AttributionFkTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, RetentionPathPgTest, ErpFixtures (+2 more)

### Community 114 - "Location"
Cohesion: 0.05
Nodes (21): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, LocationProblem (+13 more)

### Community 115 - "Location"
Cohesion: 0.12
Nodes (11): AuditLogger, LocationSource, Master, Migration, RequestForm, Location, {closure#1}(), {closure#1}() (+3 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), ConstraintRefusal, ConstraintViolation, RuleSeverity, Error, Warning

### Community 119 - "RuntimeException"
Cohesion: 0.16
Nodes (4): ErpOwnershipLost, ErpSyncInProgress, {closure#1}(), ChangeNotApplicable

### Community 120 - "Role"
Cohesion: 0.12
Nodes (6): {closure#1}(), RetiredRoles, Role, {closure#1}(), DatabaseSeeder, RbacSeeder

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 126 - "RoleChangeRequest"
Cohesion: 0.11
Nodes (3): RoleChangeController, RoleChangePolicy, RoleChangeRequest

### Community 127 - ".rotateKeys"
Cohesion: 0.18
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "PlanLifecycle.php"
Cohesion: 0.09
Nodes (7): {closure#10}(), {closure#11}(), {closure#3}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#1}()

### Community 130 - ".message"
Cohesion: 0.15
Nodes (4): RequestProblem, {closure#1}(), {closure#3}(), UrgentReason

### Community 131 - ".as"
Cohesion: 0.08
Nodes (6): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest, VehicleTestCase

### Community 132 - "CrewMemberController.php"
Cohesion: 0.12
Nodes (9): CrewRole, Crew, Driver, Helper, {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest (+1 more)

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.27
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "RoleChangeService"
Cohesion: 0.20
Nodes (4): AdminNotifier, {closure#1}(), {closure#2}(), RoleChangeService

### Community 144 - "FieldEvent"
Cohesion: 0.12
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 146 - "ErpRequestMapper.php"
Cohesion: 0.22
Nodes (4): {closure#2}(), {closure#3}(), RequestItem, RequestLocation

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.08
Nodes (7): RevokeAllTokens, RoleCutoverSignoffCommand, {closure#1}(), ExpireRoleChanges, RoleCutoverSignoff, report(), up()

### Community 149 - "Tests\TestCase"
Cohesion: 0.07
Nodes (7): ErpPriorityTest, ErpRunLogTest, FleetMasterDataTest, ErpAppRolePgTest, ErpConcurrencyPgTest, VehicleApiPgTest, ErpSyncFixtures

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
Cohesion: 0.17
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 158 - "User"
Cohesion: 0.06
Nodes (15): UserAdminPolicy, PendingCredential, LocationPolicy, CargoCompatibilityRule, {closure#1}(), CargoCompatibilityRulePolicy, CargoClass, Fragile (+7 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 165 - "ErpSchemaTest"
Cohesion: 0.10
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 166 - "PlanChangeRequest"
Cohesion: 0.28
Nodes (3): PlanChangeDecided, PlanChangeRequested, PlanChangeRequest

### Community 167 - "ErrorCatalogue"
Cohesion: 0.23
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (17): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), ViolationCode, {closure#5}() (+9 more)

### Community 171 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.12
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#13}(), {closure#5}()

### Community 173 - "Reencrypt.php"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (15): FieldEventReview, AppSettingFactory, CrewMemberFactory, DataMigrationLogFactory, DistributionPlanFactory, DistributionRequestFactory, FieldEventDiscardFactory, FieldEventReviewFactory (+7 more)

### Community 176 - ".withTwoOfEach"
Cohesion: 0.15
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 177 - "TripCancelTest"
Cohesion: 0.13
Nodes (4): PlanAuditTest, MultiRoleSodTest, TripCancelTest, PlanFixtures

### Community 178 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 179 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 181 - "UserAdminService.php"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 191 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 193 - ".as"
Cohesion: 0.14
Nodes (3): AdminListsTest, AdminTestCase, Apr0012Test

### Community 197 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.21
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

### Community 204 - "TripStatus"
Cohesion: 0.08
Nodes (21): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+13 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 209 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 215 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 216 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 222 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

## Knowledge Gaps
- **124 isolated node(s):** `DriverException`, `Planner`, `WarehouseDeviation`, `Approved`, `Cancelled` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1538 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **94 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanLifecycle.php`, `PlanBuilderApiTest`, `CrewMemberController.php`, `DistributionPlan`, `RbacCatalogueTest`, `RoleChangeService`, `.userWithRole`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `RoleCutover`, `FieldUpload`, `AdminProblem`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `FieldDevice`, `Illuminate\Http\Request`, `Shipment`, `FieldAssistSession`, `DistributionRequest`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `.withTwoOfEach`, `Illuminate\Http\JsonResponse`, `RequestQueueTest`, `UserAdminService.php`, `LocationApiTest`, `DbGrantsTest.php`, `App\Models\User`, `Vehicle`, `PlanVersion`, `UserAdminService`, `.as`, `Illuminate\Support\Facades\DB`, `Illuminate\Support\Facades\Route`, `AdminChangeNotification`, `RoleChangeRequestFactory.php`, `CargoRuleHseGateTest`, `PlanChangeQaTest`, `VehicleBlock`, `.record`, `ProtectedRows.php`, `RoleChangeService.php`, `TripService.php`, `RequestIntakeSchemaTest.php`, `ErrorCatalogueTest.php`, `PlanStateTransitionMatrixTest`, `.userWith`, `Location`, `Location`, `ErrorFormatTest.php`, `Role`, `RequestQueueQaTest`, `ChangePasswordTest`, `RoleChangeRequest`?**
  _High betweenness centrality (0.127) - this node is a cross-community bridge._
- **What connects `DriverException`, `Planner`, `WarehouseDeviation` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `.message`, `RequestStatus`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `ErpRequestMapper.php`, `Tests\TestCase`, `User`, `RequestIntakePgTest.php`, `.createDraft`, `Shipment`, `ConstraintEngineTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Http\JsonResponse`, `RequestQueueTest`, `LocationApiTest`, `App\Models\User`, `ErpDocument`, `Illuminate\Support\Facades\DB`, `IntakeService`, `ErpDocument`, `ErpSyncServiceTest`, `RequestIntakeSchemaTest.php`, `Illuminate\Foundation\Http\FormRequest`, `RequestDataMigrationTest`, `ErpSyncServiceTest.php`, `Location`, `Location`, `RequestQueueQaTest`, `IntakeService.php`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.07142857142857142 - nodes in this community are weakly interconnected._
- **Why does `LocationApiTest` connect `LocationApiTest` to `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._