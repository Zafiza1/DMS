# Graph Report - DMS  (2026-12-05)

## Corpus Check
- 172 files · ~102,597 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 20, .example 1, .xml 1)

## Summary
- 1546 nodes · 3547 edges · 114 communities (58 shown, 56 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 81 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `6331fd3d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\Request
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- Queue.jsx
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
- App\Domain\Requests\Models\DistributionRequest
- DistributionValidationTest
- PlanRequest.php
- .shipments
- with
- Illuminate\Database\Eloquent\Relations\BelongsTo
- TestCase
- Illuminate\Database\Eloquent\Relations\HasMany
- User
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- DistributionRequest
- PlanningSchemaTest
- App\Domain\Planning\Models\Trip
- TripJobStatus
- 2026_12_03_050000_create_identity_tables.php
- PlanChangeKind
- 2026_12_04_000000_add_distribution_validation_fields.php
- PlanChangeApplier.php
- RequestQueueQaTest
- PlanChangeTest
- 2026_12_03_050100_create_distribution_requests_tables.php
- ConstraintEngineTest.php
- Illuminate\Database\Eloquent\Concerns\HasUuids
- DistributionRequest
- CrewMemberController.php
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- FleetMasterDataTest
- PlanningSchemaTest.php
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- Illuminate\Database\Eloquent\Factories\Factory
- ci.yml
- env
- StopRole
- postgres
- PlanVersion.php
- App\Domain\Planning\Models\PlanChangeRequest
- DistributionPlan
- frontend
- secrets
- PlanBuilderApiTest.php
- Illuminate\Support\Collection
- VehicleAvailability
- .record
- RequestQueueTest
- on
- PlanChangeApplier
- PlanConstraintChecker.php
- PlanChangeController
- ConstraintViolation
- App\Domain\Shared\Services\CodeSequence
- TripStatus
- api.php
- VehicleFactory
- AppServiceProvider.php
- DistributionPlanPolicy
- .store
- VehicleAvailability.php
- App\Domain\Planning\Models\DistributionPlan
- RequestListQuery
- App\Domain\Fleet\Models\CrewMember
- Illuminate\Http\JsonResponse
- PlanStatus
- PlanSnapshot.php
- App\Domain\Planning\Models\CargoCompatibilityRule
- ChangeNotApplicable
- UserFactory
- Shipment
- 0001_01_01_000001_create_cache_table.php

## God Nodes (most connected - your core abstractions)
1. `ConstraintEngineTest` - 40 edges
2. `DistributionRequest` - 34 edges
3. `DistributionValidationTest` - 31 edges
4. `FleetApiTest` - 26 edges
5. `PlanChangeTest` - 26 edges
6. `PlanningAuthorizationTest` - 26 edges
7. `PlanBuilderApiTest` - 25 edges
8. `PlanChangeQaTest` - 25 edges
9. `api()` - 25 edges
10. `PlanLifecycleTest` - 23 edges

## Surprising Connections (you probably didn't know these)
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `FleetCrew()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetCrew.jsx → frontend/src/pages/FleetModel.js
- `FleetCrewForm()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetCrewForm.jsx → frontend/src/pages/FleetModel.js
- `FleetVehicleForm()` --indirect_call--> `retryNetworkOnly()`  [INFERRED]
  frontend/src/pages/FleetVehicleForm.jsx → frontend/src/pages/FleetModel.js

## Import Cycles
- None detected.

## Communities (114 total, 56 thin omitted)

### Community 0 - "Illuminate\Http\Request"
Cohesion: 0.13
Nodes (6): VehicleResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "Queue.jsx"
Cohesion: 0.07
Nodes (73): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+65 more)

### Community 5 - "App\Models\User"
Cohesion: 0.19
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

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

### Community 36 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.17
Nodes (5): {closure#8}(), {closure#1}(), {closure#2}(), DistributionRequestController, DistributionRequestResource

### Community 38 - "PlanRequest.php"
Cohesion: 0.06
Nodes (15): {closure#1}(), {closure#2}(), CrewMemberRequest, VehicleRequest, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest (+7 more)

### Community 39 - ".shipments"
Cohesion: 0.13
Nodes (3): {closure#1}(), {closure#1}(), {closure#2}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, GITHUB_TOKEN, steps, steps, env, name, run (+9 more)

### Community 41 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.09
Nodes (6): PlanChangeRequest, TripCrew, TripJob, TripStop, RequestApproval, RequestAttachment

### Community 43 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.15
Nodes (3): Vehicle, Trip, TripFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.25
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+3 more)

### Community 50 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.28
Nodes (3): {closure#6}(), {closure#8}(), {closure#9}()

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 52 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 53 - "PlanChangeKind"
Cohesion: 0.14
Nodes (11): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle, PlanChangeSource (+3 more)

### Community 54 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 55 - "PlanChangeApplier.php"
Cohesion: 0.12
Nodes (9): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#6}(), {closure#7}(), {closure#13}() (+1 more)

### Community 58 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.11
Nodes (8): AuditLog, AuditLogger, Department, Permission, CargoCompatibilityRule, RequestItem, RequestLocation, RequestType

### Community 62 - "CrewMemberController.php"
Cohesion: 0.14
Nodes (6): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, CargoCompatibilityRuleController, {closure#1}()

### Community 64 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 65 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 66 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 68 - "PlanningSchemaTest.php"
Cohesion: 0.20
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 73 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.13
Nodes (6): CrewRole, Crew, Driver, Helper, CrewMember, CrewMemberFactory

### Community 74 - "ci.yml"
Cohesion: 0.20
Nodes (9): defaults, runs-on, timeout-minutes, concurrency, cancel-in-progress, group, jobs, backend (+1 more)

### Community 75 - "env"
Cohesion: 0.20
Nodes (10): env, runs-on, timeout-minutes, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT (+2 more)

### Community 76 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.12
Nodes (13): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+5 more)

### Community 80 - "DistributionPlan"
Cohesion: 0.12
Nodes (3): DistributionPlan, DistributionPlanFactory, ShipmentFactory

### Community 81 - "frontend"
Cohesion: 0.29
Nodes (7): defaults, run, defaults, runs-on, timeout-minutes, frontend, working-directory

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "PlanBuilderApiTest.php"
Cohesion: 0.18
Nodes (3): CodeSequence, {closure#1}(), {closure#2}()

### Community 86 - ".record"
Cohesion: 0.11
Nodes (13): {closure#5}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 88 - "on"
Cohesion: 0.50
Nodes (4): on, pull_request, push, branches

### Community 90 - "PlanConstraintChecker.php"
Cohesion: 0.17
Nodes (3): {closure#2}(), {closure#3}(), {closure#4}()

### Community 92 - "ConstraintViolation"
Cohesion: 0.24
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 94 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 100 - "VehicleAvailability.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#7}(), {closure#10}()

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 107 - "PlanSnapshot.php"
Cohesion: 0.12
Nodes (9): {closure#8}(), {closure#7}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#8}(), {closure#1}(), {closure#2}() (+1 more)

## Knowledge Gaps
- **89 isolated node(s):** `Active`, `Cancelled`, `Draft`, `PendingApproval`, `Superseded` (+84 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 472 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **56 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `FleetApiTest` connect `FleetApiTest` to `App\Models\User`, `ConstraintEngineTest.php`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **What connects `Active`, `Cancelled`, `Draft` to the rest of the system?**
  _89 weakly-connected nodes found - possible missing edges._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.12535612535612536 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `DistributionValidationTest`, `RequestListQuery`, `PlanningAuthorizationTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Database\Eloquent\Relations\HasMany`, `VehicleStatus`, `ConstraintEngineTest`, `DistributionPlan`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `DistributionRequest`, `ConstraintEngineTest.php`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._
- **Why does `DistributionValidationTest` connect `DistributionValidationTest` to `App\Models\User`, `ConstraintEngineTest.php`?**
  _High betweenness centrality (0.024) - this node is a cross-community bridge._
- **Should `Queue.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.07238413760152891 - nodes in this community are weakly interconnected._