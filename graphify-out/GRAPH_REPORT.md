# Graph Report - dms-t048  (2026-12-14)

## Corpus Check
- 357 files · ~357,982 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3940 nodes · 9245 edges · 184 communities (103 shown, 81 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 123 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `765cfe01`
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
- Illuminate\Foundation\Http\FormRequest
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
- RoleTablesSchemaTest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- Illuminate\Database\Eloquent\Model
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- DistributionPlan
- RbacCatalogueTest.php
- ErrorCatalogueTest
- .rotateKeys
- Illuminate\Foundation\Testing\RefreshDatabase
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
- PlanLifecycle.php
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- ConstraintEngineTest.php
- FieldEvent
- RoleTablesPgTest.php
- Queue.jsx
- ReencryptPgTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanLifecycle.php
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RetentionPathPgTest
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- RuntimeException
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- RoleChangeRequest
- ReencryptCoverageTest.php
- PlanChangeApplier
- .assertTriggerRefuses
- CrewPiiMigrationTest.php
- TripAssignmentHistory
- VehicleBlockMigrationTest.php
- Queue.jsx
- ReencryptCoverageTest
- 2026_12_05_190000_019_create_role_tables.php
- CrewRole
- CrewRoleReportTest
- Role
- PlanRequest.php
- PlanChangeController
- Illuminate\Support\Facades\Schema
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- CrewPiiPgTest
- FieldDevice
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- CrewMemberRequest
- VehicleController.php
- PlanLifecycle
- RequestQueueQaTest
- FieldTablesPgTest
- VehicleFactory
- ReadinessSchemaPgTest.php
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- Trip
- backend/vite.config.js
- Shift
- User
- RequestIntakePgTest.php
- Illuminate\Foundation\Testing\DatabaseTransactions
- scripts
- .rawVehicle
- PlanBuilder.php
- DowntimePermissionTest
- ErpSchemaTest
- TokenIssuer
- RequestQueueTest
- 2026_12_03_050100_create_distribution_requests_tables.php
- TripReadinessWarning
- Shipment
- PlanChangeSource
- Tests\TestCase
- CargoRuleHseGateTest
- 0001_01_01_000000_create_users_table.php
- scripts
- 0001_01_01_000002_create_jobs_table.php
- ErrorFormatTest
- TokenMigrationGuardPgTest
- RevokeAllTokensTest
- .warning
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
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#2}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `{closure#3}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php

## Import Cycles
- None detected.

## Communities (184 total, 81 thin omitted)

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
Cohesion: 0.09
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (19): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+11 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.14
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.07
Nodes (7): RetiredRoles, PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder, RbacCatalogueTest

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
Cohesion: 0.15
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (8): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#20}(), RequestListQuery

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (6): VehicleOwnership, Own, Rental, Vendor, VehicleRequest, StoreDistributionRequest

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
Nodes (10): ErpSyncCursor, ErpSyncFailure, ErpSyncRunItem, ChecklistItemChange, TripCheckIn, TripLoadingCheck, {closure#2}(), DistributionRequest (+2 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.08
Nodes (9): VehicleResource, CargoCompatibilityRuleResource, DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.13
Nodes (8): {closure#1}(), SelectableLocation, CorrelationId, RejectMalformedJson, report(), up(), POST /api/v1/_t/validate(), {closure#2}()

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.06
Nodes (7): FieldAssistSession, RoleMigrationBatch, ChecklistItem, TripChecklist, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.05
Nodes (14): AuditLog, Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, PlanVersion (+6 more)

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
Cohesion: 0.10
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 61 - "ErrorCatalogueTest"
Cohesion: 0.09
Nodes (5): ErrorCatalogue, {closure#13}(), {closure#14}(), ErrorCatalogueTest, ErrorCodeScanner

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.08
Nodes (7): CrewMember, Vehicle, Role, DmsSeeder, ExampleTest, RealLoginTest, TestCase

### Community 64 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "FieldUpload"
Cohesion: 0.10
Nodes (6): FieldUpload, {closure#10}(), TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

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
Cohesion: 0.06
Nodes (12): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, {closure#1}() (+4 more)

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
Cohesion: 0.16
Nodes (5): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 87 - "PlanLifecycle.php"
Cohesion: 0.10
Nodes (12): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning, {closure#10}(), {closure#11}(), {closure#13}() (+4 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.09
Nodes (14): StorePlanChangeRequest, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle (+6 more)

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.08
Nodes (10): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+2 more)

### Community 95 - "ConstraintEngineTest.php"
Cohesion: 0.11
Nodes (8): ViolationCode, CargoCompatibilityRule, CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas

### Community 96 - "FieldEvent"
Cohesion: 0.09
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 103 - "PlanLifecycle.php"
Cohesion: 0.09
Nodes (21): {closure#3}(), PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+13 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "RetentionPathPgTest"
Cohesion: 0.15
Nodes (4): TripChecklistResult, RetentionPathPgTest, ErpFixtures, ReadinessFixtures

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (14): FieldEventReview, AppSetting, CrewLeave, VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewLeaveFactory, DataMigrationLogFactory (+6 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "RuntimeException"
Cohesion: 0.10
Nodes (5): {closure#1}(), {closure#2}(), Reencrypt, ChangeNotApplicable, ReencryptRefused

### Community 114 - "Location"
Cohesion: 0.05
Nodes (21): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+13 more)

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.10
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "CrewRole"
Cohesion: 0.14
Nodes (5): CrewRole, Crew, Driver, Helper, CrewMemberFactory

### Community 131 - "Role"
Cohesion: 0.10
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), UserFactory

### Community 132 - "PlanRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 141 - "TripStatus"
Cohesion: 0.05
Nodes (26): {closure#1}(), {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}() (+18 more)

### Community 144 - "CrewMemberRequest"
Cohesion: 0.19
Nodes (4): {closure#4}(), {closure#2}(), CrewMemberRequest, CrewMemberResource

### Community 145 - "VehicleController.php"
Cohesion: 0.08
Nodes (18): AuditLogger, VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, CrewMemberController (+10 more)

### Community 146 - "PlanLifecycle"
Cohesion: 0.21
Nodes (3): {closure#2}(), PlanLifecycle, PlanSnapshot

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "Trip"
Cohesion: 0.11
Nodes (4): FieldEventDiscard, Trip, FieldEventDiscardFactory, TripFactory

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 158 - "User"
Cohesion: 0.08
Nodes (7): FleetPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 163 - "PlanBuilder.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), LocationMigrationTool, {closure#1}(), PlanBuilder, {closure#1}(), RequestService, CodeSequence

### Community 168 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.05
Nodes (18): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#5}() (+10 more)

### Community 171 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 174 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Master` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1306 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **81 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `CrewRole`, `PlanBuilderApiTest`, `Role`, `RequestStatus`, `FieldDevice`, `TripStatus`, `RequestListQuery.php`, `VehicleController.php`, `PlanLifecycle`, `RequestQueueQaTest`, `VehicleFactory`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `LocationsSchemaPgTest`, `MultiRoleSodTest`, `Trip`, `RequestIntakePgTest.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `PlanBuilder.php`, `Illuminate\Http\Resources\Json\JsonResource`, `DistributionValidationTest`, `TokenIssuer`, `RequestQueueTest`, `CrewMemberRequest.php`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `CargoRuleHseGateTest`, `FleetApiTest`, `PlanChangeTest`, `Illuminate\Database\Eloquent\Model`, `LocationApiTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `FieldUpload`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `PlanLifecycle.php`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `RequestIntakeSchemaTest.php`, `ConstraintEngineTest.php`, `FieldEvent`, `ErrorCatalogueTest.php`, `PlanLifecycle.php`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `RoleChangeRequest`, `TripAssignmentHistory`?**
  _High betweenness centrality (0.116) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `PgHarnessTest.php`, `RequestQueueQaTest`, `MultiRoleSodTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `RequestQueueTest`, `ConstraintEngineTest`, `CargoRuleHseGateTest`, `FleetApiTest`, `PlanningSchemaTest`, `PlanChangeTest`, `ErrorFormatTest`, `RevokeAllTokensTest`, `LocationApiTest`, `ErrorCatalogueTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ConstraintEngineTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `Location`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `PlanRequest.php`, `RequestStatus`, `RequestListQuery.php`, `VehicleController.php`, `RequestQueueQaTest`, `LocationsSchemaPgTest`, `User`, `RequestIntakePgTest.php`, `PlanBuilder.php`, `Illuminate\Http\Resources\Json\JsonResource`, `DistributionValidationTest`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `PlanChangeTest`, `AppServiceProvider.php`, `Illuminate\Database\Eloquent\Model`, `LocationApiTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `PlanLifecycle.php`, `RequestIntakeSchemaTest.php`, `ConstraintEngineTest.php`, `PlanLifecycle.php`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._