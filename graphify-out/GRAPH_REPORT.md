# Graph Report - dms-t058  (2026-12-12)

## Corpus Check
- 335 files · ~325,155 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3669 nodes · 8543 edges · 188 communities (106 shown, 82 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 114 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `97b7edb7`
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
- FleetDetailSchemaTest.php
- with
- LocationFactory.php
- TestCase
- TokenUuidMorphTest.php
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- LocationService
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- DistributionPlan
- Illuminate\Database\Eloquent\Model
- RoleChangeRequest
- Tests\TestCase
- App\Models\User
- LocationMigrationTest
- VehicleAvailability
- pg.sh
- Icon
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- LocationService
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
- CrewPiiMigrationTest
- .next
- ReadinessSchemaPgTest
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- App\Domain\Planning\Models\PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- ConstraintViolation
- .erpConnection
- LocationController.php
- PlanningRbacMatrixTest
- Closure
- 2026_12_05_220000_022_encrypt_crew_pii.php
- FieldDevice
- TokenMigrationGuardPgTest
- CrewMember
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- App\Domain\Fleet\Models\Vehicle
- CargoClass
- LocationApiPgTest.php
- LocationType
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- Role
- App\Domain\Requests\Enums\CargoClass
- App\Domain\Locations\Models\Location
- DistributionRequestFactory.php
- Vehicle
- 2026_12_05_130000_013_locations_from_request_stops.php
- FieldEvent
- .rcr
- Illuminate\Database\Eloquent\Factories\HasFactory
- TripStatus
- ErpSchemaPgTest
- ViolationCode.php
- Illuminate\Support\Facades\Schema
- CrewMemberController.php
- App\Domain\Planning\Models\DistributionPlan
- CrewPii
- FieldTablesPgTest
- FieldUpload
- Illuminate\Support\Str
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- api.php
- CrewPiiPgTest
- App\Domain\Requests\Models\DistributionRequest
- RequestIntakePgTest.php
- PlanChangeRequest.php
- PlanConstraintChecker.php
- Illuminate\Http\JsonResponse
- DowntimePermissionTest
- ErpSchemaTest
- .throw
- ApiProblem
- App\Domain\Planning\Models\CargoCompatibilityRule
- TripReadinessWarning
- PlanResource.php
- FieldEventReview
- FleetMasterDataTest
- VehicleAttachment
- PlanChangeController
- 2026_12_03_050000_create_identity_tables.php
- Shipment
- ErrorFormatTest
- ErrorCatalogueTest
- PlanVersion
- FieldEventFactory.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- ApprovalAction
- CrewRole
- RevokeAllTokensTest
- VehicleOwnership
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php

## God Nodes (most connected - your core abstractions)
1. `User` - 116 edges
2. `Icon()` - 51 edges
3. `CrewPiiMigrationTest` - 46 edges
4. `RequestDataMigrationTest` - 40 edges
5. `ConstraintEngineTest` - 40 edges
6. `DistributionRequest` - 38 edges
7. `RoleTablesSchemaTest` - 38 edges
8. `api()` - 38 edges
9. `FieldTablesSchemaTest` - 37 edges
10. `Alert()` - 33 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --calls--> `SelectableLocation`  [INFERRED]
  backend/tests/Feature/LocationApiTest.php → backend/app/Domain/Locations/Rules/SelectableLocation.php
- `{closure#1}()` --calls--> `Location`  [INFERRED]
  backend/app/Domain/Locations/Services/LocationMigrationTool.php → backend/app/Domain/Locations/Models/Location.php
- `{closure#41}()` --calls--> `FieldDevice`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php

## Import Cycles
- None detected.

## Communities (188 total, 82 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.11
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.11
Nodes (19): DistributionPlanPolicy, User, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (13): RequestStatus, Cancelled, Closed, InProgress, InReview, Planned, Reconciliation, Rejected (+5 more)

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
Cohesion: 0.14
Nodes (5): TokenIssuer, TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.15
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#11}(), {closure#15}(), {closure#19}(), {closure#20}(), RequestListQuery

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
Nodes (10): ErpSyncCursor, ErpSyncFailure, ErpSyncRunItem, TripJob, ChecklistItemChange, TripCheckIn, TripChecklist, TripLoadingCheck (+2 more)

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
Cohesion: 0.25
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (23): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+15 more)

### Community 48 - "LocationService"
Cohesion: 0.10
Nodes (7): LocationController, RequestLocationController, LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, LocationResource

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.12
Nodes (23): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+15 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.13
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.05
Nodes (16): AuditLog, AuditLogger, Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, CargoCompatibilityRule (+8 more)

### Community 63 - "Tests\TestCase"
Cohesion: 0.08
Nodes (3): DmsSeeder, CargoRuleHseGateTest, RealLoginTest

### Community 64 - "App\Models\User"
Cohesion: 0.05
Nodes (7): FieldAssistSession, RoleMigrationBatch, ErpConnection, ErpSyncRun, ChecklistItem, RoleMigrationBatchFactory, {closure#42}()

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

### Community 73 - "LocationService"
Cohesion: 0.19
Nodes (8): LocationSource, Master, Migration, RequestForm, LocationProblem, LocationService, {closure#1}(), GET /api/v1/_t/loc/{case}()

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

### Community 79 - "VehicleBlock"
Cohesion: 0.09
Nodes (9): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, VehicleBlock (+1 more)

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
Cohesion: 0.18
Nodes (5): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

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
Cohesion: 0.14
Nodes (13): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+5 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.04
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}() (+9 more)

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.06
Nodes (24): {closure#1}(), {closure#4}(), Migration013Rollback, {closure#1}(), Migration015Rollback, RevokeAllTokens, OperatorIdentity, applyChunk() (+16 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (8): Shift, CrewMemberFactory, DistributionPlanFactory, FieldAssistSessionFactory, FieldDeviceFactory, FieldUploadFactory, ShiftFactory, VehicleFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "ConstraintViolation"
Cohesion: 0.20
Nodes (5): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning

### Community 114 - "LocationController.php"
Cohesion: 0.14
Nodes (4): {closure#4}(), {closure#5}(), LocationKey, {closure#1}()

### Community 117 - "Closure"
Cohesion: 0.15
Nodes (7): {closure#1}(), SelectableLocation, CorrelationId, RejectMalformedJson, report(), up(), POST /api/v1/_t/validate()

### Community 118 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.13
Nodes (6): {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 121 - "CrewMember"
Cohesion: 0.11
Nodes (4): CrewLeave, CrewMember, TripCrew, CrewLeaveFactory

### Community 125 - "CargoClass"
Cohesion: 0.20
Nodes (6): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas

### Community 126 - "LocationApiPgTest.php"
Cohesion: 0.16
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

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
Cohesion: 0.10
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}()

### Community 135 - "DistributionRequestFactory.php"
Cohesion: 0.18
Nodes (3): {closure#2}(), {closure#4}(), DistributionRequestFactory

### Community 136 - "Vehicle"
Cohesion: 0.10
Nodes (3): Vehicle, Trip, TripFactory

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "FieldEvent"
Cohesion: 0.11
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 140 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.07
Nodes (7): FieldEventDiscard, AppSetting, DataMigrationLog, Location, AppSettingFactory, DataMigrationLogFactory, FieldEventDiscardFactory

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 145 - "CrewMemberController.php"
Cohesion: 0.15
Nodes (6): {closure#3}(), {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, CrewMemberResource

### Community 146 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#9}() (+2 more)

### Community 149 - "FieldUpload"
Cohesion: 0.18
Nodes (3): FieldUpload, {closure#37}(), {closure#38}()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 158 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.09
Nodes (9): LocationPolicy, PlanChangeRequestPolicy, {closure#10}(), {closure#11}(), {closure#3}(), {closure#7}(), {closure#8}(), DistributionRequestPolicy (+1 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "PlanChangeRequest.php"
Cohesion: 0.18
Nodes (5): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest

### Community 162 - "PlanConstraintChecker.php"
Cohesion: 0.09
Nodes (8): {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}()

### Community 163 - "Illuminate\Http\JsonResponse"
Cohesion: 0.23
Nodes (3): AuthController, LocationMigrationController, LocationMigrationTool

### Community 165 - "ErpSchemaTest"
Cohesion: 0.17
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 166 - ".throw"
Cohesion: 0.24
Nodes (3): StorePlanChangeRequest, ConstraintRefusal, GET /api/v1/_c/rules()

### Community 168 - "App\Domain\Planning\Models\CargoCompatibilityRule"
Cohesion: 0.24
Nodes (3): CargoCompatibilityRuleController, {closure#1}(), CargoCompatibilityRulePolicy

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "PlanResource.php"
Cohesion: 0.17
Nodes (4): {closure#10}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 171 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 174 - "PlanChangeController"
Cohesion: 0.12
Nodes (3): PlanChangeController, PlanChangeResource, UserFactory

### Community 175 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 182 - "ApprovalAction"
Cohesion: 0.29
Nodes (6): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate

### Community 183 - "CrewRole"
Cohesion: 0.40
Nodes (4): CrewRole, Crew, Driver, Helper

### Community 185 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Active` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1183 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **82 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RequestListQuery.php`, `MultiRoleSodTest`, `App\Domain\Requests\Models\DistributionRequest`, `DistributionValidationTest`, `App\Domain\Planning\Models\CargoCompatibilityRule`, `FleetApiTest`, `PlanChangeTest`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Model`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `PlanningAuthorizationTest`, `App\Domain\Planning\Models\Shipment`, `PlanStateTransitionMatrixTest`, `PlanningRbacMatrixTest`, `App\Domain\Fleet\Models\Vehicle`?**
  _High betweenness centrality (0.035) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `PlanBuilderApiTest` connect `PlanBuilderApiTest` to `App\Domain\Planning\Models\Shipment`, `User`, `Tests\TestCase`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.10526315789473684 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `App\Models\User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionRequestFactory.php`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RequestIntakeSchemaTest.php`, `Shipment`, `PlanChangeTest`, `Illuminate\Database\Eloquent\Model`, `Tests\TestCase`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._