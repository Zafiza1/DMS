# Graph Report - dms-t042  (2026-12-12)

## Corpus Check
- 270 files · ~276,811 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 2766 nodes · 6541 edges · 144 communities (80 shown, 64 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 96 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `b70b6bac`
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
- App\Models\User
- RequestIntakeSchemaTest.php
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
- Location
- TestCase
- Illuminate\Support\Facades\Schema
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- App\Domain\Planning\Models\DistributionPlan
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- Shift
- RequestDataMigrationTest
- RequestQueueQaTest
- PlanChangeTest
- PlanChangeApplier
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- CrewMemberController.php
- Tests\TestCase
- PlanChangeApplier.php
- LocationMigrationTest
- VehicleAvailability
- pg.sh
- Icon
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- CrewMember
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- StorePlanChangeRequest.php
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- Illuminate\Support\Collection
- FleetDetailSchemaTest
- CrewMemberRequest.php
- RequestQueueTest
- FleetDetailSchemaPgTest.php
- RequestIntakePgTest.php
- LocationsSchemaTest
- RoleTablesSchemaTest
- App\Domain\Fleet\Models\Vehicle
- TokenMigrationGuardTest
- Illuminate\Database\Eloquent\Relations\HasMany
- api.php
- Illuminate\Database\Eloquent\Factories\Factory
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- 2026_12_05_140000_014_request_intake_columns.php
- Illuminate\Http\JsonResponse
- DataMigrationLog
- Illuminate\Database\Eloquent\Builder
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- Illuminate\Support\Facades\DB
- PlanStateTransitionMatrixTest
- TripReadinessWarning
- Illuminate\Foundation\Http\FormRequest
- CrewRoleReportTest.php
- FleetMasterDataTest
- PlanRequest.php
- ConstraintViolation
- PlanningRbacMatrixTest
- CargoClass
- CargoRuleHseGateTest
- VehicleAttachment
- .record
- RoleChangeRequest
- Illuminate\Http\Request
- VehicleBlockMigrationTest
- VehicleAttachmentKind
- RevokeAllTokensTest
- static
- AppSetting
- 2026_12_05_190000_019_create_role_tables.php
- CodeSequence.php
- PlanChangeController
- DowntimePermissionTest
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- 2026_12_05_130000_013_locations_from_request_stops.php
- MultiRoleSodTest
- .rcr
- TripStatus
- ViolationCode.php
- 2026_12_04_100000_create_fleet_tables.php
- Illuminate\Support\Facades\DB
- TokenUuidMorphTest
- TokenMigrationGuardPgTest
- VehicleOwnership

## God Nodes (most connected - your core abstractions)
1. `User` - 116 edges
2. `Icon()` - 51 edges
3. `RequestDataMigrationTest` - 40 edges
4. `ConstraintEngineTest` - 40 edges
5. `RoleTablesSchemaTest` - 38 edges
6. `api()` - 38 edges
7. `DistributionRequest` - 33 edges
8. `Alert()` - 33 edges
9. `DistributionPlan` - 32 edges
10. `Role` - 32 edges

## Surprising Connections (you probably didn't know these)
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `PlanBuilderApiTest` --references--> `User`  [EXTRACTED]
  backend/tests/Feature/PlanBuilderApiTest.php → backend/app/Models/User.php
- `PlanStateTransitionMatrixTest` --references--> `User`  [EXTRACTED]
  backend/tests/Feature/PlanStateTransitionMatrixTest.php → backend/app/Models/User.php
- `PlanChangeController` --references--> `PlanChangeService`  [EXTRACTED]
  backend/app/Domain/Planning/Changes/Http/PlanChangeController.php → backend/app/Domain/Planning/Changes/PlanChangeService.php

## Import Cycles
- None detected.

## Communities (144 total, 64 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}() (+2 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.08
Nodes (22): CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User, {closure#1}(), {closure#10}(), {closure#11}() (+14 more)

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

### Community 21 - "App\Models\User"
Cohesion: 0.09
Nodes (6): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanVersion, DistributionPlanFactory

### Community 22 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.11
Nodes (7): VehicleResource, CargoCompatibilityRuleResource, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (34): ConstraintPanel(), ViolationList(), readableErrors(), toIso(), toLocalInput(), Badge(), StatusBadge(), changeStatus() (+26 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.06
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 41 - "Location"
Cohesion: 0.07
Nodes (13): LocationSource, Master, Migration, RequestForm, LocationType, Customer, Other, ProjectSite (+5 more)

### Community 44 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.13
Nodes (4): {closure#1}(), LocationsSchemaPgTest, TokenLifetimePgTest, {closure#1}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+25 more)

### Community 48 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#9}() (+2 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 55 - "RequestDataMigrationTest"
Cohesion: 0.06
Nodes (22): {closure#1}(), Migration013Rollback, {closure#1}(), Migration015Rollback, RevokeAllTokens, OperatorIdentity, applyChunk(), candidates() (+14 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.13
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.07
Nodes (12): AuditLog, AuditLogger, Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, CargoCompatibilityRule (+4 more)

### Community 62 - "CrewMemberController.php"
Cohesion: 0.10
Nodes (6): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, CargoCompatibilityRuleController, {closure#1}()

### Community 63 - "Tests\TestCase"
Cohesion: 0.09
Nodes (3): FleetPolicy, DmsSeeder, RealLoginTest

### Community 64 - "PlanChangeApplier.php"
Cohesion: 0.14
Nodes (5): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}()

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

### Community 73 - "CrewMember"
Cohesion: 0.12
Nodes (6): CrewRole, Crew, Driver, Helper, CrewMember, TripCrew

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
Cohesion: 0.17
Nodes (5): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, {closure#1}()

### Community 86 - "CrewMemberRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), CrewMemberRequest, {closure#15}()

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.08
Nodes (7): report(), up(), {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "RequestIntakePgTest.php"
Cohesion: 0.07
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 92 - "App\Domain\Fleet\Models\Vehicle"
Cohesion: 0.09
Nodes (8): {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}()

### Community 94 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (4): Vehicle, RoleMigrationBatch, Trip, RoleMigrationBatchFactory

### Community 96 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.07
Nodes (6): CrewLeave, CrewLeaveFactory, CrewMemberFactory, DistributionRequestFactory, TripFactory, VehicleFactory

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.10
Nodes (10): ChangeNotApplicable, {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+2 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (32): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, LOCATION_ROLES, pick(), PLAN_STATUS (+24 more)

### Community 99 - "StopRole"
Cohesion: 0.15
Nodes (7): StopRole, Delivery, Depot, Pickup, Return, ServicePoint, TripStop

### Community 100 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.04
Nodes (22): {closure#1}(), {closure#8}(), {closure#7}(), {closure#10}(), {closure#5}(), {closure#7}(), {closure#8}(), {closure#9}() (+14 more)

### Community 107 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (11): RetiredRoles, Role, PermissionCatalogue, {closure#1}(), {closure#2}(), {closure#3}(), DatabaseSeeder, FleetSeeder (+3 more)

### Community 109 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 113 - "PlanRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 114 - "ConstraintViolation"
Cohesion: 0.24
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 117 - "CargoClass"
Cohesion: 0.20
Nodes (6): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas

### Community 120 - ".record"
Cohesion: 0.14
Nodes (13): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+5 more)

### Community 122 - "Illuminate\Http\Request"
Cohesion: 0.13
Nodes (4): {closure#1}(), {closure#2}(), DistributionRequestController, RequestService

### Community 124 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 135 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.07
Nodes (8): PlanChangeRequest, Shipment, TripJob, DistributionRequest, RequestApproval, RequestAttachment, {closure#4}(), ShipmentFactory

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.15
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 148 - "TokenUuidMorphTest"
Cohesion: 0.25
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 151 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

## Knowledge Gaps
- **123 isolated node(s):** `Active`, `Cancelled`, `Draft`, `PendingApproval`, `Superseded` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 858 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **64 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `MultiRoleSodTest`, `RequestListQuery.php`, `DistributionValidationTest`, `FleetApiTest`, `PlanChangeTest`, `RequestQueueQaTest`, `PlanChangeTest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Builder`, `App\Domain\Planning\Models\Shipment`, `Illuminate\Support\Facades\DB`, `PlanStateTransitionMatrixTest`, `PlanningRbacMatrixTest`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **What connects `Active`, `Cancelled`, `Draft` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `RequestDataMigrationTest` connect `RequestDataMigrationTest` to `Tests\TestCase`?**
  _High betweenness centrality (0.030) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07692307692307693 - nodes in this community are weakly interconnected._
- **Why does `PlanChangeTest` connect `PlanChangeTest` to `User`, `Tests\TestCase`?**
  _High betweenness centrality (0.018) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._