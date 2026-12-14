# Graph Report - dms-t058  (2026-12-14)

## Corpus Check
- 337 files · ~332,638 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3613 nodes · 8685 edges · 183 communities (101 shown, 82 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 105 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `bfb8e6fa`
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
- DistributionValidationTest
- PlanDetail.jsx
- with
- LocationFactory.php
- CrewMemberRequest.php
- Illuminate\Database\Eloquent\Factories\HasFactory
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- LocationController.php
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- 2026_12_05_220000_022_encrypt_crew_pii.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- DistributionPlan
- Illuminate\Database\Eloquent\Model
- ErrorCodeScanner
- RoleChangeRequest
- TestCase
- Trip
- LocationMigrationTest
- VehicleAvailability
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
- PlanRequest.php
- RoleTablesPgTest.php
- Queue.jsx
- PlanBuilder.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- .assertRejected
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- 2026_12_05_150000_015_request_data_migration.php
- .erpConnection
- Location
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- 0001_01_01_000002_create_jobs_table.php
- FieldDevice
- CrewLeave
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- Vehicle
- Queue.jsx
- Illuminate\Database\Eloquent\Builder
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- Role
- Illuminate\Validation\Rule
- Illuminate\Support\Facades\Schema
- DistributionRequest
- FieldEventDiscard
- 2026_12_05_130000_013_locations_from_request_stops.php
- CrewPiiPgTest
- .rcr
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- ConstraintEngineTest.php
- LocationPolicy
- Illuminate\Http\JsonResponse
- PlanLifecycle.php
- Shift
- FieldTablesPgTest
- VehicleFactory
- Illuminate\Support\Str
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- CargoRuleHseGateTest
- .hasPermission
- RequestIntakePgTest.php
- TokenMigrationGuardPgTest
- scripts
- .rawVehicle
- CodeSequence
- DowntimePermissionTest
- ErpSchemaTest
- TokenLifetimePgTest
- ApiProblem
- ReadinessResourceType
- TripReadinessWarning
- Shipment
- FieldEventReview
- Illuminate\Database\QueryException
- PlanChangeController
- scripts
- .liveShipments
- ErrorFormatTest
- ErrorCatalogueTest
- PlanChangeTest.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- RevokeAllTokensTest

## God Nodes (most connected - your core abstractions)
1. `User` - 232 edges
2. `DistributionPlan` - 105 edges
3. `DistributionRequest` - 103 edges
4. `TestCase` - 86 edges
5. `Trip` - 72 edges
6. `Vehicle` - 61 edges
7. `CrewMember` - 59 edges
8. `Icon()` - 51 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `Location` - 43 edges

## Surprising Connections (you probably didn't know these)
- `{closure#37}()` --calls--> `FieldUpload`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldUpload.php
- `{closure#38}()` --calls--> `FieldUpload`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldUpload.php
- `{closure#7}()` --references--> `Trip`  [EXTRACTED]
  backend/app/Domain/Fleet/Services/VehicleAvailability.php → backend/app/Domain/Planning/Models/Trip.php
- `{closure#2}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `{closure#3}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php

## Import Cycles
- None detected.

## Communities (183 total, 82 thin omitted)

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

### Community 5 - "User"
Cohesion: 0.09
Nodes (21): {closure#2}(), {closure#3}(), User, UserFactory, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}() (+13 more)

### Community 6 - "RequestStatus"
Cohesion: 0.13
Nodes (12): RequestStatus, Cancelled, Closed, InProgress, InReview, Planned, Reconciliation, Rejected (+4 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.14
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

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
Nodes (6): TokenIssuer, TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.15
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
Cohesion: 0.04
Nodes (11): FieldUpload, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, TripStop, ChecklistItemChange, TripCheckIn (+3 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (10): CargoCompatibilityRuleResource, {closure#1}(), {closure#2}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+2 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.14
Nodes (7): {closure#1}(), {closure#2}(), CrewMemberRequest, CorrelationId, RejectMalformedJson, report(), up()

### Community 44 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.08
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 48 - "LocationController.php"
Cohesion: 0.07
Nodes (10): {closure#4}(), {closure#5}(), LocationController, LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, LocationResource (+2 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.17
Nodes (8): OperatorIdentity, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.13
Nodes (23): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+15 more)

### Community 57 - "FieldTablesSchemaTest.php"
Cohesion: 0.03
Nodes (9): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}(), {closure#37}() (+1 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.08
Nodes (6): PlanController, PlanResource, DistributionPlan, DistributionPlanPolicy, {closure#2}(), PlanBuilder

### Community 60 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.05
Nodes (13): Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, {closure#1}(), ChecklistItem, TripChecklistResult (+5 more)

### Community 63 - "TestCase"
Cohesion: 0.10
Nodes (7): AuditLog, Department, RequestType, DmsSeeder, ExampleTest, RealLoginTest, TestCase

### Community 64 - "Trip"
Cohesion: 0.17
Nodes (4): {closure#8}(), {closure#9}(), Trip, TripFactory

### Community 66 - "VehicleAvailability"
Cohesion: 0.11
Nodes (12): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+4 more)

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
Cohesion: 0.20
Nodes (11): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, GITHUB_TOKEN (+3 more)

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
Cohesion: 0.13
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.13
Nodes (7): VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning, GET /api/v1/_t/rules()

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 96 - "PlanRequest.php"
Cohesion: 0.23
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "PlanBuilder.php"
Cohesion: 0.08
Nodes (11): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, StopRole, Delivery, Depot (+3 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.09
Nodes (19): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), PlanChangeService, PlanChangeSource (+11 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.11
Nodes (11): {closure#1}(), Migration015Rollback, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (8): AppSetting, VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewMemberFactory, DataMigrationLogFactory, DistributionPlanFactory, VehicleAttachmentFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 114 - "Location"
Cohesion: 0.13
Nodes (11): LocationSource, Master, Migration, RequestForm, LocationProblem, Location, {closure#1}(), {closure#2}() (+3 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.11
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 119 - "FieldDevice"
Cohesion: 0.18
Nodes (3): FieldDevice, FieldDeviceFactory, {closure#41}()

### Community 124 - "Vehicle"
Cohesion: 0.13
Nodes (3): CrewMember, Vehicle, FleetPolicy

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
Cohesion: 0.08
Nodes (8): RetiredRoles, Role, PermissionCatalogue, {closure#1}(), DatabaseSeeder, FleetSeeder, RbacSeeder, RbacLists

### Community 132 - "Illuminate\Validation\Rule"
Cohesion: 0.07
Nodes (14): VehicleOwnership, Own, Rental, Vendor, VehicleRequest, LocationType, Customer, Other (+6 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 135 - "DistributionRequest"
Cohesion: 0.09
Nodes (3): DistributionRequest, {closure#4}(), DistributionRequestFactory

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.15
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (11): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, AuthController, LocationMigrationController, RequestLocationController, CargoCompatibilityRuleController (+3 more)

### Community 146 - "PlanLifecycle.php"
Cohesion: 0.10
Nodes (15): {closure#4}(), {closure#1}(), ConstraintRefusal, {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}() (+7 more)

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

### Community 158 - ".hasPermission"
Cohesion: 0.15
Nodes (3): CargoCompatibilityRulePolicy, PlanChangeRequestPolicy, DistributionRequestPolicy

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 163 - "CodeSequence"
Cohesion: 0.10
Nodes (12): AuditLogger, {closure#1}(), LocationMigrationTool, {closure#1}(), ApprovalAction, Approve, EmergencyApprove, Reject (+4 more)

### Community 165 - "ErpSchemaTest"
Cohesion: 0.17
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 167 - "ApiProblem"
Cohesion: 0.19
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (25): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}() (+17 more)

### Community 171 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 172 - "Illuminate\Database\QueryException"
Cohesion: 0.08
Nodes (7): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, FleetMasterDataTest

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

## Knowledge Gaps
- **123 isolated node(s):** `php`, `Driver`, `Helper`, `Crew`, `Vehicle` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1165 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **82 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `RequestStatus`, `DistributionRequest`, `FieldEventDiscard`, `Illuminate\Support\Facades\Schema`, `.userWithRole`, `TripStatus`, `RequestListQuery.php`, `ConstraintEngineTest.php`, `LocationPolicy`, `Illuminate\Http\JsonResponse`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Support\Str`, `MultiRoleSodTest`, `TripAssignmentHistory`, `CargoRuleHseGateTest`, `.hasPermission`, `RequestIntakePgTest.php`, `CodeSequence`, `Illuminate\Http\Request`, `DistributionValidationTest`, `FleetDetailSchemaTest.php`, `CrewMemberRequest.php`, `FieldEventReview`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Shipment`, `FleetApiTest`, `Illuminate\Database\QueryException`, `RoleTablesSchemaTest.php`, `PlanChangeTest`, `PlanChangeTest.php`, `LocationApiTest`, `RequestQueueQaTest`, `FieldTablesSchemaTest.php`, `FieldTablesPgTest.php`, `DistributionPlan`, `Illuminate\Database\Eloquent\Model`, `RoleChangeRequest`, `TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RoleTablesPgTest.php`, `PlanBuilder.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `PlanningRbacMatrixTest`, `ErrorFormatTest.php`, `FieldDevice`, `CrewLeave`, `Vehicle`, `Illuminate\Database\Eloquent\Builder`?**
  _High betweenness centrality (0.177) - this node is a cross-community bridge._
- **What connects `php`, `Driver`, `Helper` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Role`, `User`, `Illuminate\Support\Facades\Schema`, `PgHarnessTest.php`, `RbacCatalogueTest`, `.userWithRole`, `ConstraintEngineTest.php`, `ReadinessSchemaTest`, `MultiRoleSodTest`, `CargoRuleHseGateTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `ErpSchemaTest`, `FleetDetailSchemaTest.php`, `RoleTablesSchemaTest.php`, `Illuminate\Database\QueryException`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `PlanChangeTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `PlanChangeTest.php`, `LocationApiTest`, `RequestQueueQaTest`, `FieldTablesSchemaTest.php`, `RevokeAllTokensTest`, `LocationMigrationTest`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `FleetDetailSchemaTest`, `FieldTablesSchemaTest`, `RequestQueueTest`, `LocationsSchemaTest`, `RoleTablesSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `PlanningRbacMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest`, `Vehicle`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `Role`, `RequestStatus`, `Illuminate\Support\Facades\Schema`, `RequestListQuery.php`, `ConstraintEngineTest.php`, `LocationPolicy`, `Illuminate\Http\JsonResponse`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Support\Str`, `.hasPermission`, `RequestIntakePgTest.php`, `CodeSequence`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ConstraintEngineTest`, `Illuminate\Database\QueryException`, `LocationController.php`, `PlanChangeTest`, `PlanChangeTest.php`, `AppServiceProvider.php`, `LocationApiTest`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Model`, `TestCase`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `PlanRequest.php`, `PlanBuilder.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `ErpSchemaTest.php`, `Location`, `ErpSchemaPgTest.php`, `Vehicle`?**
  _High betweenness centrality (0.068) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._