# Graph Report - dms-t046  (2026-12-14)

## Corpus Check
- 338 files · ~329,525 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3749 nodes · 8649 edges · 181 communities (96 shown, 85 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 124 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4daffc5e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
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
- DistributionValidationTest
- PlanDetail.jsx
- FleetDetailSchemaTest.php
- with
- LocationFactory.php
- TestCase
- RoleTablesSchemaTest.php
- TokenUuidMorphTest.php
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- LocationController.php
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- LocationApiTest
- RuntimeException
- RequestQueueQaTest
- DistributionPlan
- Illuminate\Database\Eloquent\Model
- RoleChangeRequest
- Tests\TestCase
- Illuminate\Database\Eloquent\Relations\HasMany
- LocationMigrationTest
- VehicleAvailability
- pg.sh
- Icon
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- App\Domain\Locations\Models\Location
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
- ErpConnection
- ReadinessSchemaPgTest
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- PlanningAuthorizationTest
- Shift
- App\Domain\Planning\Models\PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- DbGrantsTest.php
- .erpConnection
- FieldEvent
- PlanningRbacMatrixTest
- CrewRoleReportTest.php
- 2026_12_05_220000_022_encrypt_crew_pii.php
- PlanBuilder
- TokenMigrationGuardPgTest
- Illuminate\Database\Eloquent\Factories\HasFactory
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- ProtectedRows
- CargoClass
- LocationApiPgTest.php
- LocationType
- DistributionRequestTest
- ImmutableColumnsTest
- CrewRoleReportTest
- Role
- TokenLifetimeTest
- RbacSeeder.php
- Shipment
- Vehicle
- 2026_12_05_130000_013_locations_from_request_stops.php
- 2026_12_05_170000_017_create_readiness_tables.php
- CrewMemberRequest.php
- FieldEventReview
- TripStatus
- ErpSchemaPgTest
- ViolationCode.php
- Illuminate\Support\Facades\Schema
- Illuminate\Http\JsonResponse
- App\Domain\Planning\Models\DistributionPlan
- CrewPii
- FieldTablesPgTest
- FieldUpload
- Illuminate\Database\Eloquent\Builder
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- api.php
- CrewPiiPgTest
- User
- RequestIntakePgTest.php
- .suspendHardening
- PlanChangeRequest.php
- TripCrew.php
- PlanVersion
- DowntimePermissionTest
- LocationApiTest.php
- AttributionFkTest
- PermissionCatalogue
- PrivilegedRolesConfigTest
- TripReadinessWarning
- 2026_12_04_100000_create_fleet_tables.php
- FleetMasterDataTest
- VehicleAttachment
- PlanChangeController
- VehicleBlockOrigin
- VehicleOwnership
- env
- .warning
- RbacLists.php
- RevokeAllTokensTest

## God Nodes (most connected - your core abstractions)
1. `User` - 94 edges
2. `Icon()` - 51 edges
3. `CrewPiiMigrationTest` - 46 edges
4. `RequestDataMigrationTest` - 40 edges
5. `ConstraintEngineTest` - 40 edges
6. `RoleTablesSchemaTest` - 39 edges
7. `FieldTablesSchemaTest` - 38 edges
8. `DistributionRequest` - 38 edges
9. `api()` - 38 edges
10. `ReadinessSchemaTest` - 33 edges

## Surprising Connections (you probably didn't know these)
- `{closure#32}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#33}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#34}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#35}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php
- `{closure#36}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php

## Import Cycles
- None detected.

## Communities (181 total, 85 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "App\Models\User"
Cohesion: 0.10
Nodes (18): FieldDevice, FieldDeviceFactory, {closure#41}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.06
Nodes (21): {closure#1}(), LocationMigrationTool, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate (+13 more)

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

### Community 13 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.10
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

### Community 22 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (10): TripJob, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, {closure#2}(), DistributionRequest (+2 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (9): VehicleResource, CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (34): ConstraintPanel(), ViolationList(), readableErrors(), toIso(), toLocalInput(), Badge(), StatusBadge(), changeStatus() (+26 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.06
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "TokenUuidMorphTest.php"
Cohesion: 0.25
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.04
Nodes (57): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+49 more)

### Community 48 - "LocationController.php"
Cohesion: 0.05
Nodes (12): {closure#4}(), {closure#5}(), LocationController, {closure#1}(), LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest (+4 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 59 - "DistributionPlan"
Cohesion: 0.12
Nodes (5): PlanController, PlanResource, DistributionPlan, {closure#3}(), {closure#8}()

### Community 60 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.06
Nodes (14): AuditLog, AuditLogger, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, CargoCompatibilityRule, TripStop (+6 more)

### Community 63 - "Tests\TestCase"
Cohesion: 0.04
Nodes (5): DmsSeeder, CargoRuleHseGateTest, RealLoginTest, {closure#1}(), LegacyGrants

### Community 64 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (7): FieldAssistSession, Department, RoleMigrationBatch, ErpSyncRun, ChecklistItem, RoleMigrationBatchFactory, {closure#42}()

### Community 66 - "VehicleAvailability"
Cohesion: 0.10
Nodes (12): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+4 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.20
Nodes (34): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+26 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 73 - "App\Domain\Locations\Models\Location"
Cohesion: 0.11
Nodes (11): LocationSource, Master, Migration, RequestForm, LocationProblem, RequestLocationController, {closure#1}(), {closure#2}() (+3 more)

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.29
Nodes (7): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME

### Community 76 - "api"
Cohesion: 0.12
Nodes (24): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+16 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "VehicleBlock"
Cohesion: 0.12
Nodes (5): VehicleBlockType, Downtime, Maintenance, VehicleBlock, VehicleBlockFactory

### Community 80 - "PlanRequest.php"
Cohesion: 0.08
Nodes (7): VehicleRequest, StorePlanChangeRequest, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest, StoreDistributionRequest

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
Nodes (9): {closure#8}(), {closure#9}(), {closure#7}(), VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error (+1 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 95 - "ErpConnection"
Cohesion: 0.08
Nodes (5): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRunItem, ErpFixtures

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
Cohesion: 0.10
Nodes (14): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+6 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.04
Nodes (26): {closure#2}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#10}() (+18 more)

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.06
Nodes (23): {closure#1}(), {closure#4}(), Migration013Rollback, {closure#1}(), Migration015Rollback, RevokeAllTokens, OperatorIdentity, applyChunk() (+15 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (8): AppSetting, AppSettingFactory, CrewMemberFactory, DistributionPlanFactory, FieldAssistSessionFactory, FieldEventFactory, FieldUploadFactory, VehicleFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 114 - "FieldEvent"
Cohesion: 0.12
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 118 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 119 - "PlanBuilder"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 121 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.07
Nodes (7): FieldEventDiscard, CrewLeave, CrewMember, DataMigrationLog, CrewLeaveFactory, DataMigrationLogFactory, FieldEventDiscardFactory

### Community 124 - "ProtectedRows"
Cohesion: 0.21
Nodes (4): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows, ReadinessFixtures

### Community 125 - "CargoClass"
Cohesion: 0.22
Nodes (6): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas

### Community 126 - "LocationApiPgTest.php"
Cohesion: 0.16
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 127 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 131 - "Role"
Cohesion: 0.16
Nodes (4): Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 132 - "TokenLifetimeTest"
Cohesion: 0.17
Nodes (3): TokenIssuer, TokenRevoker, TokenLifetimeTest

### Community 134 - "RbacSeeder.php"
Cohesion: 0.18
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 136 - "Vehicle"
Cohesion: 0.10
Nodes (3): Vehicle, Trip, TripFactory

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.09
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 139 - "CrewMemberRequest.php"
Cohesion: 0.21
Nodes (5): {closure#1}(), {closure#2}(), CrewMemberRequest, SelectableLocation, {closure#2}()

### Community 140 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.10
Nodes (8): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, AuthController, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}()

### Community 146 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.09
Nodes (12): {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+4 more)

### Community 149 - "FieldUpload"
Cohesion: 0.18
Nodes (3): FieldUpload, {closure#37}(), {closure#38}()

### Community 150 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#15}(), RequestListQuery

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 158 - "User"
Cohesion: 0.08
Nodes (8): FleetPolicy, LocationPolicy, {closure#1}(), CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "PlanChangeRequest.php"
Cohesion: 0.18
Nodes (5): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest

### Community 162 - "TripCrew.php"
Cohesion: 0.20
Nodes (5): CrewRole, Crew, Driver, Helper, TripCrew

### Community 165 - "LocationApiTest.php"
Cohesion: 0.22
Nodes (5): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 174 - "PlanChangeController"
Cohesion: 0.13
Nodes (3): PlanChangeController, PlanChangeResource, UserFactory

### Community 175 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 176 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 177 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

## Knowledge Gaps
- **123 isolated node(s):** `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `PG_OWNER_USERNAME`, `PG_OWNER_PASSWORD` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1232 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **85 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `RequestListQuery.php`, `App\Domain\Planning\Models\DistributionPlan`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `MultiRoleSodTest`, `DistributionValidationTest`, `FleetApiTest`, `PlanChangeTest`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Model`, `Tests\TestCase`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `App\Domain\Planning\Models\Shipment`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`?**
  _High betweenness centrality (0.026) - this node is a cross-community bridge._
- **What connects `DB_HOST`, `DB_PORT`, `DB_DATABASE` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `FleetDetailSchemaTest` connect `FleetDetailSchemaTest` to `.suspendHardening`, `Tests\TestCase`, `FleetDetailSchemaTest.php`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `ImmutableColumnsTest.php` be split into smaller, more focused modules?**
  _Cohesion score 0.045454545454545456 - nodes in this community are weakly interconnected._
- **Why does `RbacCatalogueTest` connect `RbacCatalogueTest` to `PrivilegedRolesConfigTest`, `PermissionCatalogue`, `Tests\TestCase`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._