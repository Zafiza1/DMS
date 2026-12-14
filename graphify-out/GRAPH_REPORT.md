# Graph Report - dms-t052  (2026-12-14)

## Corpus Check
- 396 files · ~383,500 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 4318 nodes · 10384 edges · 209 communities (115 shown, 94 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 164 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `8542b474`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- User
- RequestStatus
- PgHarnessTest.php
- composer.json
- require-dev
- scripts
- .userWithRole
- bootstrap/app.php
- RequestListQuery.php
- config
- .userWith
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
- DistributionValidationTest
- PlanDetail.jsx
- FleetDetailSchemaTest.php
- with
- LocationFactory.php
- Closure
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- LocationFormRequest
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- FieldEvent
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- PlanBuilder.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ErrorCodeScanner
- .account
- TestCase
- TripStatus
- LocationMigrationTest
- VehicleController.php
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
- PlanLifecycle.php
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- DbGrantsTest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- CloseSetupMode.php
- RoleChangeController
- RoleTablesPgTest.php
- Queue.jsx
- Illuminate\Foundation\Http\FormRequest
- PlanningAuthorizationTest
- ReadinessSchemaTest.php
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- ProtectedRows
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .record
- .erpConnection
- ErpSyncRun
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- DistributionPlan
- App\Domain\Identity\Models\Role
- Illuminate\Http\JsonResponse
- RoleAdminPgTest
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- Trip
- Queue.jsx
- RoleChangeService.php
- 2026_12_05_190000_019_create_role_tables.php
- CrewMemberController.php
- CrewRoleReportTest
- App\Models\User
- LocationType
- RbacCatalogueTest
- Illuminate\Support\Facades\Schema
- RoleChangeService
- Illuminate\Routing\Controller
- 2026_12_05_130000_013_locations_from_request_stops.php
- AdminProblem
- ReadinessSchemaPgTest
- Illuminate\Database\Eloquent\Factories\Factory
- ErpSchemaPgTest
- Shift
- DistributionRequestTest
- ChangePasswordTest
- UserAdminController.php
- .withTwoOfEach
- FieldTablesPgTest
- 2026_12_05_270000_027_protect_role_admin_tables.php
- Illuminate\Support\Str
- VehicleAttachment
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- LocationService
- 2026_12_03_050200_create_audit_outbox_tables.php
- RequestIntakePgTest.php
- 0001_01_01_000001_create_cache_table.php
- scripts
- Illuminate\Testing\TestResponse
- .as
- DowntimePermissionTest
- 2026_12_05_250000_025_users_must_change_password.php
- env
- ApiProblem
- TripReadinessWarning
- Shipment
- RoleChangeRequest
- CargoClass
- RbacLists.php
- Illuminate\Support\Facades\Route
- scripts
- api.php
- LocationController.php
- ErrorCatalogueTest
- Role
- PlanRequest.php
- FieldAssistSession
- AdminChangeNotification
- Location
- FleetMasterDataTest
- ErrorRenderer.php
- AdminTestCase
- Illuminate\Database\Seeder
- ErrorFormatTest
- RequestQueueTest
- 2026_12_04_000000_add_distribution_validation_fields.php
- PlanChangeSource
- 2026_12_04_100000_create_fleet_tables.php
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- .rcr
- DistributionPlan.php
- Illuminate\Console\Command
- {closure#7}
- TokenMigrationGuardPgTest
- TokenLifetimePgTest
- RevokeAllTokensTest
- .role

## God Nodes (most connected - your core abstractions)
1. `User` - 256 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 97 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `Vehicle` - 53 edges
7. `CrewMember` - 52 edges
8. `Icon()` - 51 edges
9. `RoleChangeRequest` - 50 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php
- `{closure#4}()` --references--> `Shipment`  [EXTRACTED]
  backend/app/Domain/Planning/Constraints/PlanConstraintChecker.php → backend/app/Domain/Planning/Models/Shipment.php

## Import Cycles
- None detected.

## Communities (209 total, 94 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), report(), up()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.10
Nodes (6): UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

### Community 6 - "RequestStatus"
Cohesion: 0.08
Nodes (20): AuditLogger, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+12 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.08
Nodes (5): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, PgRequirement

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
Cohesion: 0.18
Nodes (4): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (8): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#20}(), RequestListQuery

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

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
Nodes (5): FieldUpload, TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (9): CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "Closure"
Cohesion: 0.10
Nodes (8): EnforcePasswordChange, PasswordNotContainingEmail, PasswordNotDenylisted, RequireTokenAbility, SelectableLocation, CorrelationId, RejectMalformedJson, {closure#2}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.06
Nodes (7): Department, RoleMigrationBatch, ChecklistItem, {closure#2}(), {closure#4}(), DistributionRequestFactory, RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+20 more)

### Community 48 - "LocationFormRequest"
Cohesion: 0.09
Nodes (6): LocationController, LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, LocationResource

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "PlanBuilder.php"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 60 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (18): AuditLog, PendingCredential, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#1}(), PlanVersion, ChecklistItemChange (+10 more)

### Community 62 - ".account"
Cohesion: 0.10
Nodes (6): CountingHasher, LockoutDoesNotBlockIssuedTokenTest, LoginAuditTest, LoginHardeningTest, LoginTestCase, PasswordPolicyTest

### Community 63 - "TestCase"
Cohesion: 0.06
Nodes (8): CrewMember, Vehicle, FleetPolicy, DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest, TestCase

### Community 64 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 66 - "VehicleController.php"
Cohesion: 0.09
Nodes (13): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+5 more)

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

### Community 80 - "PlanLifecycle.php"
Cohesion: 0.13
Nodes (10): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}() (+2 more)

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
Cohesion: 0.13
Nodes (7): VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning, GET /api/v1/_t/rules()

### Community 87 - "DbGrantsTest"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (7): StorePlanChangeRequest, StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 103 - "PlanChangeRequest"
Cohesion: 0.06
Nodes (22): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+14 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "ProtectedRows"
Cohesion: 0.06
Nodes (9): AppendOnlyTriggerTest, AttributionFkTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, RetentionPathPgTest, ProtectedRows (+1 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.23
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (18): {closure#1}(), Migration015Rollback, applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up() (+10 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (8): FieldDevice, AppSetting, CrewLeave, DataMigrationLog, AppSettingFactory, CrewLeaveFactory, DataMigrationLogFactory, FieldDeviceFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - ".record"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#6}()

### Community 113 - ".erpConnection"
Cohesion: 0.12
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 114 - "ErpSyncRun"
Cohesion: 0.07
Nodes (6): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 118 - "DistributionPlan"
Cohesion: 0.10
Nodes (5): {closure#2}(), PlanController, PlanResource, DistributionPlan, DistributionPlanPolicy

### Community 119 - "App\Domain\Identity\Models\Role"
Cohesion: 0.07
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), LegacyGrants

### Community 120 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (3): DummyPasswordHash, LoginThrottle, AuthController

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.07
Nodes (4): ChangeNotApplicable, OperatorIdentity, {closure#5}(), {closure#6}()

### Community 124 - "Trip"
Cohesion: 0.10
Nodes (8): {closure#8}(), {closure#9}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), Trip, TripFactory

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "RoleChangeService.php"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#5}(), {closure#1}(), {closure#3}(), {closure#4}()

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "CrewMemberController.php"
Cohesion: 0.11
Nodes (11): CrewRole, Crew, Driver, Helper, {closure#3}(), {closure#4}(), CrewMemberController, {closure#1}() (+3 more)

### Community 131 - "App\Models\User"
Cohesion: 0.08
Nodes (18): {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 132 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 133 - "RbacCatalogueTest"
Cohesion: 0.11
Nodes (3): PermissionCatalogue, {closure#1}(), RbacCatalogueTest

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleChangeService"
Cohesion: 0.24
Nodes (4): RoleAdminController, AdminNotifier, RoleChangeService, UserAdminService

### Community 136 - "Illuminate\Routing\Controller"
Cohesion: 0.14
Nodes (7): LocationMigrationController, RequestLocationController, LocationMigrationTool, {closure#1}(), CargoCompatibilityRuleController, {closure#1}(), CargoCompatibilityRule

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 141 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (11): FieldEventDiscard, FieldEventReview, CrewMemberFactory, FieldEventDiscardFactory, FieldEventReviewFactory, RoleChangeRequestFactory, ShipmentFactory, UserFactory (+3 more)

### Community 146 - "UserAdminController.php"
Cohesion: 0.13
Nodes (4): {closure#1}(), UserAdminController, UserAdminResource, PasswordPolicy

### Community 149 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 151 - "VehicleAttachment"
Cohesion: 0.13
Nodes (9): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk, VehicleAttachment (+1 more)

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 157 - "LocationService"
Cohesion: 0.21
Nodes (7): LocationSource, Master, Migration, RequestForm, LocationProblem, LocationService, GET /api/v1/_t/loc/{case}()

### Community 158 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 166 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 167 - "ApiProblem"
Cohesion: 0.29
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (20): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#10}() (+12 more)

### Community 172 - "CargoClass"
Cohesion: 0.10
Nodes (11): VehicleOwnership, Own, Rental, Vendor, CargoClass, Fragile, General, Hazardous (+3 more)

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 177 - "LocationController.php"
Cohesion: 0.16
Nodes (5): {closure#4}(), {closure#5}(), LocationKey, {closure#1}(), {closure#5}()

### Community 179 - "Role"
Cohesion: 0.11
Nodes (4): Permission, RetiredRoles, Role, RequestType

### Community 180 - "PlanRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 182 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 184 - "Location"
Cohesion: 0.21
Nodes (4): Location, {closure#1}(), {closure#2}(), {closure#6}()

### Community 189 - "Illuminate\Database\Seeder"
Cohesion: 0.28
Nodes (3): DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 192 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 193 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 197 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "Illuminate\Console\Command"
Cohesion: 0.33
Nodes (3): RevokeAllTokens, {closure#1}(), ExpireRoleChanges

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Customer` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1367 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **94 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `CrewMemberController.php`, `PlanBuilderApiTest`, `App\Models\User`, `RequestStatus`, `RoleChangeService`, `PgHarnessTest.php`, `AdminProblem`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestListQuery.php`, `.userWith`, `ChangePasswordTest`, `UserAdminController.php`, `DistributionRequestTest`, `FieldUpload`, `VehicleAttachment`, `Illuminate\Support\Str`, `MultiRoleSodTest`, `TripAssignmentHistory`, `LocationService`, `RequestIntakePgTest.php`, `Illuminate\Testing\TestResponse`, `.as`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `RoleChangeRequest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Support\Facades\Route`, `FleetApiTest`, `PlanChangeTest`, `Role`, `AppServiceProvider.php`, `FieldEvent`, `FieldAssistSession`, `AdminChangeNotification`, `Location`, `RequestQueueQaTest`, `PlanBuilder.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `TestCase`, `TripStatus`, `RequestQueueTest`, `PlanLifecycleTest`, `DistributionPlan.php`, `PlanChangeQaTest`, `{closure#7}`, `PlanGherkinGapsTest`, `VehicleBlock`, `PlanLifecycle.php`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `CloseSetupMode.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.record`, `ErpSyncRun`, `ErrorFormatTest.php`, `DistributionPlan`, `App\Domain\Identity\Models\Role`, `RoleChangeService.php`?**
  _High betweenness centrality (0.168) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `User`, `RequestStatus`, `PgHarnessTest.php`, `Illuminate\Routing\Controller`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestListQuery.php`, `DistributionRequestTest`, `Illuminate\Support\Str`, `LocationService`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `LocationFormRequest`, `Role`, `PlanRequest.php`, `LocationApiTest`, `Location`, `RequestQueueQaTest`, `PlanBuilder.php`, `TestCase`, `RequestQueueTest`, `VehicleController.php`, `PlanGherkinGapsTest`, `PlanLifecycle.php`, `RequestIntakeSchemaTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.046) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.09523809523809523 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `DistributionRequestTest`, `Illuminate\Support\Str`, `MultiRoleSodTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `Shipment`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `Role`, `PlanChangeTest`, `LocationApiTest`, `RequestQueueQaTest`, `ErrorFormatTest`, `RequestQueueTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RevokeAllTokensTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.040) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._