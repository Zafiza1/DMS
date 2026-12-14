# Graph Report - dms-t046  (2026-12-14)

## Corpus Check
- 349 files · ~352,066 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3855 nodes · 9045 edges · 185 communities (101 shown, 84 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 121 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `5fb7a303`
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
- ErrorRenderer.php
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
- Illuminate\Http\Resources\Json\JsonResource
- DistributionValidationTest
- PlanDetail.jsx
- with
- LocationFactory.php
- CrewMemberRequest.php
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- 2026_12_05_220000_022_encrypt_crew_pii.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- PlanController
- RbacCatalogueTest.php
- ErrorCodeScanner
- RequestIntakePgTest
- Illuminate\Foundation\Testing\RefreshDatabase
- Illuminate\Support\Str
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
- FieldEvent
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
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
- 2026_12_05_150000_015_request_data_migration.php
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- 0001_01_01_000002_create_jobs_table.php
- FieldDevice
- ErpSchemaPgTest.php
- .assertTriggerRefuses
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- Queue.jsx
- Illuminate\Database\Eloquent\Builder
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- Role
- PlanRequest.php
- Illuminate\Support\Facades\Schema
- bootstrap/app.php
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- CrewPiiPgTest
- .rcr
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- FieldEventFactory
- Illuminate\Support\Facades\DB
- DistributionPlan
- Shift
- FieldTablesPgTest
- VehicleFactory
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- User
- RequestIntakePgTest.php
- TokenMigrationGuardPgTest
- scripts
- .rawVehicle
- LocationMigrationTool.php
- DowntimePermissionTest
- ErpSchemaTest
- VehicleBlockOrigin
- ApiProblem
- CrewMemberRequest
- TripReadinessWarning
- Shipment
- PlanChangeSource
- Tests\TestCase
- .role
- scripts
- VehicleBlockType
- ErrorFormatTest
- ErrorCatalogueTest
- 2026_12_05_120000_012_crew_role_report.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- env
- RbacLists.php

## God Nodes (most connected - your core abstractions)
1. `User` - 194 edges
2. `DistributionPlan` - 101 edges
3. `DistributionRequest` - 98 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `Vehicle` - 54 edges
7. `CrewMember` - 53 edges
8. `Icon()` - 51 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `Location` - 42 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#32}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#33}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#34}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#35}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php

## Import Cycles
- None detected.

## Communities (185 total, 84 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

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
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (23): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+15 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.13
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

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
Cohesion: 0.15
Nodes (5): TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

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
Cohesion: 0.03
Nodes (23): RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem (+15 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.08
Nodes (5): CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.24
Nodes (4): {closure#1}(), {closure#2}(), CorrelationId, RejectMalformedJson

### Community 44 - "DistributionRequest"
Cohesion: 0.04
Nodes (14): FieldAssistSession, Department, RoleMigrationBatch, {closure#4}(), {closure#10}(), {closure#11}(), {closure#7}(), {closure#2}() (+6 more)

### Community 45 - "ConstraintEngineTest"
Cohesion: 0.14
Nodes (4): {closure#2}(), ConstraintEngineTest, {closure#1}(), RequestQueueQaTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 52 - "AppServiceProvider.php"
Cohesion: 0.15
Nodes (3): TokenValidity, AppServiceProvider, TokenLifetimePgTest

### Community 53 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.17
Nodes (8): OperatorIdentity, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 59 - "PlanController"
Cohesion: 0.24
Nodes (3): {closure#2}(), PlanController, PlanResource

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.03
Nodes (23): AuditLog, CrewMember, Vehicle, {closure#1}(), ViolationCode, CargoCompatibilityRule, {closure#1}(), CargoClass (+15 more)

### Community 64 - "Illuminate\Support\Str"
Cohesion: 0.11
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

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
Cohesion: 0.19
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
Cohesion: 0.11
Nodes (9): {closure#8}(), {closure#9}(), VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning (+1 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.12
Nodes (9): StorePlanChangeRequest, PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split (+1 more)

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 96 - "FieldEvent"
Cohesion: 0.12
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 103 - "PlanChangeRequest"
Cohesion: 0.09
Nodes (13): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, {closure#3}(), {closure#4}(), PlanChangeService, PlanChangeStatus (+5 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.14
Nodes (5): TokenIssuer, {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.10
Nodes (12): {closure#1}(), Migration015Rollback, RevokeAllTokens, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (19): FieldEventDiscard, FieldEventReview, AppSetting, CrewLeave, VehicleAttachment, RoleChangeRequest, DataMigrationLog, AppSettingFactory (+11 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 113 - "ProtectedRows"
Cohesion: 0.13
Nodes (4): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ErpFixtures, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.06
Nodes (17): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#1}(), LocationFormRequest, StoreLocationRequest (+9 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.11
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.07
Nodes (3): ChangeNotApplicable, {closure#5}(), {closure#6}()

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#15}(), RequestListQuery

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 131 - "Role"
Cohesion: 0.07
Nodes (10): Permission, RetiredRoles, Role, {closure#1}(), {closure#2}(), {closure#3}(), UserFactory, DatabaseSeeder (+2 more)

### Community 132 - "PlanRequest.php"
Cohesion: 0.08
Nodes (13): CrewRole, Crew, Driver, Helper, VehicleOwnership, Own, Rental, Vendor (+5 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "bootstrap/app.php"
Cohesion: 0.24
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.08
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 145 - "Illuminate\Support\Facades\DB"
Cohesion: 0.05
Nodes (26): AuditLogger, VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}() (+18 more)

### Community 146 - "DistributionPlan"
Cohesion: 0.07
Nodes (20): {closure#3}(), {closure#1}(), {closure#2}(), {closure#5}(), {closure#1}(), ConstraintRefusal, DistributionPlan, {closure#1}() (+12 more)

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

### Community 158 - "User"
Cohesion: 0.08
Nodes (7): FleetPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 163 - "LocationMigrationTool.php"
Cohesion: 0.24
Nodes (3): LocationKey, {closure#1}(), LocationMigrationTool

### Community 166 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 167 - "ApiProblem"
Cohesion: 0.19
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (26): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#2}(), {closure#3}() (+18 more)

### Community 171 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "VehicleBlockType"
Cohesion: 0.50
Nodes (3): VehicleBlockType, Downtime, Maintenance

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

## Knowledge Gaps
- **123 isolated node(s):** `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `PG_OWNER_USERNAME`, `PG_OWNER_PASSWORD` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1285 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **84 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `RequestStatus`, `.userWithRole`, `RequestListQuery.php`, `Illuminate\Support\Facades\DB`, `DistributionPlan`, `VehicleFactory`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `LocationsSchemaPgTest`, `MultiRoleSodTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `DistributionValidationTest`, `CrewMemberRequest.php`, `Shipment`, `DistributionRequest`, `ConstraintEngineTest`, `FleetApiTest`, `PlanChangeTest`, `AppServiceProvider.php`, `LocationApiTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Illuminate\Support\Str`, `FieldUpload`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `RequestIntakeSchemaTest.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `ErrorFormatTest.php`, `FieldDevice`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.114) - this node is a cross-community bridge._
- **What connects `DB_HOST`, `DB_PORT`, `DB_DATABASE` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `PlanRequest.php`, `RequestStatus`, `RequestListQuery.php`, `Illuminate\Support\Facades\DB`, `DistributionPlan`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `LocationsSchemaPgTest`, `User`, `RequestIntakePgTest.php`, `DistributionValidationTest`, `Shipment`, `ConstraintEngineTest`, `PlanChangeTest`, `LocationApiTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Illuminate\Support\Str`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.036) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `PgHarnessTest.php`, `CrewRoleReportTest.php`, `MultiRoleSodTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `PlanChangeTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `LocationApiTest`, `Illuminate\Support\Str`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `Location`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._