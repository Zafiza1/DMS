# Graph Report - dms-t051  (2026-12-11)

## Corpus Check
- 210 files · ~224,441 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 1938 nodes · 4836 edges · 126 communities (72 shown, 54 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 90 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `9142e52c`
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
- TokenUuidMorphTest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- composer.json
- require-dev
- scripts
- ui.jsx
- bootstrap/app.php
- RequestListQuery.php
- config
- RequestPriority
- .oxlintrc.json
- psr-4
- require
- AppServiceProvider.php
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- DistributionValidationTest
- PlanDetail.jsx
- App\Domain\Requests\Models\DistributionRequest
- with
- PlanVersion
- TestCase
- App\Domain\Requests\Models\DistributionRequest
- User
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- App\Domain\Planning\Models\DistributionPlan
- PlanningSchemaTest
- PlanChangeTest
- .userWithRole
- TokenIssuer
- PlanChangeRequest.php
- 2026_12_04_000000_add_distribution_validation_fields.php
- PlanRequest.php
- RequestQueueQaTest
- PlanChangeTest
- DistributionRequest
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CrewMemberController.php
- Tests\TestCase
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000002_create_jobs_table.php
- PlanRequest.php
- pg.sh
- App.jsx
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- CrewMember
- ci.yml
- env
- AuthContext.jsx
- postgres
- PlanGherkinGapsTest
- App\Domain\Planning\Models\PlanChangeRequest
- PlanGherkinGapsTest.php
- backend-pgsql
- secrets
- frontend/package.json
- App\Domain\Planning\Models\Trip
- CrewMemberRequest.php
- RequestService.php
- RequestQueueTest
- CargoCompatibilityRuleController.php
- 2026_12_03_050000_create_identity_tables.php
- Illuminate\Http\JsonResponse
- 2026_12_03_050100_create_distribution_requests_tables.php
- CargoClass
- TokenMigrationGuardTest
- TripStatus
- api.php
- Shipment
- App\Domain\Fleet\Models\CrewMember
- Queue.jsx
- StopRole
- RequestListQuery
- PlanBuilder
- VehicleStatus
- ConstraintEngineTest.php
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- App\Domain\Planning\Models\Shipment
- Illuminate\Support\Str
- PlanStateTransitionMatrixTest
- ApprovalAction
- UserFactory
- 2026_12_03_050200_create_audit_outbox_tables.php
- FleetMasterDataTest
- 0001_01_01_000001_create_cache_table.php
- PlanningRbacMatrixTest
- CargoRuleHseGateTest
- backend/vite.config.js
- dependencies
- scripts
- scripts
- RevokeAllTokens.php
- Vehicle
- RevokeAllTokensTest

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

## Communities (126 total, 54 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.12
Nodes (45): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+37 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "backend/package.json"
Cohesion: 0.14
Nodes (17): devDependencies, concurrently@^10.0.3, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite, vite (+9 more)

### Community 4 - "api"
Cohesion: 0.13
Nodes (31): ICONS, PageHeader(), CARGO_CLASSES, vehicleStatus(), CrewEditor(), FleetCrewForm(), CREW_ROLES, fieldErrors() (+23 more)

### Community 5 - "App\Models\User"
Cohesion: 0.08
Nodes (22): CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, GET /(), {closure#1}(), {closure#10}(), {closure#11}() (+14 more)

### Community 6 - "RequestStatus"
Cohesion: 0.15
Nodes (11): RequestStatus, Cancelled, Closed, InProgress, InReview, Planned, Reconciliation, Rejected (+3 more)

### Community 7 - "TokenUuidMorphTest.php"
Cohesion: 0.07
Nodes (9): PgHarnessTest, TokenLifetimePgTest, TokenMigrationGuardPgTest, {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest, PgRequirement (+1 more)

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 12 - "ui.jsx"
Cohesion: 0.10
Nodes (26): ALERTS, DOTS, KINDS, TONES, APPROVAL_ACTIONS, CHANGE_STATUS, DIRECTIONS, LOCATION_ROLES (+18 more)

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

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.11
Nodes (7): VehicleResource, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (36): Icon(), ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE_LABEL, readableErrors(), toIso(), toLocalInput(), Badge() (+28 more)

### Community 39 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.12
Nodes (6): {closure#10}(), {closure#11}(), {closure#13}(), {closure#3}(), {closure#7}(), {closure#11}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 43 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.18
Nodes (4): {closure#8}(), {closure#1}(), DistributionRequestController, DistributionRequestResource

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.25
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+3 more)

### Community 48 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.17
Nodes (7): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#9}(), PlanLifecycle, {closure#1}()

### Community 51 - ".userWithRole"
Cohesion: 0.24
Nodes (3): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest

### Community 53 - "PlanChangeRequest.php"
Cohesion: 0.33
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 54 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 58 - "DistributionRequest"
Cohesion: 0.12
Nodes (4): {closure#2}(), DistributionRequest, {closure#3}(), DistributionRequestFactory

### Community 59 - "DistributionPlan"
Cohesion: 0.14
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.11
Nodes (8): AuditLog, AuditLogger, Permission, Role, CargoCompatibilityRule, RequestItem, RequestLocation, RequestType

### Community 61 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.11
Nodes (5): PlanChangeRequest, TripCrew, TripJob, RequestApproval, RequestAttachment

### Community 62 - "CrewMemberController.php"
Cohesion: 0.21
Nodes (4): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource

### Community 64 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 65 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 66 - "PlanRequest.php"
Cohesion: 0.17
Nodes (3): VehicleRequest, {closure#2}(), {closure#4}()

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "App.jsx"
Cohesion: 0.21
Nodes (25): App(), Home(), Protected(), useAuth(), Layout(), Alert(), Card(), EmptyState() (+17 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 73 - "CrewMember"
Cohesion: 0.13
Nodes (6): CrewRole, Crew, Driver, Helper, CrewMember, CrewMemberFactory

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.20
Nodes (11): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, GITHUB_TOKEN (+3 more)

### Community 76 - "AuthContext.jsx"
Cohesion: 0.30
Nodes (9): api(), getToken(), setToken(), AuthContext, AuthProvider(), queryClient, PLAN_STATUSES, react (+1 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.06
Nodes (18): ChangeNotApplicable, PlanChangeDecided, PlanChangeRequested, StorePlanChangeRequest, PlanChangeApplier, {closure#1}(), {closure#2}(), {closure#3}() (+10 more)

### Community 80 - "PlanGherkinGapsTest.php"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#6}(), {closure#7}()

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "frontend/package.json"
Cohesion: 0.17
Nodes (15): devDependencies, oxlint@^1.94.0, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, @vitejs/plugin-react@^6.3.0, vite, name (+7 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.05
Nodes (22): {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), VehicleController, {closure#1}(), {closure#2}() (+14 more)

### Community 85 - "CrewMemberRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), CrewMemberRequest, {closure#15}()

### Community 88 - "CargoCompatibilityRuleController.php"
Cohesion: 0.18
Nodes (3): PlanChangeController, CargoCompatibilityRuleController, {closure#1}()

### Community 89 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 91 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 92 - "CargoClass"
Cohesion: 0.17
Nodes (7): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, StoreDistributionRequest

### Community 94 - "TripStatus"
Cohesion: 0.06
Nodes (28): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle, TripJobStatus (+20 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.24
Nodes (14): Pagination(), planStatus(), priority(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay() (+6 more)

### Community 99 - "StopRole"
Cohesion: 0.15
Nodes (7): StopRole, Delivery, Depot, Pickup, Return, ServicePoint, TripStop

### Community 101 - "PlanBuilder"
Cohesion: 0.20
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 102 - "VehicleStatus"
Cohesion: 0.18
Nodes (7): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}()

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "App\Domain\Planning\Models\Shipment"
Cohesion: 0.07
Nodes (16): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#10}() (+8 more)

### Community 107 - "Illuminate\Support\Str"
Cohesion: 0.11
Nodes (3): DatabaseSeeder, DmsSeeder, FleetSeeder

### Community 109 - "ApprovalAction"
Cohesion: 0.29
Nodes (6): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate

### Community 111 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 120 - "dependencies"
Cohesion: 0.33
Nodes (6): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, react-dom

### Community 121 - "scripts"
Cohesion: 0.40
Nodes (5): scripts, build, dev, lint, preview

### Community 122 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 124 - "Vehicle"
Cohesion: 0.10
Nodes (7): VehicleOwnership, Own, Rental, Vendor, Vehicle, DistributionPlanFactory, VehicleFactory

## Knowledge Gaps
- **101 isolated node(s):** `Assigned`, `Available`, `Downtime`, `Maintenance`, `Retired` (+96 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 559 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `PlanningSchemaTest` connect `PlanningSchemaTest` to `Tests\TestCase`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **What connects `Assigned`, `Available`, `Downtime` to the rest of the system?**
  _101 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11510204081632654 - nodes in this community are weakly interconnected._
- **Why does `RequestStatus` connect `RequestStatus` to `App\Domain\Planning\Models\DistributionPlan`, `RequestService.php`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `backend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1437908496732026 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `Shipment`, `RequestListQuery`, `App\Models\User`, `VehicleStatus`, `App\Domain\Requests\Models\DistributionRequest`, `DistributionValidationTest`, `User`, `PlanChangeTest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Tests\TestCase`?**
  _High betweenness centrality (0.018) - this node is a cross-community bridge._
- **Should `api` be split into smaller, more focused modules?**
  _Cohesion score 0.13090418353576247 - nodes in this community are weakly interconnected._