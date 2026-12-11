# Graph Report - dms-t045  (2026-12-11)

## Corpus Check
- 229 files · ~233,280 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 2164 nodes · 5271 edges · 128 communities (74 shown, 54 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 90 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `b254210a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- backend/package.json
- api
- App\Models\User
- RequestStatus
- PgHarnessTest.php
- DistributionRequest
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
- LocationsSchemaPgTest.php
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- DistributionValidationTest
- PlanDetail.jsx
- RoleTablesSchemaTest.php
- with
- Location
- TestCase
- App\Domain\Requests\Models\DistributionRequest
- TokenUuidMorphTest.php
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- App\Domain\Planning\Models\DistributionPlan
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- ui.jsx
- PlanRequest.php
- RequestQueueQaTest
- PlanChangeTest
- LocationsSchemaTest.php
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- PlanVersion
- CrewMemberController.php
- Tests\TestCase
- LocationsSchemaPgTest
- UserFactory
- VehicleAvailability
- pg.sh
- App.jsx
- PlanLifecycleTest
- Illuminate\Database\Eloquent\Factories\Factory
- PlanChangeQaTest
- run.sh
- CrewMember
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- App\Domain\Planning\Models\PlanChangeRequest
- RoleTablesPgTest.php
- backend-pgsql
- secrets
- RoleMigrationBatch
- App\Domain\Planning\Models\Trip
- frontend/package.json
- RoleChangeRequest
- RequestQueueTest
- 2026_12_05_190000_019_create_role_tables.php
- PlanChangeApplier
- LocationsSchemaTest
- User
- VehicleAvailability.php
- TokenMigrationGuardTest
- TripStatus
- api.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- App\Domain\Fleet\Models\Vehicle
- Queue.jsx
- StopRole
- ShipmentStatus
- 2026_12_04_000000_add_distribution_validation_fields.php
- FleetMasterDataTest.php
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- DmsSeeder.php
- PlanStateTransitionMatrixTest
- DistributionRequestFactory.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- 0001_01_01_000000_create_users_table.php
- FleetMasterDataTest
- PlanBuilder.php
- 0001_01_01_000002_create_jobs_table.php
- PlanningRbacMatrixTest
- backend/vite.config.js
- TokenMigrationGuardPgTest
- dependencies
- 0001_01_01_000001_create_cache_table.php
- scripts
- scripts
- Trip
- RevokeAllTokensTest
- LocationType
- 2026_12_03_050200_create_audit_outbox_tables.php
- RevokeAllTokens.php

## God Nodes (most connected - your core abstractions)
1. `Icon()` - 51 edges
2. `ConstraintEngineTest` - 40 edges
3. `api()` - 38 edges
4. `DistributionRequest` - 34 edges
5. `RoleTablesSchemaTest` - 33 edges
6. `DistributionPlan` - 33 edges
7. `Alert()` - 33 edges
8. `DistributionValidationTest` - 31 edges
9. `useAuth()` - 30 edges
10. `PlanLifecycleTest` - 28 edges

## Surprising Connections (you probably didn't know these)
- `FleetCrew()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetCrew.jsx → frontend/src/pages/FleetModel.js
- `FleetVehicleForm()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetVehicleForm.jsx → frontend/src/pages/FleetModel.js
- `FleetVehicles()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetVehicles.jsx → frontend/src/pages/FleetModel.js
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json

## Import Cycles
- None detected.

## Communities (128 total, 54 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.12
Nodes (45): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+37 more)

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}()

### Community 3 - "backend/package.json"
Cohesion: 0.14
Nodes (17): devDependencies, concurrently@^10.0.3, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite, vite (+9 more)

### Community 4 - "api"
Cohesion: 0.13
Nodes (31): ICONS, PageHeader(), CARGO_CLASSES, vehicleStatus(), CrewEditor(), FleetCrewForm(), CREW_ROLES, fieldErrors() (+23 more)

### Community 5 - "App\Models\User"
Cohesion: 0.12
Nodes (19): CargoCompatibilityRulePolicy, DistributionPlanPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

### Community 8 - "DistributionRequest"
Cohesion: 0.11
Nodes (5): {closure#2}(), DistributionRequest, DistributionRequestPolicy, {closure#3}(), GET /()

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
Nodes (3): {closure#15}(), {closure#20}(), RequestListQuery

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

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (8): VehicleResource, PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (36): Icon(), ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE_LABEL, readableErrors(), toIso(), toLocalInput(), Badge() (+28 more)

### Community 39 - "RoleTablesSchemaTest.php"
Cohesion: 0.06
Nodes (8): {closure#2}(), {closure#25}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), RoleTablesSchemaTest

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 41 - "Location"
Cohesion: 0.10
Nodes (6): LocationSource, Master, Migration, RequestForm, Location, LocationFactory

### Community 43 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.12
Nodes (5): {closure#8}(), {closure#1}(), DistributionRequestController, {closure#11}(), DistributionRequestResource

### Community 44 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.14
Nodes (19): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 48 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+2 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "ui.jsx"
Cohesion: 0.10
Nodes (26): ALERTS, DOTS, KINDS, TONES, APPROVAL_ACTIONS, CHANGE_STATUS, DIRECTIONS, LOCATION_ROLES (+18 more)

### Community 55 - "PlanRequest.php"
Cohesion: 0.07
Nodes (15): {closure#1}(), {closure#2}(), CrewMemberRequest, VehicleRequest, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest (+7 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.14
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.08
Nodes (10): AuditLog, AuditLogger, Permission, Role, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, RequestItem (+2 more)

### Community 62 - "CrewMemberController.php"
Cohesion: 0.12
Nodes (6): {closure#4}(), CrewMemberController, CrewMemberResource, AuthController, CargoCompatibilityRuleController, {closure#1}()

### Community 63 - "Tests\TestCase"
Cohesion: 0.13
Nodes (3): CargoRuleHseGateTest, RealLoginTest, PgTestCase

### Community 66 - "VehicleAvailability"
Cohesion: 0.09
Nodes (13): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#3}(), {closure#4}() (+5 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "App.jsx"
Cohesion: 0.21
Nodes (25): App(), Home(), Protected(), useAuth(), Layout(), Alert(), Card(), EmptyState() (+17 more)

### Community 70 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.10
Nodes (5): DataMigrationLog, Shipment, DataMigrationLogFactory, DistributionPlanFactory, ShipmentFactory

### Community 73 - "CrewMember"
Cohesion: 0.11
Nodes (7): CrewRole, Crew, Driver, Helper, CrewMember, TripCrew, CrewMemberFactory

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.20
Nodes (11): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, GITHUB_TOKEN (+3 more)

### Community 76 - "api"
Cohesion: 0.30
Nodes (9): api(), getToken(), setToken(), AuthContext, AuthProvider(), queryClient, PLAN_STATUSES, react (+1 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.08
Nodes (16): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+8 more)

### Community 80 - "RoleTablesPgTest.php"
Cohesion: 0.13
Nodes (8): {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), RoleTablesPgTest

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.15
Nodes (8): {closure#8}(), {closure#9}(), ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning, {closure#1}()

### Community 85 - "frontend/package.json"
Cohesion: 0.17
Nodes (15): devDependencies, oxlint@^1.94.0, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, @vitejs/plugin-react@^6.3.0, vite, name (+7 more)

### Community 88 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 92 - "VehicleAvailability.php"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 94 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 96 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.07
Nodes (9): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest, TripJob, TripStop, RequestApproval (+1 more)

### Community 97 - "App\Domain\Fleet\Models\Vehicle"
Cohesion: 0.11
Nodes (5): FleetPolicy, VehicleAvailability, ViolationCode, {closure#1}(), {closure#2}()

### Community 98 - "Queue.jsx"
Cohesion: 0.24
Nodes (14): Pagination(), planStatus(), priority(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay() (+6 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 100 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 101 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 102 - "FleetMasterDataTest.php"
Cohesion: 0.09
Nodes (8): VehicleOwnership, Own, Rental, Vendor, Vehicle, CargoCompatibilityRule, VehicleFactory, FleetSeeder

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.04
Nodes (25): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}() (+17 more)

### Community 110 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 111 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 113 - "PlanBuilder.php"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), PlanBuilder, RequestService, CodeSequence

### Community 114 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 119 - "dependencies"
Cohesion: 0.33
Nodes (6): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, react-dom

### Community 121 - "scripts"
Cohesion: 0.40
Nodes (5): scripts, build, dev, lint, preview

### Community 122 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 127 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 130 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **110 isolated node(s):** `Own`, `Rental`, `Vendor`, `Assigned`, `Available` (+105 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 649 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `PlanningSchemaTest` connect `PlanningSchemaTest` to `App\Domain\Planning\Models\Shipment`, `Tests\TestCase`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **What connects `Own`, `Rental`, `Vendor` to the rest of the system?**
  _110 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11510204081632654 - nodes in this community are weakly interconnected._
- **Why does `RoleTablesSchemaTest` connect `RoleTablesSchemaTest.php` to `Tests\TestCase`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.11578947368421053 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `Illuminate\Database\Eloquent\Relations\BelongsTo`, `VehicleAvailability`, `DistributionValidationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `App\Domain\Identity\Models\Role`, `DistributionRequestFactory.php`, `RequestListQuery.php`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `PlanChangeTest`, `Trip`, `Tests\TestCase`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `backend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1437908496732026 - nodes in this community are weakly interconnected._