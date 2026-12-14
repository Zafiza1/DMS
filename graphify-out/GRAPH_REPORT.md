# Graph Report - dms-t053  (2026-12-14)

## Corpus Check
- 361 files · ~343,979 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3917 nodes · 9407 edges · 179 communities (101 shown, 78 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 151 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `7c2ed43d`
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
- Illuminate\Support\Facades\DB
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
- Illuminate\Routing\Controller
- PlanningSchemaTest
- .userWith
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- DistributionPlan
- Illuminate\Database\Eloquent\Model
- FieldEvent
- Tests\TestCase
- RoleMigrationBatch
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
- RoleChangeService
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
- UserAdminController.php
- .erpConnection
- PlanChangeTest
- PlanningRbacMatrixTest
- User.php
- 2026_12_05_220000_022_encrypt_crew_pii.php
- FieldDevice
- Tests\Support\PgTestCase
- CrewMember
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- App\Domain\Planning\Models\DistributionPlan
- CargoClass
- LocationApiPgTest.php
- LocationType
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- RbacSeeder.php
- Illuminate\Console\Command
- DistributionRequestTest
- UserAdminService.php
- Shipment
- Vehicle
- 2026_12_05_130000_013_locations_from_request_stops.php
- self
- .record
- RoleChangeRequest
- TripStatus
- ErpSchemaPgTest
- ViolationCode.php
- CrewMemberController.php
- .hasPermission
- ErpSchemaTest
- FieldTablesPgTest
- FieldUpload
- Illuminate\Http\JsonResponse
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- Illuminate\Database\Eloquent\Factories\HasFactory
- api.php
- RoleAdminPgTest
- PlanLifecycle.php
- RequestIntakePgTest.php
- PlanChangeRequest.php
- App\Models\User
- DistributionPlanPolicy
- RoleChangeService.php
- DowntimePermissionTest
- CargoRuleHseGateTest
- RbacCatalogueTest.php
- FieldAssistSession
- PlanVersion
- TripReadinessWarning
- PrivilegedRolesConfigTest
- 2026_12_04_000000_add_distribution_validation_fields.php
- PlanningSchemaTest.php
- RoleChangePolicy
- 2026_12_05_250000_025_users_must_change_password.php
- {closure#1}
- AdminChangeNotification
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- RevokeAllTokensTest

## God Nodes (most connected - your core abstractions)
1. `User` - 147 edges
2. `Icon()` - 51 edges
3. `CrewPiiMigrationTest` - 46 edges
4. `RoleChangeService` - 41 edges
5. `RequestDataMigrationTest` - 40 edges
6. `ConstraintEngineTest` - 40 edges
7. `RoleChangeRequest` - 39 edges
8. `DistributionRequest` - 38 edges
9. `RoleTablesSchemaTest` - 38 edges
10. `api()` - 38 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --calls--> `Location`  [INFERRED]
  backend/app/Domain/Locations/Services/LocationMigrationTool.php → backend/app/Domain/Locations/Models/Location.php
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

## Communities (179 total, 78 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.09
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.11
Nodes (20): UserAdminPolicy, CargoCompatibilityRulePolicy, User, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+12 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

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
Cohesion: 0.19
Nodes (4): TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest

### Community 13 - "Illuminate\Support\Facades\DB"
Cohesion: 0.07
Nodes (3): RevokeAllTokens, CloseSetupMode, {closure#1}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (8): {closure#1}(), PasswordNotContainingEmail, SelectableLocation, {closure#11}(), {closure#15}(), {closure#19}(), {closure#20}(), {closure#2}()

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
Nodes (11): TripJob, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, DistributionRequest, RequestApproval (+3 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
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
Nodes (9): {closure#2}(), {closure#25}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+20 more)

### Community 48 - "Illuminate\Routing\Controller"
Cohesion: 0.05
Nodes (16): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+8 more)

### Community 50 - ".userWith"
Cohesion: 0.05
Nodes (10): SetupMode, TokenIssuer, AdminListsTest, AdminTestCase, Apr0012Test, ChangePasswordTest, ConfirmRevalidationTest, RoleAdminTest (+2 more)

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
Cohesion: 0.12
Nodes (23): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+15 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.13
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (17): AuditLog, AuditLogger, PendingCredential, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection (+9 more)

### Community 62 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 63 - "Tests\TestCase"
Cohesion: 0.08
Nodes (6): FleetPolicy, {closure#1}(), Role, {closure#1}(), DmsSeeder, RealLoginTest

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

### Community 73 - "App\Domain\Locations\Models\Location"
Cohesion: 0.12
Nodes (3): {closure#1}(), {closure#5}(), {closure#6}()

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
Cohesion: 0.08
Nodes (8): {closure#2}(), CrewMemberRequest, VehicleRequest, StorePlanChangeRequest, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.12
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.10
Nodes (11): {closure#8}(), {closure#9}(), VehicleAvailability, ConstraintViolation, {closure#2}(), {closure#3}(), {closure#4}(), PlanConstraintChecker (+3 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.09
Nodes (4): {closure#3}(), CrewPii, CrewPiiMigrationTest, CrewPiiPgTest

### Community 95 - "RoleChangeService"
Cohesion: 0.23
Nodes (5): {closure#1}(), ExpireRoleChanges, {closure#1}(), {closure#2}(), RoleChangeService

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
Cohesion: 0.09
Nodes (16): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+8 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.05
Nodes (21): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#6}(), {closure#7}() (+13 more)

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (11): FieldEventReview, CrewMemberFactory, DistributionPlanFactory, DistributionRequestFactory, FieldAssistSessionFactory, FieldDeviceFactory, FieldEventReviewFactory, RoleChangeRequestFactory (+3 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "UserAdminController.php"
Cohesion: 0.10
Nodes (7): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, AdminNotifier, UserAdminService

### Community 118 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.15
Nodes (9): report(), up(), audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+1 more)

### Community 121 - "CrewMember"
Cohesion: 0.11
Nodes (4): CrewLeave, CrewMember, TripCrew, CrewLeaveFactory

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.08
Nodes (3): ChangeNotApplicable, {closure#5}(), {closure#6}()

### Community 124 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.09
Nodes (10): {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), PlanLifecycle (+2 more)

### Community 125 - "CargoClass"
Cohesion: 0.15
Nodes (7): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, StoreDistributionRequest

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
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 131 - "RbacSeeder.php"
Cohesion: 0.15
Nodes (5): PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder

### Community 132 - "Illuminate\Console\Command"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 134 - "UserAdminService.php"
Cohesion: 0.18
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 136 - "Vehicle"
Cohesion: 0.07
Nodes (7): Vehicle, Department, Trip, ChecklistItem, {closure#2}(), {closure#4}(), TripFactory

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "self"
Cohesion: 0.18
Nodes (3): AdminProblem, {closure#7}(), {closure#1}()

### Community 139 - ".record"
Cohesion: 0.34
Nodes (3): {closure#3}(), {closure#6}(), {closure#6}()

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 145 - "CrewMemberController.php"
Cohesion: 0.10
Nodes (7): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, LocationMigrationController, {closure#1}(), LocationMigrationTool

### Community 146 - ".hasPermission"
Cohesion: 0.11
Nodes (4): LocationPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, GET /()

### Community 147 - "ErpSchemaTest"
Cohesion: 0.17
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 149 - "FieldUpload"
Cohesion: 0.11
Nodes (4): FieldUpload, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.07
Nodes (7): AppSetting, VehicleAttachment, DataMigrationLog, Location, AppSettingFactory, DataMigrationLogFactory, VehicleAttachmentFactory

### Community 156 - "api.php"
Cohesion: 0.08
Nodes (6): EnforcePasswordChange, RequireTokenAbility, {closure#1}(), {closure#2}(), {closure#3}(), GET /request-types()

### Community 158 - "PlanLifecycle.php"
Cohesion: 0.07
Nodes (11): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), {closure#10}(), {closure#11}(), {closure#3}(), {closure#7}() (+3 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 160 - "PlanChangeRequest.php"
Cohesion: 0.18
Nodes (5): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest

### Community 161 - "App\Models\User"
Cohesion: 0.09
Nodes (6): FieldEventDiscard, TripAssignmentHistory, FieldEventDiscardFactory, TripAssignmentHistoryFactory, {closure#1}(), {closure#43}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 171 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 172 - "PlanningSchemaTest.php"
Cohesion: 0.07
Nodes (12): CrewRole, Crew, Driver, Helper, VehicleOwnership, Own, Rental, Vendor (+4 more)

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Active` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1197 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **78 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `UserAdminService.php`, `Vehicle`, `Illuminate\Support\Facades\DB`, `RequestListQuery.php`, `.hasPermission`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `MultiRoleSodTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `PlanLifecycle.php`, `DistributionPlanPolicy`, `RoleChangeService.php`, `DistributionValidationTest`, `RbacCatalogueTest.php`, `RoleTablesSchemaTest.php`, `RoleChangePolicy`, `FleetApiTest`, `AdminChangeNotification`, `.userWith`, `AppServiceProvider.php`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Model`, `FieldEvent`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `PlanningAuthorizationTest`, `App\Domain\Planning\Models\Shipment`, `PlanStateTransitionMatrixTest`, `UserAdminController.php`, `PlanChangeTest`, `PlanningRbacMatrixTest`, `User.php`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `CrewPiiMigrationTest` connect `CrewPiiMigrationTest` to `CrewPiiMigrationTest.php`, `Tests\TestCase`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
- **Why does `DistributionValidationTest` connect `DistributionValidationTest` to `User`, `Tests\TestCase`?**
  _High betweenness centrality (0.026) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._