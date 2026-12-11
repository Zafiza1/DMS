# Graph Report - dms-t051  (2026-12-11)

## Corpus Check
- 219 files · ~229,428 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 2026 nodes · 4999 edges · 115 communities (64 shown, 51 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 90 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `9c336ad7`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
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
- PlanLifecycle.php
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
- Illuminate\Database\Eloquent\Factories\HasFactory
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
- Icon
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
- backend-pgsql
- secrets
- App\Domain\Planning\Models\Trip
- {closure#2}
- RequestQueueTest
- PlanChangeController
- PlanChangeApplier
- LocationsSchemaTest
- TokenMigrationGuardTest
- TripStatus
- api.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- App\Domain\Fleet\Models\CrewMember
- Queue.jsx
- StopRole
- PlanBuilder
- FleetMasterDataTest.php
- ConstraintEngineTest.php
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- DmsSeeder.php
- PlanStateTransitionMatrixTest
- FleetMasterDataTest
- PlanBuilder.php
- PlanningRbacMatrixTest
- CargoRuleHseGateTest
- Trip
- RevokeAllTokensTest
- LocationType
- 2026_12_03_050200_create_audit_outbox_tables.php
- .store
- Illuminate\Support\Facades\DB

## God Nodes (most connected - your core abstractions)
1. `Icon()` - 51 edges
2. `ConstraintEngineTest` - 40 edges
3. `api()` - 38 edges
4. `DistributionRequest` - 34 edges
5. `DistributionPlan` - 33 edges
6. `Alert()` - 33 edges
7. `DistributionValidationTest` - 31 edges
8. `useAuth()` - 30 edges
9. `PlanLifecycleTest` - 28 edges
10. `Builder()` - 28 edges

## Surprising Connections (you probably didn't know these)
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `{closure#4}()` --references_constant--> `VehicleStatus`  [EXTRACTED]
  backend/app/Domain/Fleet/Http/Controllers/VehicleController.php → backend/app/Domain/Fleet/Enums/VehicleStatus.php
- `{closure#3}()` --references_constant--> `DistributionPlan`  [EXTRACTED]
  backend/tests/Feature/PlanningAuthorizationTest.php → backend/app/Domain/Planning/Models/DistributionPlan.php
- `{closure#8}()` --references_constant--> `DistributionPlan`  [EXTRACTED]
  backend/tests/Feature/PlanningAuthorizationTest.php → backend/app/Domain/Planning/Models/DistributionPlan.php

## Import Cycles
- None detected.

## Communities (115 total, 51 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (11): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}() (+3 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "App\Models\User"
Cohesion: 0.10
Nodes (20): {closure#1}(), DistributionPlanPolicy, DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+12 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.13
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "DistributionRequest"
Cohesion: 0.12
Nodes (4): {closure#2}(), DistributionRequest, {closure#3}(), DistributionRequestFactory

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
Cohesion: 0.09
Nodes (4): {closure#15}(), {closure#19}(), {closure#20}(), RequestListQuery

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

### Community 21 - "LocationsSchemaPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), TokenLifetimePgTest, TokenMigrationGuardPgTest

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (7): VehicleResource, AuthController, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (34): ConstraintPanel(), ViolationList(), readableErrors(), toIso(), toLocalInput(), Badge(), StatusBadge(), changeStatus() (+26 more)

### Community 39 - "PlanLifecycle.php"
Cohesion: 0.17
Nodes (6): {closure#10}(), {closure#11}(), {closure#13}(), {closure#3}(), {closure#7}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 41 - "Location"
Cohesion: 0.10
Nodes (6): LocationSource, Master, Migration, RequestForm, Location, LocationFactory

### Community 43 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.17
Nodes (4): {closure#8}(), {closure#1}(), DistributionRequestController, DistributionRequestResource

### Community 44 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+25 more)

### Community 48 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.21
Nodes (6): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), PlanLifecycle, PlanSnapshot

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 55 - "PlanRequest.php"
Cohesion: 0.07
Nodes (15): {closure#1}(), {closure#2}(), CrewMemberRequest, VehicleRequest, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest (+7 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.14
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.08
Nodes (10): AuditLog, AuditLogger, Department, Permission, Role, RequestAttachment, RequestItem, RequestLocation (+2 more)

### Community 62 - "CrewMemberController.php"
Cohesion: 0.14
Nodes (6): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, CargoCompatibilityRuleController, {closure#1}()

### Community 66 - "VehicleAvailability"
Cohesion: 0.18
Nodes (5): {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), VehicleController

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.20
Nodes (34): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+26 more)

### Community 70 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.08
Nodes (13): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+5 more)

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
Cohesion: 0.12
Nodes (24): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+16 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.20
Nodes (5): PlanChangeDecided, PlanChangeRequested, {closure#3}(), {closure#4}(), PlanChangeRequestPolicy

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.07
Nodes (17): {closure#8}(), {closure#9}(), {closure#2}(), {closure#7}(), VehicleAvailability, ConstraintViolation, {closure#1}(), {closure#10}() (+9 more)

### Community 86 - "{closure#2}"
Cohesion: 0.15
Nodes (9): {closure#1}(), {closure#2}(), {closure#5}(), PlanChangeService, PlanChangeStatus, Approved, Cancelled, Pending (+1 more)

### Community 94 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 96 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.09
Nodes (8): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest, TripJob, TripStop, RequestApproval

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (32): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, LOCATION_ROLES, pick(), PLAN_STATUS (+24 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 101 - "PlanBuilder"
Cohesion: 0.30
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilder

### Community 102 - "FleetMasterDataTest.php"
Cohesion: 0.08
Nodes (13): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+5 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.05
Nodes (19): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#10}() (+11 more)

### Community 124 - "Trip"
Cohesion: 0.10
Nodes (4): Vehicle, Trip, TripFactory, VehicleFactory

### Community 127 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 130 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **110 isolated node(s):** `Assigned`, `Available`, `Downtime`, `Maintenance`, `Retired` (+105 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 604 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **51 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `DistributionValidationTest` connect `DistributionValidationTest` to `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **What connects `Assigned`, `Available`, `Downtime` to the rest of the system?**
  _110 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `PlanChangeTest` connect `PlanChangeTest` to `App\Models\User`, `Tests\TestCase`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `ConstraintEngineTest` connect `ConstraintEngineTest` to `App\Domain\Planning\Models\DistributionPlan`, `Tests\TestCase`, `ConstraintEngineTest.php`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._