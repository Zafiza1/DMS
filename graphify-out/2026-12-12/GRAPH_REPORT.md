# Graph Report - dms-t044  (2026-12-12)

## Corpus Check
- 279 files · ~267,738 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 2793 nodes · 6495 edges · 160 communities (92 shown, 68 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 94 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a3037823`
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
- .hasPermission
- PlanResource.php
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
- App\Models\User
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- Illuminate\Database\Eloquent\Factories\Factory
- Illuminate\Validation\Rule
- RequestQueueQaTest
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- CrewMemberController.php
- Tests\TestCase
- LocationsSchemaPgTest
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
- PlanConstraintChecker.php
- TokenMigrationGuardTest
- Vehicle
- api.php
- DistributionRequest
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- VehicleAvailability.php
- DistributionRequestController.php
- Illuminate\Database\Eloquent\Factories\HasFactory
- DistributionPlanPolicy
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- Illuminate\Support\Facades\DB
- PlanStateTransitionMatrixTest
- TripReadinessWarning
- VehicleAttachment
- ConstraintViolation
- FleetMasterDataTest
- App\Domain\Requests\Models\DistributionRequest
- 2026_12_03_050100_create_distribution_requests_tables.php
- PlanningRbacMatrixTest
- App\Domain\Planning\Models\CargoCompatibilityRule
- CargoRuleHseGateTest
- VehicleAttachmentKind
- .record
- RoleChangeRequest
- 2026_12_04_000000_add_distribution_validation_fields.php
- VehicleBlockMigrationTest
- RoleMigrationBatch
- RevokeAllTokensTest
- FieldDevice
- LocationType
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- App\Domain\Fleet\Models\Vehicle
- static
- DowntimePermissionTest
- Illuminate\Http\JsonResponse
- User.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- 2026_12_03_050200_create_audit_outbox_tables.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- MultiRoleSodTest
- .rcr
- VehicleAvailability
- TripStatus
- CodeSequence.php
- ViolationCode.php
- FieldUpload
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_04_100000_create_fleet_tables.php
- RuntimeException
- FieldTablesPgTest
- TripAssignmentHistory
- TokenMigrationGuardPgTest
- VehicleOwnership
- PlanRequest
- 2026_12_05_180000_018b_create_field_tables.php
- CrewLeave
- ApprovalAction
- PrivilegedRolesConfigTest
- VehicleBlockOrigin

## God Nodes (most connected - your core abstractions)
1. `User` - 119 edges
2. `Icon()` - 51 edges
3. `ConstraintEngineTest` - 40 edges
4. `RoleTablesSchemaTest` - 38 edges
5. `api()` - 38 edges
6. `Role` - 33 edges
7. `Alert()` - 33 edges
8. `DistributionPlan` - 32 edges
9. `DistributionValidationTest` - 31 edges
10. `FieldTablesSchemaTest` - 30 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `{closure#3}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `{closure#32}()` --calls--> `FieldAssistSession`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldAssistSession.php

## Import Cycles
- None detected.

## Communities (160 total, 68 thin omitted)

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
Cohesion: 0.15
Nodes (18): User, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.15
Nodes (11): RequestStatus, Cancelled, Closed, InProgress, InReview, Planned, Reconciliation, Rejected (+3 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.16
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.10
Nodes (3): PermissionCatalogue, {closure#1}(), RbacCatalogueTest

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
Cohesion: 0.10
Nodes (8): TokenIssuer, TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (5): {closure#11}(), {closure#15}(), {closure#19}(), {closure#20}(), RequestListQuery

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

### Community 21 - ".hasPermission"
Cohesion: 0.18
Nodes (3): PlanChangeRequestPolicy, DistributionRequestPolicy, GET /()

### Community 22 - "PlanResource.php"
Cohesion: 0.18
Nodes (3): {closure#5}(), {closure#7}(), {closure#9}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (8): VehicleResource, PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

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
Cohesion: 0.10
Nodes (6): LocationSource, Master, Migration, RequestForm, Location, LocationFactory

### Community 44 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.05
Nodes (5): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens, TokenLifetimePgTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.13
Nodes (20): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+12 more)

### Community 48 - "App\Models\User"
Cohesion: 0.10
Nodes (11): {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#9}() (+3 more)

### Community 50 - "PlanChangeTest"
Cohesion: 0.07
Nodes (3): DistributionRequestTest, PlanChangeTest, PlanningAuthorizationTest

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.08
Nodes (5): AppSetting, AppSettingFactory, DistributionPlanFactory, FieldEventFactory, VehicleFactory

### Community 55 - "Illuminate\Validation\Rule"
Cohesion: 0.17
Nodes (7): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, StoreDistributionRequest

### Community 59 - "DistributionPlan"
Cohesion: 0.17
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.05
Nodes (14): AuditLog, AuditLogger, Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, CargoCompatibilityRule (+6 more)

### Community 62 - "CrewMemberController.php"
Cohesion: 0.13
Nodes (6): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, CargoCompatibilityRuleController, {closure#1}()

### Community 63 - "Tests\TestCase"
Cohesion: 0.07
Nodes (4): Role, {closure#1}(), DmsSeeder, RealLoginTest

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

### Community 73 - "CrewMember"
Cohesion: 0.09
Nodes (7): CrewRole, Crew, Driver, Helper, CrewMember, TripCrew, CrewMemberFactory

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
Cohesion: 0.11
Nodes (6): VehicleBlockType, Downtime, Maintenance, {closure#1}(), VehicleBlock, VehicleBlockFactory

### Community 80 - "PlanRequest.php"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), CrewMemberRequest, VehicleRequest

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.12
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.05
Nodes (8): report(), up(), CrewRoleReportTest, {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "PlanConstraintChecker.php"
Cohesion: 0.13
Nodes (8): {closure#8}(), {closure#9}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#3}(), {closure#2}()

### Community 94 - "Vehicle"
Cohesion: 0.07
Nodes (6): FieldAssistSession, Vehicle, Trip, FieldAssistSessionFactory, TripFactory, {closure#32}()

### Community 96 - "DistributionRequest"
Cohesion: 0.09
Nodes (6): Shipment, {closure#2}(), DistributionRequest, {closure#3}(), DistributionRequestFactory, ShipmentFactory

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (32): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, LOCATION_ROLES, pick(), PLAN_STATUS (+24 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 100 - "VehicleAvailability.php"
Cohesion: 0.22
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 102 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.10
Nodes (4): Shift, DataMigrationLog, DataMigrationLogFactory, ShiftFactory

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.06
Nodes (15): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#8}() (+7 more)

### Community 107 - "Illuminate\Support\Facades\DB"
Cohesion: 0.11
Nodes (5): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder, RbacLists

### Community 109 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 111 - "ConstraintViolation"
Cohesion: 0.24
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 113 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.08
Nodes (7): {closure#4}(), {closure#10}(), {closure#11}(), {closure#7}(), {closure#8}(), {closure#1}(), RequestService

### Community 114 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 119 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 120 - ".record"
Cohesion: 0.10
Nodes (14): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+6 more)

### Community 122 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 126 - "FieldDevice"
Cohesion: 0.11
Nodes (4): FieldDevice, FieldEventReview, FieldDeviceFactory, FieldEventReviewFactory

### Community 127 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 135 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (11): FieldEvent, FieldEventDiscard, PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest, TripJob (+3 more)

### Community 136 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.15
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 144 - "FieldUpload"
Cohesion: 0.13
Nodes (3): FieldUpload, {closure#10}(), FieldUploadFactory

### Community 145 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 149 - "TripAssignmentHistory"
Cohesion: 0.18
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#33}()

### Community 151 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 153 - "PlanRequest"
Cohesion: 0.31
Nodes (3): {closure#1}(), {closure#2}(), PlanRequest

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 156 - "ApprovalAction"
Cohesion: 0.29
Nodes (6): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate

### Community 159 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

## Knowledge Gaps
- **123 isolated node(s):** `Active`, `Cancelled`, `Draft`, `PendingApproval`, `Superseded` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 922 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **68 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `App\Domain\Fleet\Models\Vehicle`, `User.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `MultiRoleSodTest`, `RequestListQuery.php`, `.hasPermission`, `DistributionValidationTest`, `FleetApiTest`, `PlanChangeTest`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `DistributionPlanPolicy`, `App\Domain\Planning\Models\Shipment`, `Illuminate\Support\Facades\DB`, `PlanStateTransitionMatrixTest`, `App\Domain\Requests\Models\DistributionRequest`, `PlanningRbacMatrixTest`, `App\Domain\Planning\Models\CargoCompatibilityRule`, `.record`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **What connects `Active`, `Cancelled`, `Draft` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `FieldTablesSchemaTest` connect `FieldTablesSchemaTest` to `FieldTablesSchemaTest.php`, `FieldDevice`, `Tests\TestCase`?**
  _High betweenness centrality (0.024) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.10526315789473684 - nodes in this community are weakly interconnected._
- **Why does `RoleTablesSchemaTest` connect `RoleTablesSchemaTest` to `RoleChangeRequest`, `RoleTablesSchemaTest.php`, `.rcr`, `Tests\TestCase`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._