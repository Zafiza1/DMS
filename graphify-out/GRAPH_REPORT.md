# Graph Report - dms-t056  (2026-12-14)

## Corpus Check
- 364 files · ~361,012 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 4030 nodes · 9432 edges · 191 communities (110 shown, 81 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 127 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `69bf0e24`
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
- with
- LocationFactory.php
- ConstraintEngineTest.php
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- RequestAttachmentTest
- Migration013Rollback.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- PlanController
- ErrorCodeScanner
- User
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
- PlanChangeApplier.php
- LocationController.php
- RoleTablesPgTest.php
- Queue.jsx
- Trip
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RetentionPathPgTest
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\HasFactory
- 2026_12_05_140000_014_request_intake_columns.php
- RequestProblem
- ProtectedRows
- LocationService
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- MassAssignmentRequestTest
- FieldDevice
- ErpSchemaPgTest
- .assertTriggerRefuses
- CrewPiiMigrationTest.php
- App\Domain\Requests\Models\DistributionRequest
- Queue.jsx
- Illuminate\Database\Eloquent\Builder
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- Role
- Illuminate\Foundation\Http\FormRequest
- FleetMasterDataTest
- Illuminate\Routing\Controller
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeRequest
- PlanLifecycle.php
- ReadinessSchemaPgTest
- TripStatus
- PlanConstraintChecker.php
- RequestValidationSodTest
- FieldEventDiscard
- VehicleController.php
- DistributionPlan
- Illuminate\Database\Eloquent\Model
- FieldTablesPgTest
- 2026_12_05_150000_015_request_data_migration.php
- VehicleBlockMigrationTest
- VehicleAttachmentKind
- LocationsSchemaPgTest
- Tests\TestCase
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- Shipment
- FieldEventReview
- RequestIntakePgTest.php
- TokenMigrationGuardPgTest
- scripts
- LocationFormRequest
- RequestQueueQaTest
- DowntimePermissionTest
- ErpSchemaTest
- .suspendHardening
- ApiProblem
- LocationApiTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- PlanResource.php
- PlanChangeSource
- Illuminate\Support\Facades\DB
- CargoCompatibilityRule
- CrewLeave
- scripts
- 2026_12_04_000000_add_distribution_validation_fields.php
- .rcr
- ErrorCatalogueTest
- FieldAssistSession
- env
- RbacLists.php
- Location
- 0001_01_01_000001_create_cache_table.php
- 2026_12_04_100000_create_fleet_tables.php
- .rawVehicle
- .role

## God Nodes (most connected - your core abstractions)
1. `User` - 174 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 91 edges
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
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#2}()` --references--> `TripStatus`  [EXTRACTED]
  backend/app/Domain/Fleet/Services/VehicleAvailability.php → backend/app/Domain/Planning/Enums/TripStatus.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php

## Import Cycles
- None detected.

## Communities (191 total, 81 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.20
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}() (+2 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "App\Models\User"
Cohesion: 0.09
Nodes (18): DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (23): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+15 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.11
Nodes (4): PgHarnessTest, TokenLifetimePgTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.11
Nodes (3): PermissionCatalogue, {closure#1}(), RbacCatalogueTest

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
Cohesion: 0.11
Nodes (6): TokenIssuer, TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.08
Nodes (11): {closure#1}(), ApiProblem, CorrelationId, ErrorRenderer, RejectMalformedJson, {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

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
Cohesion: 0.06
Nodes (12): FieldEvent, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, RequestAttachment, {closure#32}() (+4 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (8): AuthController, CargoCompatibilityRuleResource, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ConstraintEngineTest.php"
Cohesion: 0.09
Nodes (9): {closure#1}(), CargoCompatibilityRule, CargoCompatibilityRulePolicy, CargoClass, Fragile, General, Hazardous, LiquidGas (+1 more)

### Community 44 - "DistributionRequest"
Cohesion: 0.10
Nodes (5): {closure#10}(), {closure#11}(), {closure#7}(), DistributionRequest, {closure#4}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 50 - "PlanChangeTest"
Cohesion: 0.07
Nodes (4): PlanChangeDecided, PlanChangeRequested, GET /request-types(), PlanChangeTest

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "Migration013Rollback.php"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 54 - "LocationApiTest"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 62 - "User"
Cohesion: 0.05
Nodes (10): AuditLog, {closure#2}(), CrewMemberRequest, CrewMember, Vehicle, FleetPolicy, LocationPolicy, User (+2 more)

### Community 63 - "TestCase"
Cohesion: 0.09
Nodes (6): DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest, RevokeAllTokensTest, TestCase

### Community 64 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "FieldUpload"
Cohesion: 0.10
Nodes (5): FieldUpload, TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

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

### Community 78 - "PlanGherkinGapsTest"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}(), PlanGherkinGapsTest

### Community 79 - "VehicleBlock"
Cohesion: 0.09
Nodes (9): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, VehicleBlock (+1 more)

### Community 80 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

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
Cohesion: 0.10
Nodes (10): {closure#8}(), {closure#9}(), VehicleAvailability, {closure#1}(), ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error (+2 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.09
Nodes (13): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, PlanChangeApplier, PlanChangeKind, Crew (+5 more)

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 95 - "PlanChangeApplier.php"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#4}(), {closure#7}(), {closure#9}(), TripJob

### Community 96 - "LocationController.php"
Cohesion: 0.14
Nodes (6): {closure#4}(), {closure#5}(), LocationController, LocationKey, {closure#1}(), {closure#5}()

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "Trip"
Cohesion: 0.07
Nodes (6): Department, RoleMigrationBatch, Trip, ChecklistItem, RoleMigrationBatchFactory, TripFactory

### Community 102 - "ErrorCatalogueTest.php"
Cohesion: 0.09
Nodes (3): ViolationCode, GET /api/v1/_c/rules(), POST /api/v1/_c/validate()

### Community 103 - "PlanChangeRequest"
Cohesion: 0.13
Nodes (5): PlanChangeController, PlanChangeResource, PlanChangeService, PlanChangeRequest, PlanChangeRequestPolicy

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "RetentionPathPgTest"
Cohesion: 0.16
Nodes (4): AppendOnlyTriggerTest, RetentionPathPgTest, ErpFixtures, ReadinessFixtures

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.25
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.12
Nodes (11): {closure#1}(), Migration015Rollback, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.07
Nodes (6): Shift, VehicleAttachment, DataMigrationLog, DataMigrationLogFactory, ShiftFactory, VehicleAttachmentFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "RequestProblem"
Cohesion: 0.13
Nodes (5): RequestProblem, AttachmentService, {closure#1}(), {closure#3}(), UrgentReason

### Community 114 - "LocationService"
Cohesion: 0.14
Nodes (8): LocationSource, Master, Migration, RequestForm, LocationProblem, RequestLocationController, LocationService, GET /api/v1/_t/loc/{case}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.08
Nodes (3): OperatorIdentity, {closure#5}(), {closure#6}()

### Community 123 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.07
Nodes (6): DistributionRequestController, {closure#1}(), {closure#2}(), IntakeService, RequestService, RequestWarnings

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
Nodes (10): Permission, RetiredRoles, Role, {closure#1}(), {closure#2}(), {closure#3}(), UserFactory, DatabaseSeeder (+2 more)

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (18): StopRole, Delivery, Depot, Pickup, Return, ServicePoint, {closure#1}(), {closure#2}() (+10 more)

### Community 135 - "Illuminate\Routing\Controller"
Cohesion: 0.08
Nodes (11): AuditLogger, {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, LocationMigrationController, LocationMigrationTool, CargoCompatibilityRuleController (+3 more)

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "PlanLifecycle.php"
Cohesion: 0.09
Nodes (19): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), ConstraintRefusal, PlanChangeStatus, Approved (+11 more)

### Community 141 - "TripStatus"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), {closure#7}(), PlanStatus, Active, Cancelled, Draft, PendingApproval (+1 more)

### Community 142 - "PlanConstraintChecker.php"
Cohesion: 0.15
Nodes (12): {closure#10}(), TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit (+4 more)

### Community 145 - "VehicleController.php"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 146 - "DistributionPlan"
Cohesion: 0.08
Nodes (6): DistributionPlan, DistributionPlanPolicy, {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 147 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (14): RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem (+6 more)

### Community 149 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 157 - "Shipment"
Cohesion: 0.09
Nodes (9): {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), Shipment, {closure#13}(), {closure#19}() (+1 more)

### Community 158 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - "LocationFormRequest"
Cohesion: 0.14
Nodes (4): LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest

### Community 165 - "ErpSchemaTest"
Cohesion: 0.12
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 167 - "ApiProblem"
Cohesion: 0.26
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "LocationApiTest.php"
Cohesion: 0.24
Nodes (5): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}(), {closure#3}(), {closure#7}()

### Community 169 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (10): ReadinessResourceType, Crew, Vehicle, AppSetting, TripReadinessWarning, AppSettingFactory, DistributionPlanFactory, DistributionRequestFactory (+2 more)

### Community 170 - "PlanResource.php"
Cohesion: 0.09
Nodes (10): {closure#8}(), {closure#7}(), {closure#10}(), {closure#5}(), {closure#7}(), {closure#8}(), TripCrew, {closure#1}() (+2 more)

### Community 171 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 177 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 180 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 184 - "Location"
Cohesion: 0.15
Nodes (5): LocationResource, Location, {closure#1}(), {closure#2}(), {closure#6}()

### Community 188 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **124 isolated node(s):** `Master`, `Migration`, `RequestForm`, `Delivery`, `Depot` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1334 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **81 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `App\Models\User`, `RoleChangeRequest`, `PlanLifecycle.php`, `.userWithRole`, `TripStatus`, `RequestListQuery.php`, `FieldEventDiscard`, `DistributionPlan`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `TripAssignmentHistory`, `FieldEventReview`, `RequestIntakePgTest.php`, `RequestQueueQaTest`, `Illuminate\Http\Request`, `LocationApiTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `ConstraintEngineTest.php`, `PlanResource.php`, `Illuminate\Support\Facades\DB`, `CrewLeave`, `FleetApiTest`, `PlanChangeTest`, `FieldAssistSession`, `Location`, `TestCase`, `FieldUpload`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `RequestIntakeSchemaTest.php`, `Trip`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `LocationService`, `ErrorFormatTest.php`, `FieldDevice`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.105) - this node is a cross-community bridge._
- **What connects `Master`, `Migration`, `RequestForm` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `PgHarnessTest.php`, `VehicleBlockMigrationTest`, `RequestQueueQaTest`, `DowntimePermissionTest`, `LocationApiTest.php`, `ConstraintEngineTest.php`, `Illuminate\Support\Facades\DB`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `PlanChangeTest`, `LocationApiTest`, `User`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.047) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07692307692307693 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `Illuminate\Foundation\Http\FormRequest`, `App\Models\User`, `RequestStatus`, `PlanLifecycle.php`, `RequestListQuery.php`, `VehicleController.php`, `DistributionPlan`, `Illuminate\Database\Eloquent\Model`, `Tests\TestCase`, `Shipment`, `RequestIntakePgTest.php`, `RequestQueueQaTest`, `LocationApiTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `ConstraintEngineTest.php`, `Illuminate\Support\Facades\DB`, `CargoCompatibilityRule`, `ConstraintEngineTest`, `PlanChangeTest`, `LocationApiTest`, `Location`, `User`, `TestCase`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RequestProblem`, `LocationService`, `MassAssignmentRequestTest`, `App\Domain\Requests\Models\DistributionRequest`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._