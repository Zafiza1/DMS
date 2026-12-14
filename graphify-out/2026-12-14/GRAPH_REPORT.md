# Graph Report - dms-t053  (2026-12-14)

## Corpus Check
- 371 files · ~357,498 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3984 nodes · 9765 edges · 200 communities (113 shown, 87 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 141 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `bcadd682`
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
- ChangePasswordTest
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- DistributionPlan
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ErrorCodeScanner
- RoleChangeRequestFactory.php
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
- .withTwoOfEach
- RoleChangeRequest
- RoleTablesPgTest.php
- Queue.jsx
- PlanChangeKind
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
- .record
- .erpConnection
- Location
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- 0001_01_01_000002_create_jobs_table.php
- FieldDevice
- Shipment
- RoleAdminPgTest
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- Vehicle
- Queue.jsx
- UserAdminService.php
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- RbacCatalogueTest.php
- LocationType
- Illuminate\Support\Facades\Schema
- RoleChangeService
- ConfirmRevalidationTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- AdminProblem
- .rcr
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- .as
- DistributionRequestTest
- Illuminate\Http\JsonResponse
- api.php
- .changeRoles
- FieldTablesPgTest
- 2026_12_05_170000_017_create_readiness_tables.php
- Illuminate\Support\Str
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- CargoRuleHseGateTest
- FieldAssistSession
- RequestIntakePgTest.php
- LocationService
- scripts
- .rawVehicle
- .create
- DowntimePermissionTest
- TripCrew
- TripStatus
- ApiProblem
- ReadinessResourceType
- Apr0012Test.php
- PlanChangeApplier.php
- LocationController.php
- ConstraintEngineTest.php
- PlanGherkinGapsTest.php
- scripts
- PlanResource.php
- ErrorFormatTest
- ErrorCatalogueTest
- App\Domain\Identity\Models\Role
- AdminTestCase
- 2026_12_03_050100_create_distribution_requests_tables.php
- RoleChangeService.php
- AdminChangeNotification
- RevokeAllTokensTest
- FleetMasterDataTest
- Illuminate\Console\Command
- LocationProblem
- Illuminate\Database\Seeder
- PermissionCatalogue
- VehicleBlockOrigin
- PlanChangeSource
- 2026_12_04_100000_create_fleet_tables.php
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- .role

## God Nodes (most connected - your core abstractions)
1. `User` - 306 edges
2. `DistributionPlan` - 103 edges
3. `DistributionRequest` - 100 edges
4. `TestCase` - 80 edges
5. `Trip` - 71 edges
6. `Vehicle` - 58 edges
7. `CrewMember` - 57 edges
8. `RoleChangeRequest` - 54 edges
9. `Icon()` - 51 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  backend/tests/Feature/Admin/AdminListsTest.php → backend/app/Models/User.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#10}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#11}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#7}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (200 total, 87 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+1 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.06
Nodes (25): RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User (+17 more)

### Community 6 - "RequestStatus"
Cohesion: 0.06
Nodes (25): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+17 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.09
Nodes (5): PgHarnessTest, TokenLifetimePgTest, TokenMigrationGuardPgTest, PgRequirement, PgTestCase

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
Cohesion: 0.15
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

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
Nodes (8): CrewMemberResource, PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "Closure"
Cohesion: 0.09
Nodes (10): {closure#1}(), {closure#2}(), CrewMemberRequest, EnforcePasswordChange, RequireTokenAbility, CorrelationId, RejectMalformedJson, {closure#1}() (+2 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (8): Department, RoleMigrationBatch, ErpConnection, ChecklistItem, {closure#2}(), {closure#4}(), DistributionRequestFactory, RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+18 more)

### Community 48 - "LocationFormRequest"
Cohesion: 0.14
Nodes (4): LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "ChangePasswordTest"
Cohesion: 0.15
Nodes (3): TokenIssuer, ChangePasswordTest, RoleRemovedTokenTest

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.22
Nodes (11): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+3 more)

### Community 57 - "FieldTablesSchemaTest.php"
Cohesion: 0.03
Nodes (11): FieldEvent, FieldEventReview, FieldEventFactory, FieldEventReviewFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}() (+3 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.08
Nodes (9): PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}() (+1 more)

### Community 60 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (22): Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem (+14 more)

### Community 63 - "TestCase"
Cohesion: 0.08
Nodes (8): AuditLog, RetiredRoles, Role, DmsSeeder, RbacSeeder, ExampleTest, RealLoginTest, TestCase

### Community 64 - "Trip"
Cohesion: 0.07
Nodes (6): FieldEventDiscard, TripReadinessWarning, Trip, FieldEventDiscardFactory, TripFactory, TripReadinessWarningFactory

### Community 66 - "VehicleAvailability"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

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
Cohesion: 0.10
Nodes (11): {closure#8}(), {closure#9}(), VehicleAvailability, {closure#1}(), ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error (+3 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.06
Nodes (14): report(), up(), audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+6 more)

### Community 89 - "PlanChangeApplier"
Cohesion: 0.20
Nodes (3): LocationMigrationTool, PlanChangeApplier, CodeSequence

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.09
Nodes (4): {closure#3}(), CrewPii, CrewPiiMigrationTest, CrewPiiPgTest

### Community 95 - ".withTwoOfEach"
Cohesion: 0.15
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 96 - "RoleChangeRequest"
Cohesion: 0.11
Nodes (3): RoleChangeController, RoleChangeResource, RoleChangeRequest

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "PlanChangeKind"
Cohesion: 0.06
Nodes (22): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, PlanChangeKind, Crew, Other (+14 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.08
Nodes (23): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+15 more)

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
Cohesion: 0.05
Nodes (12): AppSetting, CrewLeave, Shift, VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewLeaveFactory, DataMigrationLogFactory (+4 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - ".record"
Cohesion: 0.29
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#6}(), {closure#7}()

### Community 113 - ".erpConnection"
Cohesion: 0.14
Nodes (4): {closure#18}(), {closure#25}(), ErpSchemaTest, ErpFixtures

### Community 114 - "Location"
Cohesion: 0.19
Nodes (4): Location, {closure#1}(), {closure#2}(), {closure#6}()

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.10
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 119 - "FieldDevice"
Cohesion: 0.18
Nodes (3): FieldDevice, FieldDeviceFactory, {closure#41}()

### Community 120 - "Shipment"
Cohesion: 0.12
Nodes (6): {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), Shipment, {closure#19}()

### Community 124 - "Vehicle"
Cohesion: 0.07
Nodes (5): CrewMember, Vehicle, FleetPolicy, CrewMemberFactory, VehicleFactory

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "UserAdminService.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}()

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 132 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleChangeService"
Cohesion: 0.19
Nodes (4): RoleAdminController, AdminNotifier, RoleChangeService, UserAdminService

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), {closure#7}(), PlanStatus, Active, Cancelled, Draft, PendingApproval (+1 more)

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.08
Nodes (10): AuditLogger, {closure#3}(), {closure#4}(), CrewMemberController, PasswordNotContainingEmail, AuthController, LocationMigrationController, CargoCompatibilityRuleController (+2 more)

### Community 147 - ".changeRoles"
Cohesion: 0.24
Nodes (3): {closure#1}(), UserAdminController, UserAdminResource

### Community 149 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.31
Nodes (12): addBlockForeignKey(), createCheckIns(), createItemChanges(), createItems(), createLoadingChecks(), createResults(), createTripChecklists(), down() (+4 more)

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

### Community 158 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 160 - "LocationService"
Cohesion: 0.23
Nodes (4): LocationController, RequestLocationController, LocationResource, LocationService

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 163 - ".create"
Cohesion: 0.20
Nodes (5): LocationSource, Master, Migration, RequestForm, {closure#1}()

### Community 165 - "TripCrew"
Cohesion: 0.17
Nodes (7): {closure#8}(), {closure#7}(), {closure#8}(), TripCrew, {closure#1}(), {closure#2}(), {closure#3}()

### Community 166 - "TripStatus"
Cohesion: 0.15
Nodes (12): {closure#10}(), TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit (+4 more)

### Community 167 - "ApiProblem"
Cohesion: 0.26
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 170 - "PlanChangeApplier.php"
Cohesion: 0.12
Nodes (7): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#9}(), TripJob

### Community 171 - "LocationController.php"
Cohesion: 0.20
Nodes (4): {closure#4}(), {closure#5}(), LocationKey, {closure#5}()

### Community 172 - "ConstraintEngineTest.php"
Cohesion: 0.09
Nodes (9): {closure#1}(), ViolationCode, CargoCompatibilityRule, CargoClass, Fragile, General, Hazardous, LiquidGas (+1 more)

### Community 174 - "PlanGherkinGapsTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "PlanResource.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#5}(), {closure#7}()

### Community 179 - "App\Domain\Identity\Models\Role"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 186 - "Illuminate\Console\Command"
Cohesion: 0.29
Nodes (3): RevokeAllTokens, {closure#1}(), ExpireRoleChanges

### Community 192 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 193 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

## Knowledge Gaps
- **123 isolated node(s):** `DriverException`, `Planner`, `WarehouseDeviation`, `Approved`, `Cancelled` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1236 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **87 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `RequestStatus`, `.userWithRole`, `bootstrap/app.php`, `RequestListQuery.php`, `.userWith`, `FieldUpload`, `Illuminate\Http\Request`, `DistributionValidationTest`, `FleetDetailSchemaTest.php`, `Closure`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `FleetApiTest`, `PlanChangeTest`, `AppServiceProvider.php`, `ChangePasswordTest`, `RequestQueueQaTest`, `FieldTablesSchemaTest.php`, `FieldTablesPgTest.php`, `DistributionPlan`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RoleChangeRequestFactory.php`, `TestCase`, `Trip`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `App\Domain\Planning\Models\Trip`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `.withTwoOfEach`, `RoleChangeRequest`, `RoleTablesPgTest.php`, `PlanChangeKind`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `.record`, `Location`, `PlanningRbacMatrixTest`, `ErrorFormatTest.php`, `FieldDevice`, `RoleAdminPgTest`, `Vehicle`, `UserAdminService.php`, `RbacCatalogueTest.php`, `RoleChangeService`, `ConfirmRevalidationTest`, `AdminProblem`, `TripStatus`, `.as`, `DistributionRequestTest`, `Illuminate\Http\JsonResponse`, `.changeRoles`, `Illuminate\Support\Str`, `MultiRoleSodTest`, `TripAssignmentHistory`, `CargoRuleHseGateTest`, `FieldAssistSession`, `RequestIntakePgTest.php`, `.create`, `TripCrew`, `Apr0012Test.php`, `ConstraintEngineTest.php`, `PlanGherkinGapsTest.php`, `App\Domain\Identity\Models\Role`, `AdminTestCase`, `RoleChangeService.php`, `AdminChangeNotification`, `LocationProblem`?**
  _High betweenness centrality (0.241) - this node is a cross-community bridge._
- **What connects `DriverException`, `Planner`, `WarehouseDeviation` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `User`, `PgHarnessTest.php`, `.userWithRole`, `DistributionRequestTest`, `ReadinessSchemaTest`, `Illuminate\Support\Str`, `MultiRoleSodTest`, `CargoRuleHseGateTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `FleetDetailSchemaTest.php`, `ConstraintEngineTest.php`, `ConstraintEngineTest`, `FleetApiTest`, `PlanGherkinGapsTest.php`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `PlanChangeTest`, `LocationApiTest`, `RequestQueueQaTest`, `FieldTablesSchemaTest.php`, `FleetMasterDataTest`, `RevokeAllTokensTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `FleetDetailSchemaTest`, `FieldTablesSchemaTest`, `RequestQueueTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `.erpConnection`, `PlanningRbacMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07142857142857142 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `User`, `RequestStatus`, `bootstrap/app.php`, `RequestListQuery.php`, `DistributionRequestTest`, `Illuminate\Support\Str`, `RequestIntakePgTest.php`, `LocationService`, `.create`, `DistributionValidationTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest.php`, `ConstraintEngineTest`, `PlanGherkinGapsTest.php`, `LocationApiTest`, `RequestQueueQaTest`, `TestCase`, `VehicleAvailability`, `PlanGherkinGapsTest`, `LocationApiPgTest.php`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `PlanChangeKind`, `PlanChangeRequest`, `RequestDataMigrationTest`, `ErpSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `ErrorFormatTest.php`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._