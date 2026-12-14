# Graph Report - dms-t056  (2026-12-14)

## Corpus Check
- 364 files · ~356,772 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 4003 nodes · 9442 edges · 195 communities (110 shown, 85 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 125 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `75a5985d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- App\Models\User
- RequestStatus
- PgHarnessTest.php
- RbacCatalogueTest
- composer.json
- require-dev
- scripts
- .userWithRole
- bootstrap/app.php
- RequestListQuery.php
- config
- RequestPriority
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- RequestIntakeTest
- PlanDetail.jsx
- FleetDetailSchemaTest.php
- with
- LocationFactory.php
- CrewMemberRequest.php
- RoleTablesSchemaTest.php
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- Illuminate\Foundation\Testing\DatabaseTransactions
- 2026_12_05_220000_022_encrypt_crew_pii.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- DistributionPlan
- ErrorCodeScanner
- Vehicle
- TestCase
- LocationType
- LocationMigrationTest
- FieldUpload
- pg.sh
- Icon
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- backend/package.json
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- LocationApiPgTest.php
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- RequestQueueTest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- CrewPii
- ErpSyncRun
- RoleTablesPgTest.php
- Queue.jsx
- RoleMigrationBatch
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RetentionPathPgTest
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- RequestProblem
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- 0001_01_01_000002_create_jobs_table.php
- FieldDevice
- ErpSchemaPgTest.php
- .assertTriggerRefuses
- CrewPiiMigrationTest.php
- RequestService
- VehicleBlockMigrationTest.php
- Queue.jsx
- Illuminate\Database\Eloquent\Builder
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- Role
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Database\QueryException
- LocationController.php
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- CrewPiiPgTest
- .of
- ReadinessSchemaPgTest
- TripStatus
- PlanConstraintChecker.php
- RequestValidationSodTest
- Illuminate\Support\Str
- VehicleController.php
- .record
- User
- FieldTablesPgTest
- VehicleFactory
- DistributionRequestController.php
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- Shipment
- LocationPolicy
- RequestIntakePgTest.php
- TokenMigrationGuardPgTest
- scripts
- LocationFormRequest
- RequestQueueQaTest
- DowntimePermissionTest
- ErpSchemaTest
- VehicleBlockOrigin
- ApiProblem
- CrewMemberController.php
- TripReadinessWarning
- Shipment
- PlanChangeSource
- Illuminate\Foundation\Testing\RefreshDatabase
- CargoCompatibilityRule
- api.php
- scripts
- VehicleBlockType
- ErrorFormatTest
- ErrorCatalogueTest
- FieldAssistSession
- 2026_12_03_050100_create_distribution_requests_tables.php
- env
- RbacLists.php
- .message
- DistributionPlanPolicy
- .throw
- ConstraintViolation
- PlanVersion
- CrewMemberFactory
- Illuminate\Database\Seeder
- Illuminate\Database\Eloquent\Builder
- RevokeAllTokensTest

## God Nodes (most connected - your core abstractions)
1. `User` - 174 edges
2. `DistributionRequest` - 120 edges
3. `DistributionPlan` - 100 edges
4. `Trip` - 68 edges
5. `TestCase` - 58 edges
6. `Vehicle` - 54 edges
7. `CrewMember` - 53 edges
8. `Icon()` - 51 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `Location` - 42 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#20}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Requests/Http/Queries/RequestListQuery.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php

## Import Cycles
- None detected.

## Communities (195 total, 85 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (11): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+3 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "App\Models\User"
Cohesion: 0.07
Nodes (18): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (23): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+15 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.14
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.08
Nodes (5): RetiredRoles, PermissionCatalogue, {closure#1}(), RbacSeeder, RbacCatalogueTest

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

### Community 13 - "bootstrap/app.php"
Cohesion: 0.14
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RequestPriority"
Cohesion: 0.33
Nodes (5): RequestPriority, High, Low, Normal, Urgent

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 22 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (14): FieldEvent, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, RequestApproval, RequestAttachment (+6 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (8): AuthController, PlanChangeController, PlanChangeResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.13
Nodes (10): CrewRole, Crew, Driver, Helper, {closure#1}(), {closure#2}(), CorrelationId, RejectMalformedJson (+2 more)

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "DistributionRequest"
Cohesion: 0.09
Nodes (7): {closure#10}(), {closure#11}(), {closure#13}(), {closure#3}(), {closure#7}(), DistributionRequest, DistributionRequestPolicy

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 59 - "DistributionPlan"
Cohesion: 0.09
Nodes (6): {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#2}(), PlanLifecycle

### Community 62 - "Vehicle"
Cohesion: 0.09
Nodes (5): CrewMember, Vehicle, FleetPolicy, {closure#1}(), {closure#2}()

### Community 63 - "TestCase"
Cohesion: 0.07
Nodes (11): ViolationCode, CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, DmsSeeder (+3 more)

### Community 64 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "FieldUpload"
Cohesion: 0.12
Nodes (4): FieldUpload, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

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

### Community 80 - "LocationApiPgTest.php"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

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
Cohesion: 0.17
Nodes (5): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 96 - "ErpSyncRun"
Cohesion: 0.07
Nodes (6): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleMigrationBatch"
Cohesion: 0.08
Nodes (4): RoleChangeRequest, RoleMigrationBatch, RoleChangeRequestFactory, RoleMigrationBatchFactory

### Community 103 - "PlanChangeRequest"
Cohesion: 0.18
Nodes (6): PlanChangeDecided, PlanChangeRequested, {closure#3}(), {closure#4}(), PlanChangeRequest, PlanChangeRequestPolicy

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.14
Nodes (5): TokenIssuer, {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.06
Nodes (23): {closure#1}(), {closure#4}(), Migration013Rollback, {closure#1}(), Migration015Rollback, RevokeAllTokens, OperatorIdentity, applyChunk() (+15 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (14): FieldEventReview, AppSetting, CrewLeave, Shift, VehicleAttachment, AppSettingFactory, CrewLeaveFactory, DataMigrationLogFactory (+6 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "RequestProblem"
Cohesion: 0.12
Nodes (4): RequestProblem, {closure#1}(), {closure#3}(), UrgentReason

### Community 113 - "ProtectedRows"
Cohesion: 0.15
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.09
Nodes (13): LocationSource, Master, Migration, RequestForm, {closure#4}(), {closure#5}(), RequestLocationController, Location (+5 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.12
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.07
Nodes (3): ChangeNotApplicable, {closure#5}(), {closure#6}()

### Community 123 - "RequestService"
Cohesion: 0.13
Nodes (7): AttachmentService, {closure#1}(), {closure#2}(), IntakeService, RequestService, RequestWarnings, {closure#4}()

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 131 - "Role"
Cohesion: 0.07
Nodes (8): Department, Permission, Role, {closure#1}(), {closure#2}(), {closure#3}(), DistributionRequestFactory, UserFactory

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.05
Nodes (19): StorePlanChangeRequest, StopRole, Delivery, Depot, Pickup, Return, ServicePoint, {closure#1}() (+11 more)

### Community 135 - "LocationController.php"
Cohesion: 0.13
Nodes (7): LocationController, LocationMigrationController, StoreLocationRequest, LocationResource, CargoCompatibilityRuleController, {closure#1}(), CargoCompatibilityRuleResource

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".of"
Cohesion: 0.13
Nodes (10): {closure#1}(), {closure#2}(), {closure#5}(), PlanChangeService, PlanChangeStatus, Approved, Cancelled, Pending (+2 more)

### Community 141 - "TripStatus"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), {closure#7}(), PlanStatus, Active, Cancelled, Draft, PendingApproval (+1 more)

### Community 142 - "PlanConstraintChecker.php"
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), TripStatus, Assigned (+9 more)

### Community 144 - "Illuminate\Support\Str"
Cohesion: 0.08
Nodes (4): AuditLog, FieldEventDiscard, FieldEventDiscardFactory, FieldEventFactory

### Community 145 - "VehicleController.php"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 146 - ".record"
Cohesion: 0.11
Nodes (10): AuditLogger, {closure#1}(), LocationMigrationTool, {closure#1}(), {closure#2}(), PlanBuilder, {closure#4}(), {closure#5}() (+2 more)

### Community 147 - "User"
Cohesion: 0.08
Nodes (10): RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, DataMigrationLog, {closure#1}(), ChecklistItem, RequestItem, RequestLocation (+2 more)

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.17
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 157 - "Shipment"
Cohesion: 0.10
Nodes (6): Shipment, ShipmentFactory, {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - "LocationFormRequest"
Cohesion: 0.16
Nodes (3): LocationFormRequest, StoreRequestLocationRequest, UpdateLocationRequest

### Community 166 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 167 - "ApiProblem"
Cohesion: 0.16
Nodes (4): ApiProblem, ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "CrewMemberController.php"
Cohesion: 0.16
Nodes (5): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberRequest, CrewMemberResource

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (20): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#10}() (+12 more)

### Community 171 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 172 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.10
Nodes (3): MassAssignmentRequestTest, RealLoginTest, IntakeFixtures

### Community 173 - "CargoCompatibilityRule"
Cohesion: 0.12
Nodes (3): CargoCompatibilityRule, CargoCompatibilityRulePolicy, AppServiceProvider

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "VehicleBlockType"
Cohesion: 0.50
Nodes (3): VehicleBlockType, Downtime, Maintenance

### Community 180 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 184 - ".message"
Cohesion: 0.29
Nodes (3): LocationProblem, {closure#1}(), GET /api/v1/_t/loc/{case}()

### Community 186 - ".throw"
Cohesion: 0.28
Nodes (4): {closure#1}(), ConstraintRefusal, {closure#1}(), GET /api/v1/_c/rules()

### Community 188 - "ConstraintViolation"
Cohesion: 0.31
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

## Knowledge Gaps
- **124 isolated node(s):** `Draft`, `Submitted`, `InReview`, `Validated`, `Revision` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1308 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **85 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Database\QueryException`, `.of`, `.userWithRole`, `TripStatus`, `RequestListQuery.php`, `Illuminate\Support\Str`, `.record`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `LocationsSchemaPgTest`, `TripAssignmentHistory`, `Shipment`, `LocationPolicy`, `RequestIntakePgTest.php`, `RequestQueueQaTest`, `Illuminate\Http\Request`, `CrewMemberRequest.php`, `Shipment`, `DistributionRequest`, `CargoCompatibilityRule`, `FleetApiTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanChangeTest`, `FieldAssistSession`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `LocationApiTest`, `DistributionPlanPolicy`, `DistributionPlan`, `PlanVersion`, `Vehicle`, `TestCase`, `FieldUpload`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RoleMigrationBatch`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `ErrorFormatTest.php`, `FieldDevice`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **What connects `Draft`, `Submitted`, `InReview` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `Role`, `Illuminate\Foundation\Http\FormRequest`, `App\Models\User`, `RequestStatus`, `Illuminate\Database\QueryException`, `RequestListQuery.php`, `RequestValidationSodTest`, `.record`, `User`, `DistributionRequestController.php`, `LocationsSchemaPgTest`, `Shipment`, `LocationPolicy`, `RequestIntakePgTest.php`, `RequestQueueQaTest`, `RequestIntakeTest`, `Shipment`, `Illuminate\Foundation\Testing\RefreshDatabase`, `CargoCompatibilityRule`, `ConstraintEngineTest`, `LocationApiTest`, `Vehicle`, `TestCase`, `RequestWarnings.php`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `ErpSyncRun`, `PlanChangeRequest`, `RequestDataMigrationTest`, `RequestProblem`, `Location`, `RequestService`?**
  _High betweenness centrality (0.070) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Illuminate\Database\QueryException`, `PgHarnessTest.php`, `Illuminate\Support\Str`, `Shipment`, `RequestQueueQaTest`, `DowntimePermissionTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `PlanChangeTest`, `LocationApiTest`, `Vehicle`, `LocationMigrationTest`, `RevokeAllTokensTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.036) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._