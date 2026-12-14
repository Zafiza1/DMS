# Graph Report - dms-t057  (2026-12-14)

## Corpus Check
- 366 files · ~362,462 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 4081 nodes · 9547 edges · 189 communities (101 shown, 88 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 130 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `325691d9`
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
- FieldEvent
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
- ErpSyncRun
- RoleTablesSchemaTest.php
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
- DistributionPlan
- RequestService
- ErrorCodeScanner
- CrewMember
- TestCase
- DistributionRequestController.php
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
- PlanChangeKind
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- PlanRequest.php
- api.php
- RoleTablesPgTest.php
- Queue.jsx
- Illuminate\Database\Eloquent\Relations\HasMany
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RetentionPathPgTest
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- VehicleAttachment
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
- User
- Illuminate\Foundation\Http\FormRequest
- FleetMasterDataTest
- Illuminate\Http\JsonResponse
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeRequest
- PlanLifecycle.php
- ReadinessSchemaPgTest
- PlanStatus
- PlanConstraintChecker.php
- RequestValidationSodTest
- FieldEventDiscard
- VehicleController.php
- PlanBuilder.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- FieldTablesPgTest
- RequestFilterTest
- VehicleBlockMigrationTest
- VehicleAttachmentKind
- LocationsSchemaPgTest
- Tests\TestCase
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- RbacSeeder.php
- PlanChangeApplier
- RequestIntakePgTest.php
- TokenMigrationGuardPgTest
- scripts
- LocationController.php
- RequestQueueQaTest
- DowntimePermissionTest
- ErpSchemaTest
- ErrorFormatTest
- ApiProblem
- PlanChangeController
- Illuminate\Database\Eloquent\Factories\Factory
- Trip
- VehicleFactory
- Illuminate\Support\Facades\DB
- CargoCompatibilityRule
- MultiRoleSodTest
- scripts
- 2026_12_04_000000_add_distribution_validation_fields.php
- DistributionPlan.php
- ErrorCatalogueTest
- DistributionRequestFactory.php
- ApprovalAction
- .migration
- env
- RbacLists.php
- PermissionCatalogue
- VehicleBlockOrigin
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- .warning

## God Nodes (most connected - your core abstractions)
1. `User` - 171 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 82 edges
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
- `{closure#1}()` --references--> `PlanStatus`  [EXTRACTED]
  backend/app/Domain/Fleet/Services/VehicleAvailability.php → backend/app/Domain/Planning/Enums/PlanStatus.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php
- `{closure#13}()` --references--> `Shipment`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Planning/Models/Shipment.php
- `{closure#5}()` --references--> `Shipment`  [EXTRACTED]
  backend/tests/Feature/PlanGherkinGapsTest.php → backend/app/Domain/Planning/Models/Shipment.php

## Import Cycles
- None detected.

## Communities (189 total, 88 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.09
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), report(), up()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "App\Models\User"
Cohesion: 0.13
Nodes (18): DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.13
Nodes (12): RequestStatus, Cancelled, Closed, Draft, InProgress, InReview, Planned, Reconciliation (+4 more)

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
Cohesion: 0.09
Nodes (7): TokenIssuer, TokenRevoker, TokenValidity, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.14
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (6): {closure#17}(), {closure#18}(), {closure#19}(), {closure#20}(), {closure#37}(), {closure#38}()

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

### Community 22 - "FieldEvent"
Cohesion: 0.09
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (9): CargoCompatibilityRuleResource, ManualIntakeControlQuery, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource, CorrelationId (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ErpSyncRun"
Cohesion: 0.07
Nodes (6): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+20 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "Migration013Rollback.php"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 54 - "LocationApiTest"
Cohesion: 0.13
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

### Community 60 - "RequestService"
Cohesion: 0.11
Nodes (5): {closure#8}(), {closure#11}(), {closure#1}(), {closure#3}(), RequestService

### Community 62 - "CrewMember"
Cohesion: 0.09
Nodes (8): {closure#4}(), CrewMemberController, {closure#1}(), {closure#2}(), CrewMemberRequest, CrewMemberResource, CrewMember, CrewMemberFactory

### Community 63 - "TestCase"
Cohesion: 0.07
Nodes (6): DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest, RevokeAllTokensTest, TestCase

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
Cohesion: 0.12
Nodes (5): VehicleBlockType, Downtime, Maintenance, VehicleBlock, VehicleBlockFactory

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
Cohesion: 0.13
Nodes (9): {closure#1}(), ConstraintRefusal, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning, GET /api/v1/_c/rules() (+1 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeKind"
Cohesion: 0.13
Nodes (8): StorePlanChangeRequest, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 95 - "PlanRequest.php"
Cohesion: 0.11
Nodes (13): CrewRole, Crew, Driver, Helper, StopRole, Delivery, Depot, Pickup (+5 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.08
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 103 - "PlanChangeRequest"
Cohesion: 0.07
Nodes (20): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+12 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.25
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (18): {closure#1}(), Migration015Rollback, applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up() (+10 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "RequestProblem"
Cohesion: 0.14
Nodes (5): RequestProblem, AttachmentService, {closure#3}(), {closure#2}(), UrgentReason

### Community 113 - "ProtectedRows"
Cohesion: 0.15
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "LocationService"
Cohesion: 0.10
Nodes (15): AuditLogger, {closure#3}(), LocationSource, Master, Migration, RequestForm, LocationProblem, Location (+7 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.11
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.08
Nodes (4): ChangeNotApplicable, OperatorIdentity, {closure#5}(), {closure#6}()

### Community 123 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.16
Nodes (6): {closure#1}(), {closure#1}(), {closure#2}(), IntakeService, RequestWarnings, {closure#4}()

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#16}(), {closure#26}(), {closure#27}(), RequestListQuery

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 131 - "User"
Cohesion: 0.05
Nodes (17): Role, LocationPolicy, {closure#1}(), CargoCompatibilityRule, {closure#1}(), CargoCompatibilityRulePolicy, CargoClass, Fragile (+9 more)

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (9): {closure#1}(), CancelDistributionRequest, IndonesianMessages, {closure#1}(), IntakeRules, StoreDistributionRequest, UpdateDistributionRequest, UploadRequestAttachment (+1 more)

### Community 135 - "Illuminate\Http\JsonResponse"
Cohesion: 0.15
Nodes (6): AuthController, LocationMigrationController, RequestLocationController, LocationMigrationTool, CargoCompatibilityRuleController, {closure#1}()

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "PlanLifecycle.php"
Cohesion: 0.11
Nodes (11): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+3 more)

### Community 141 - "PlanStatus"
Cohesion: 0.14
Nodes (7): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, DistributionPlanPolicy

### Community 142 - "PlanConstraintChecker.php"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), TripStatus, Assigned, Cancelled, Closed (+7 more)

### Community 145 - "VehicleController.php"
Cohesion: 0.06
Nodes (21): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+13 more)

### Community 146 - "PlanBuilder.php"
Cohesion: 0.11
Nodes (6): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence, {closure#1}(), {closure#2}()

### Community 147 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (20): AuditLog, Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, PlanVersion, ChecklistItem (+12 more)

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

### Community 157 - "RbacSeeder.php"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - "LocationController.php"
Cohesion: 0.05
Nodes (18): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#4}() (+10 more)

### Community 167 - "ApiProblem"
Cohesion: 0.19
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (19): FieldEventReview, ReadinessResourceType, Crew, Vehicle, AppSetting, CrewLeave, Shift, TripReadinessWarning (+11 more)

### Community 170 - "Trip"
Cohesion: 0.04
Nodes (22): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#2}(), {closure#3}() (+14 more)

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 180 - "ApprovalAction"
Cohesion: 0.29
Nodes (6): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 185 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

## Knowledge Gaps
- **124 isolated node(s):** `Master`, `Migration`, `RequestForm`, `Delivery`, `Depot` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1354 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **88 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `App\Models\User`, `Illuminate\Http\JsonResponse`, `RoleChangeRequest`, `PlanLifecycle.php`, `.userWithRole`, `PlanStatus`, `FieldEventDiscard`, `PlanBuilder.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `FieldEvent`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `ErpSyncRun`, `Trip`, `Illuminate\Support\Facades\DB`, `CargoCompatibilityRule`, `FleetApiTest`, `DistributionPlan.php`, `PlanChangeTest`, `DistributionRequestFactory.php`, `CrewMember`, `TestCase`, `FieldUpload`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `PlanChangeKind`, `RequestIntakeSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `PlanStateTransitionMatrixTest`, `VehicleAttachment`, `LocationService`, `ErrorFormatTest.php`, `FieldDevice`?**
  _High betweenness centrality (0.086) - this node is a cross-community bridge._
- **What connects `Master`, `Migration`, `RequestForm` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `PlanBuilder.php`, `VehicleBlockMigrationTest`, `RequestQueueQaTest`, `DowntimePermissionTest`, `ErrorFormatTest`, `Trip`, `Illuminate\Support\Facades\DB`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `PlanChangeTest`, `LocationApiTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `User`, `Illuminate\Http\JsonResponse`, `PlanLifecycle.php`, `PlanBuilder.php`, `Tests\TestCase`, `RequestIntakePgTest.php`, `RequestQueueQaTest`, `Illuminate\Http\Request`, `Illuminate\Database\Eloquent\Factories\Factory`, `Trip`, `RequestWarnings.php`, `ConstraintEngineTest`, `CargoCompatibilityRule`, `Illuminate\Support\Facades\DB`, `DistributionRequestFactory.php`, `LocationApiTest`, `RequestService`, `TestCase`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `PlanRequest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanChangeRequest`, `RequestDataMigrationTest`, `LocationService`, `MassAssignmentRequestTest`, `App\Domain\Requests\Models\DistributionRequest`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._