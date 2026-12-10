# Graph Report - DMS  (2026-12-08)

## Corpus Check
- 181 files · ~113,995 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 20, .example 1, .xml 1)

## Summary
- 1635 nodes · 3845 edges · 117 communities (71 shown, 46 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 85 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a597773f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- App\Models\User
- RequestStatus
- PlanningAuthorizationTest
- DmsSeeder.php
- composer.json
- require-dev
- scripts
- VehicleStatus
- bootstrap/app.php
- RequestListQuery.php
- config
- RequestPriority
- .oxlintrc.json
- psr-4
- require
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
- Illuminate\Database\Eloquent\Relations\BelongsTo
- TestCase
- App\Domain\Requests\Models\DistributionRequest
- User
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- CargoClass
- PlanningSchemaTest
- CrewMemberRequest.php
- TripJobStatus
- 2026_12_03_050000_create_identity_tables.php
- PlanChangeKind
- 2026_12_04_000000_add_distribution_validation_fields.php
- PlanRequest
- RequestQueueQaTest
- PlanChangeTest
- 2026_12_03_050100_create_distribution_requests_tables.php
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- DistributionRequest
- CrewMemberController.php
- ConstraintEngineTest.php
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- FleetMasterDataTest
- App.jsx
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- Illuminate\Database\Eloquent\Factories\Factory
- ci.yml
- env
- AuthContext.jsx
- postgres
- PlanVersion.php
- App\Domain\Planning\Models\PlanChangeRequest
- DistributionPlan
- frontend
- secrets
- .hasAnyRole
- Illuminate\Support\Collection
- VehicleAvailability
- .record
- RequestQueueTest
- on
- PlanBuilder.php
- PlanConstraintChecker.php
- StorePlanChangeRequest.php
- ConstraintViolation
- PlanChangeApplier
- TripStatus
- api.php
- App\Domain\Requests\Enums\CargoClass
- App\Domain\Fleet\Models\CrewMember
- Queue.jsx
- StopRole
- VehicleAvailability.php
- App\Domain\Planning\Models\DistributionPlan
- RequestListQuery
- CargoCompatibilityRuleController.php
- PlanResource.php
- PlanStatus
- PlanSnapshot.php
- PlanChangeApplier.php
- PlanningSchemaTest.php
- App\Domain\Planning\Models\CargoCompatibilityRule
- UserFactory
- Illuminate\Http\JsonResponse
- 0001_01_01_000001_create_cache_table.php
- VehicleAvailability
- ChangeNotApplicable

## God Nodes (most connected - your core abstractions)
1. `ConstraintEngineTest` - 40 edges
2. `api()` - 38 edges
3. `DistributionRequest` - 34 edges
4. `DistributionPlan` - 33 edges
5. `DistributionValidationTest` - 31 edges
6. `PlanLifecycleTest` - 28 edges
7. `PlanBuilderApiTest` - 27 edges
8. `useAuth()` - 27 edges
9. `FleetApiTest` - 26 edges
10. `PlanChangeTest` - 26 edges

## Surprising Connections (you probably didn't know these)
- `FleetVehicles()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetVehicles.jsx → frontend/src/pages/FleetModel.js
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `{closure#2}()` --references--> `PlanVersion`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Controllers/PlanController.php → backend/app/Domain/Planning/Models/PlanVersion.php
- `{closure#3}()` --references_constant--> `DistributionPlan`  [EXTRACTED]
  backend/tests/Feature/PlanningAuthorizationTest.php → backend/app/Domain/Planning/Models/DistributionPlan.php

## Import Cycles
- None detected.

## Communities (117 total, 46 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.15
Nodes (33): ConstraintPanel(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, emptyTrip(), fullShipment(), generateStops(), initialState() (+25 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.17
Nodes (29): api(), FleetCrew(), CrewEditor(), FleetCrewForm(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS (+21 more)

### Community 5 - "App\Models\User"
Cohesion: 0.14
Nodes (18): DistributionPlanPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

### Community 8 - "DmsSeeder.php"
Cohesion: 0.15
Nodes (3): DatabaseSeeder, DmsSeeder, FleetSeeder

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 12 - "VehicleStatus"
Cohesion: 0.18
Nodes (7): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}()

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
Cohesion: 0.17
Nodes (28): ViolationList(), readableErrors(), toIso(), toLocalInput(), PlanChangeForm(), scheduleOf(), ChangeItem(), ChangeList() (+20 more)

### Community 39 - "PlanLifecycle.php"
Cohesion: 0.18
Nodes (5): {closure#10}(), {closure#11}(), {closure#13}(), {closure#3}(), {closure#7}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, GITHUB_TOKEN, steps, steps, env, name, run (+9 more)

### Community 41 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.09
Nodes (8): PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeRequest, TripCrew, TripJob, RequestApproval

### Community 43 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.15
Nodes (5): {closure#8}(), {closure#1}(), DistributionRequestController, DistributionRequestResource, RequestService

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.25
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+3 more)

### Community 48 - "CargoClass"
Cohesion: 0.11
Nodes (8): VehicleRequest, CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, StoreDistributionRequest

### Community 50 - "CrewMemberRequest.php"
Cohesion: 0.40
Nodes (3): {closure#1}(), {closure#2}(), {closure#15}()

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 52 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 55 - "PlanRequest"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 58 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 59 - "DistributionPlan"
Cohesion: 0.18
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.10
Nodes (9): AuditLog, AuditLogger, Permission, CargoCompatibilityRule, {closure#1}(), RequestAttachment, RequestItem, RequestLocation (+1 more)

### Community 61 - "DistributionRequest"
Cohesion: 0.08
Nodes (5): Department, {closure#2}(), DistributionRequest, {closure#3}(), DistributionRequestFactory

### Community 62 - "CrewMemberController.php"
Cohesion: 0.16
Nodes (5): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberRequest, CrewMemberResource

### Community 64 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 65 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 66 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 68 - "App.jsx"
Cohesion: 0.20
Nodes (18): App(), Protected(), useAuth(), Layout(), STATUS_COLORS, StatusBadge(), CARGO_CLASSES, FleetVehicles() (+10 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 73 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.14
Nodes (6): CrewRole, Crew, Driver, Helper, CrewMember, CrewMemberFactory

### Community 74 - "ci.yml"
Cohesion: 0.20
Nodes (9): defaults, runs-on, timeout-minutes, concurrency, cancel-in-progress, group, jobs, backend (+1 more)

### Community 75 - "env"
Cohesion: 0.20
Nodes (10): env, runs-on, timeout-minutes, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT (+2 more)

### Community 76 - "AuthContext.jsx"
Cohesion: 0.18
Nodes (13): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, getToken(), setToken(), AuthContext (+5 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.17
Nodes (6): PlanChangeDecided, PlanChangeRequested, {closure#3}(), {closure#4}(), PlanChangeService, PlanChangeRequestPolicy

### Community 80 - "DistributionPlan"
Cohesion: 0.14
Nodes (3): Shipment, DistributionPlanFactory, ShipmentFactory

### Community 81 - "frontend"
Cohesion: 0.29
Nodes (7): defaults, run, defaults, runs-on, timeout-minutes, frontend, working-directory

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 84 - "Illuminate\Support\Collection"
Cohesion: 0.28
Nodes (3): {closure#8}(), {closure#9}(), PlanConstraintChecker

### Community 85 - "VehicleAvailability"
Cohesion: 0.19
Nodes (4): {closure#5}(), {closure#6}(), {closure#7}(), VehicleController

### Community 86 - ".record"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#5}(), ConstraintRefusal, PlanChangeStatus, Approved, Cancelled, Pending (+4 more)

### Community 88 - "on"
Cohesion: 0.50
Nodes (4): on, pull_request, push, branches

### Community 89 - "PlanBuilder.php"
Cohesion: 0.11
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 90 - "PlanConstraintChecker.php"
Cohesion: 0.17
Nodes (4): {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}()

### Community 92 - "ConstraintViolation"
Cohesion: 0.19
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 94 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 96 - "App\Domain\Requests\Enums\CargoClass"
Cohesion: 0.09
Nodes (8): VehicleOwnership, Own, Rental, Vendor, Vehicle, Trip, TripFactory, VehicleFactory

### Community 98 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED, isOverdue() (+4 more)

### Community 99 - "StopRole"
Cohesion: 0.15
Nodes (7): StopRole, Delivery, Depot, Pickup, Return, ServicePoint, TripStop

### Community 100 - "VehicleAvailability.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#7}(), {closure#10}()

### Community 101 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), PlanLifecycle, PlanSnapshot

### Community 104 - "PlanResource.php"
Cohesion: 0.18
Nodes (3): {closure#10}(), {closure#5}(), {closure#7}()

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "PlanSnapshot.php"
Cohesion: 0.20
Nodes (6): {closure#8}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 107 - "PlanChangeApplier.php"
Cohesion: 0.13
Nodes (6): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#9}()

## Knowledge Gaps
- **89 isolated node(s):** `Active`, `Cancelled`, `Draft`, `PendingApproval`, `Superseded` (+84 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 479 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **46 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `DistributionValidationTest` connect `DistributionValidationTest` to `App\Models\User`, `ConstraintEngineTest.php`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **What connects `Active`, `Cancelled`, `Draft` to the rest of the system?**
  _89 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1465149359886202 - nodes in this community are weakly interconnected._
- **Why does `RequestStatus` connect `RequestStatus` to `App\Domain\Requests\Models\DistributionRequest`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `App\Domain\Requests\Enums\CargoClass`, `DistributionValidationTest`, `RequestListQuery`, `PlanningAuthorizationTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `VehicleStatus`, `RequestListQuery.php`, `DistributionPlan`, `.hasAnyRole`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `ConstraintEngineTest.php`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `App\Models\User` be split into smaller, more focused modules?**
  _Cohesion score 0.13793103448275862 - nodes in this community are weakly interconnected._