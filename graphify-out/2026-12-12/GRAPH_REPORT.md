# Graph Report - dms-t055  (2026-12-12)

## Corpus Check
- 323 files · ~309,844 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3462 nodes · 8035 edges · 190 communities (103 shown, 87 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 113 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ac5e42cb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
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
- PlanningAuthorizationTest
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
- TestCase
- TokenUuidMorphTest.php
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- Location
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- DistributionPlan
- App\Models\User
- TripAssignmentHistory
- Tests\TestCase
- Tests\Support\PgTestCase
- LocationMigrationTest
- VehicleAvailability
- pg.sh
- Icon
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- .create
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- PlanRequest.php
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
- Illuminate\Foundation\Http\FormRequest
- .record
- DistributionRequestFactory.php
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- LocationPolicy
- Shift
- App\Domain\Planning\Models\PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- RequestIntakePgTest
- .erpConnection
- 2026_12_03_050100_create_distribution_requests_tables.php
- PlanningRbacMatrixTest
- CrewRoleReportTest.php
- Illuminate\Database\QueryException
- FieldDevice
- Illuminate\Foundation\Testing\DatabaseTransactions
- ErpSyncRun
- PlanVersion
- VehicleBlockMigrationTest
- LocationService
- CargoClass
- FieldEventReview
- LocationType
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- App\Domain\Fleet\Models\Vehicle
- Role
- DowntimePermissionTest
- App\Domain\Locations\Models\Location
- Illuminate\Database\Eloquent\Relations\BelongsTo
- Illuminate\Database\Eloquent\Relations\HasMany
- 2026_12_05_130000_013_locations_from_request_stops.php
- ErpSchemaTest
- .rcr
- Illuminate\Database\Eloquent\Factories\HasFactory
- TripStatus
- ErpSchemaPgTest
- ViolationCode.php
- Illuminate\Http\JsonResponse
- App\Domain\Planning\Models\DistributionPlan
- PlanChangeSource
- FieldTablesPgTest
- FieldUploadFactory
- Shipment
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- FieldEvent
- VehicleOwnership
- VehicleBlockOrigin
- .hasPermission
- RequestIntakePgTest.php
- FieldEventFactory
- VehicleAvailability.php
- PlanGherkinGapsTest.php
- Illuminate\Database\Eloquent\Builder
- DistributionPlanPolicy
- Illuminate\Http\JsonResponse
- FieldAssistSession
- CrewMemberRequest.php
- TripReadinessWarning
- .store
- FieldEventDiscard
- FleetMasterDataTest
- VehicleAttachment
- PlanChangeController
- PlanChangeStatus
- AuditLog
- CargoRuleHseGateTest
- TripStop.php
- CrewMemberRequest
- 0001_01_01_000002_create_jobs_table.php
- CrewRole
- 0001_01_01_000001_create_cache_table.php
- 2026_12_04_100000_create_fleet_tables.php
- RevokeAllTokensTest
- ReadinessResourceType
- VehicleBlockType
- RuntimeException
- PlanSnapshot

## God Nodes (most connected - your core abstractions)
1. `User` - 116 edges
2. `Icon()` - 51 edges
3. `RequestDataMigrationTest` - 40 edges
4. `ConstraintEngineTest` - 40 edges
5. `RoleTablesSchemaTest` - 38 edges
6. `DistributionRequest` - 38 edges
7. `api()` - 38 edges
8. `FieldTablesSchemaTest` - 37 edges
9. `Alert()` - 33 edges
10. `DistributionPlan` - 32 edges

## Surprising Connections (you probably didn't know these)
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#1}()` --calls--> `Location`  [INFERRED]
  backend/app/Domain/Locations/Services/LocationMigrationTool.php → backend/app/Domain/Locations/Models/Location.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json

## Import Cycles
- None detected.

## Communities (190 total, 87 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.11
Nodes (19): CargoCompatibilityRulePolicy, User, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.15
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
Cohesion: 0.15
Nodes (5): TokenIssuer, TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.09
Nodes (3): {closure#11}(), {closure#19}(), {closure#20}()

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

### Community 21 - "ReadinessSchemaTest"
Cohesion: 0.08
Nodes (3): ReadinessSchemaPgTest, ReadinessSchemaTest, ReadinessFixtures

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (8): VehicleResource, CargoCompatibilityRuleResource, DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (34): ConstraintPanel(), ViolationList(), readableErrors(), toIso(), toLocalInput(), Badge(), StatusBadge(), changeStatus() (+26 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.06
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 44 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 48 - "Location"
Cohesion: 0.07
Nodes (8): {closure#4}(), {closure#5}(), LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, Location, LocationKey

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "LocationApiTest"
Cohesion: 0.10
Nodes (7): UserFactory, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.13
Nodes (23): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+15 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.11
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "App\Models\User"
Cohesion: 0.08
Nodes (9): Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, DataMigrationLog, CargoCompatibilityRule, RequestItem, RequestLocation (+1 more)

### Community 62 - "TripAssignmentHistory"
Cohesion: 0.17
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 64 - "Tests\Support\PgTestCase"
Cohesion: 0.16
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 66 - "VehicleAvailability"
Cohesion: 0.10
Nodes (11): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+3 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.20
Nodes (34): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+26 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 73 - ".create"
Cohesion: 0.18
Nodes (3): LocationProblem, {closure#1}(), {closure#1}()

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.20
Nodes (11): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, GITHUB_TOKEN (+3 more)

### Community 76 - "api"
Cohesion: 0.12
Nodes (24): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+16 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 80 - "PlanRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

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
Cohesion: 0.14
Nodes (8): {closure#8}(), {closure#9}(), VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 95 - ".record"
Cohesion: 0.11
Nodes (8): {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), PlanBuilder, {closure#9}(), CodeSequence

### Community 96 - "DistributionRequestFactory.php"
Cohesion: 0.18
Nodes (3): {closure#2}(), {closure#4}(), DistributionRequestFactory

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (32): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, LOCATION_ROLES, pick(), PLAN_STATUS (+24 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 103 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.18
Nodes (5): PlanChangeDecided, PlanChangeRequested, {closure#3}(), {closure#4}(), PlanChangeService

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.04
Nodes (21): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}() (+13 more)

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (9): AppSetting, RoleChangeRequest, AppSettingFactory, CrewMemberFactory, DataMigrationLogFactory, DistributionPlanFactory, FieldAssistSessionFactory, RoleChangeRequestFactory (+1 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 114 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 117 - "CrewRoleReportTest.php"
Cohesion: 0.14
Nodes (3): report(), up(), CrewRoleReportTest

### Community 118 - "Illuminate\Database\QueryException"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 119 - "FieldDevice"
Cohesion: 0.15
Nodes (3): FieldDevice, FieldDeviceFactory, {closure#41}()

### Community 121 - "ErpSyncRun"
Cohesion: 0.10
Nodes (4): ErpConnection, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem

### Community 124 - "LocationService"
Cohesion: 0.10
Nodes (9): LocationSource, Master, Migration, RequestForm, LocationController, RequestLocationController, LocationResource, LocationService (+1 more)

### Community 125 - "CargoClass"
Cohesion: 0.17
Nodes (7): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, StoreDistributionRequest

### Community 126 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 127 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 131 - "Role"
Cohesion: 0.05
Nodes (11): RetiredRoles, Role, PermissionCatalogue, {closure#1}(), {closure#2}(), {closure#3}(), DatabaseSeeder, FleetSeeder (+3 more)

### Community 134 - "App\Domain\Locations\Models\Location"
Cohesion: 0.08
Nodes (7): {closure#1}(), {closure#1}(), LocationMigrationTool, {closure#2}(), {closure#5}(), {closure#6}(), RequestService

### Community 135 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (15): FieldUpload, ErpSyncCursor, PlanChangeRequest, TripJob, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult (+7 more)

### Community 136 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (7): Vehicle, Department, RoleMigrationBatch, Trip, ChecklistItem, RoleMigrationBatchFactory, TripFactory

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "ErpSchemaTest"
Cohesion: 0.17
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 140 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.11
Nodes (4): CrewLeave, CrewMember, TripCrew, CrewLeaveFactory

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.14
Nodes (6): {closure#4}(), CrewMemberController, CrewMemberResource, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}()

### Community 146 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}() (+2 more)

### Community 147 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "FieldEvent"
Cohesion: 0.11
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 156 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 157 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 158 - ".hasPermission"
Cohesion: 0.18
Nodes (3): PlanChangeRequestPolicy, DistributionRequestPolicy, GET /()

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (11): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 162 - "VehicleAvailability.php"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 163 - "PlanGherkinGapsTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 168 - "CrewMemberRequest.php"
Cohesion: 0.27
Nodes (4): {closure#1}(), SelectableLocation, {closure#15}(), {closure#2}()

### Community 175 - "PlanChangeStatus"
Cohesion: 0.29
Nodes (6): {closure#5}(), PlanChangeStatus, Approved, Cancelled, Pending, Rejected

### Community 180 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 181 - "CrewRole"
Cohesion: 0.40
Nodes (4): CrewRole, Crew, Driver, Helper

### Community 185 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 186 - "VehicleBlockType"
Cohesion: 0.50
Nodes (3): VehicleBlockType, Downtime, Maintenance

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Active` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1122 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **87 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `App\Domain\Fleet\Models\Vehicle`, `Role`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Database\Eloquent\Relations\HasMany`, `RequestListQuery.php`, `PlanningAuthorizationTest`, `MultiRoleSodTest`, `.hasPermission`, `VehicleAvailability.php`, `PlanGherkinGapsTest.php`, `Illuminate\Database\Eloquent\Builder`, `DistributionPlanPolicy`, `DistributionValidationTest`, `FleetApiTest`, `AuditLog`, `PlanChangeTest`, `RequestQueueQaTest`, `App\Models\User`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `App\Domain\Planning\Models\PlanChangeRequest`, `App\Domain\Planning\Models\Shipment`, `PlanStateTransitionMatrixTest`, `PlanningRbacMatrixTest`?**
  _High betweenness centrality (0.045) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `DistributionRequestFactory.php`, `RequestIntakePgTest.php`, `VehicleAvailability`, `Illuminate\Http\Request`, `Illuminate\Database\Eloquent\Relations\HasMany`, `RequestDataMigrationTest`, `RequestIntakeSchemaTest.php`, `PlanChangeTest`, `Shipment`, `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.1 - nodes in this community are weakly interconnected._
- **Why does `PlanChangeTest` connect `PlanChangeTest` to `App\Domain\Fleet\Models\Vehicle`, `User`, `Tests\TestCase`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._