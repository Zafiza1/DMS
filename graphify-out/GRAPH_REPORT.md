# Graph Report - dms-t055  (2026-12-12)

## Corpus Check
- 303 files · ~295,847 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3178 nodes · 7420 edges · 163 communities (99 shown, 64 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 113 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d7dfae69`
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
- App\Domain\Planning\Models\DistributionPlan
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
- AppServiceProvider
- PlanChangeKind
- LocationApiTest
- RbacCatalogueTest.php
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- App\Models\User
- Tests\TestCase
- Illuminate\Support\Facades\DB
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
- Illuminate\Support\Collection
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- RequestQueueTest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- Illuminate\Database\Eloquent\Relations\HasMany
- PlanChangeController
- Illuminate\Database\Eloquent\Relations\BelongsTo
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- App\Domain\Requests\Models\DistributionRequest
- CrewMemberController.php
- Shift
- PlanChangeService
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- TripReadinessWarning
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- PlanLifecycle.php
- CrewRole
- 2026_12_03_050100_create_distribution_requests_tables.php
- PlanningRbacMatrixTest
- CrewRoleReportTest.php
- Illuminate\Support\Facades\Schema
- VehicleAttachment
- Tests\Support\PgTestCase
- RoleChangeRequest
- PlanningSchemaTest.php
- VehicleBlockMigrationTest
- api.php
- CargoClass
- FieldEventReview
- LocationType
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- App\Domain\Fleet\Models\Vehicle
- Role
- DowntimePermissionTest
- PlanConstraintChecker.php
- 2026_12_03_050000_create_identity_tables.php
- FieldEvent
- RoleMigrationBatch
- 2026_12_05_130000_013_locations_from_request_stops.php
- CrewMemberRequest.php
- .rcr
- Illuminate\Database\Eloquent\Factories\HasFactory
- TripStatus
- PlanResource.php
- ViolationCode.php
- Illuminate\Database\Eloquent\Builder
- Illuminate\Http\JsonResponse
- PlanBuilder
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- FieldTablesPgTest
- FieldUpload
- 2026_12_05_120000_012_crew_role_report.php
- Illuminate\Foundation\Http\FormRequest
- LocationsSchemaPgTest
- ConstraintViolation
- 2026_12_05_180000_018b_create_field_tables.php
- FleetMasterDataTest
- VehicleOwnership
- FieldDevice
- AppSetting
- RequestIntakePgTest.php
- RevokeAllTokensTest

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
- `{closure#41}()` --calls--> `FieldDevice`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json

## Import Cycles
- None detected.

## Communities (163 total, 64 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.11
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.12
Nodes (19): DistributionPlanPolicy, User, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.14
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.06
Nodes (7): PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder, PrivilegedRolesConfigTest, RbacCatalogueTest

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

### Community 21 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.18
Nodes (7): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#9}(), PlanLifecycle, PlanSnapshot

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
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

### Community 44 - "TokenUuidMorphTest.php"
Cohesion: 0.21
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (24): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+16 more)

### Community 48 - "Location"
Cohesion: 0.06
Nodes (12): {closure#4}(), {closure#5}(), LocationController, LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, LocationResource (+4 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "LocationApiTest"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#3}(), LocationApiTest

### Community 59 - "DistributionPlan"
Cohesion: 0.13
Nodes (3): PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.05
Nodes (15): AuditLog, AuditLogger, Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#2}() (+7 more)

### Community 62 - "App\Models\User"
Cohesion: 0.07
Nodes (9): FieldEventDiscard, TripAssignmentHistory, PlanChangeSource, DriverException, Planner, WarehouseDeviation, FieldEventDiscardFactory, TripAssignmentHistoryFactory (+1 more)

### Community 63 - "Tests\TestCase"
Cohesion: 0.08
Nodes (4): DmsSeeder, CargoRuleHseGateTest, MultiRoleSodTest, RealLoginTest

### Community 64 - "Illuminate\Support\Facades\DB"
Cohesion: 0.10
Nodes (4): {closure#1}(), {closure#4}(), LocationApiPgTest, TokenLifetimePgTest

### Community 66 - "VehicleAvailability"
Cohesion: 0.11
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

### Community 73 - "App\Domain\Locations\Models\Location"
Cohesion: 0.07
Nodes (12): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#1}(), {closure#1}(), {closure#2}() (+4 more)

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

### Community 84 - "Illuminate\Support\Collection"
Cohesion: 0.20
Nodes (4): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (5): FieldAssistSession, Vehicle, Trip, TripFactory, {closure#42}()

### Community 95 - "PlanChangeController"
Cohesion: 0.11
Nodes (3): PlanChangeController, PlanChangeResource, UserFactory

### Community 96 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (11): PlanChangeRequest, Shipment, TripCrew, TripJob, {closure#2}(), DistributionRequest, RequestApproval, RequestAttachment (+3 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (32): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, LOCATION_ROLES, pick(), PLAN_STATUS (+24 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 101 - "CrewMemberController.php"
Cohesion: 0.18
Nodes (4): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource

### Community 103 - "PlanChangeService"
Cohesion: 0.10
Nodes (11): StorePlanChangeRequest, {closure#1}(), {closure#2}(), {closure#5}(), PlanChangeService, ConstraintRefusal, PlanChangeStatus, Approved (+3 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.05
Nodes (16): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#8}() (+8 more)

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 109 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (7): CrewMemberFactory, DistributionPlanFactory, FieldAssistSessionFactory, FieldDeviceFactory, FieldEventFactory, FieldUploadFactory, VehicleFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "PlanLifecycle.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), PlanChangeDecided, PlanChangeRequested, {closure#3}(), {closure#4}(), PlanChangeRequestPolicy, {closure#10}(), {closure#11}() (+3 more)

### Community 113 - "CrewRole"
Cohesion: 0.40
Nodes (4): CrewRole, Crew, Driver, Helper

### Community 114 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 118 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens, ChangeNotApplicable

### Community 119 - "VehicleAttachment"
Cohesion: 0.13
Nodes (9): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk, VehicleAttachment (+1 more)

### Community 122 - "PlanningSchemaTest.php"
Cohesion: 0.12
Nodes (3): CargoCompatibilityRuleController, {closure#1}(), CargoCompatibilityRulePolicy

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
Cohesion: 0.16
Nodes (4): Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 133 - "PlanConstraintChecker.php"
Cohesion: 0.09
Nodes (8): {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}()

### Community 134 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 135 - "FieldEvent"
Cohesion: 0.12
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "CrewMemberRequest.php"
Cohesion: 0.21
Nodes (5): {closure#1}(), {closure#2}(), CrewMemberRequest, SelectableLocation, {closure#2}()

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 140 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.10
Nodes (5): CrewLeave, CrewMember, DataMigrationLog, CrewLeaveFactory, DataMigrationLogFactory

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 142 - "PlanResource.php"
Cohesion: 0.17
Nodes (4): {closure#10}(), {closure#5}(), {closure#7}(), {closure#9}()

### Community 144 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#15}(), RequestListQuery

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.21
Nodes (4): AuthController, LocationMigrationController, RequestLocationController, LocationMigrationTool

### Community 146 - "PlanBuilder"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 149 - "FieldUpload"
Cohesion: 0.18
Nodes (3): FieldUpload, {closure#37}(), {closure#38}()

### Community 153 - "ConstraintViolation"
Cohesion: 0.24
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 156 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Active` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1011 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **64 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `App\Domain\Fleet\Models\Vehicle`, `Role`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RequestListQuery.php`, `Illuminate\Database\Eloquent\Builder`, `PlanningAuthorizationTest`, `DistributionValidationTest`, `FleetApiTest`, `PlanChangeTest`, `RbacCatalogueTest.php`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `App\Domain\Requests\Models\DistributionRequest`, `App\Domain\Planning\Models\Shipment`, `PlanStateTransitionMatrixTest`, `PlanLifecycle.php`, `PlanningRbacMatrixTest`, `PlanningSchemaTest.php`?**
  _High betweenness centrality (0.069) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RequestIntakeSchemaTest.php`, `PlanChangeTest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Tests\TestCase`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.10526315789473684 - nodes in this community are weakly interconnected._
- **Why does `RequestIntakeSchemaTest` connect `RequestIntakeSchemaTest.php` to `Tests\TestCase`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._