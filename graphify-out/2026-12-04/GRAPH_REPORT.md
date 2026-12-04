# Graph Report - DMS  (2026-12-04)

## Corpus Check
- 127 files · ~73,595 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 20, .example 1, .xml 1)

## Summary
- 956 nodes · 1683 edges · 84 communities (52 shown, 32 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 33 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `1fe2b214`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\Request
- Illuminate\Database\Eloquent\Concerns\HasUuids
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- App.jsx
- App\Models\User
- RequestStatus
- PlanningAuthorizationTest
- DmsSeeder.php
- composer.json
- require-dev
- scripts
- CargoClass
- bootstrap/app.php
- DistributionRequest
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
- DistributionRequestController.php
- DistributionValidationTest
- AuthController.php
- with
- Illuminate\Database\Eloquent\Relations\BelongsTo
- TestCase
- Trip
- User
- Illuminate\Database\Eloquent\Relations\HasMany
- Illuminate\Database\Schema\Blueprint
- TripStatus
- PlanningSchemaTest
- ShipmentStatus
- TripJobStatus
- 2026_12_03_050000_create_identity_tables.php
- api.php
- 2026_12_04_000000_add_distribution_validation_fields.php
- PlanChangeKind
- CargoCompatibilityRule
- 2026_12_03_050100_create_distribution_requests_tables.php
- VehicleStatus
- PlanStatus
- StopRole
- TripStop.php
- PlanChangeStatus
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- CrewRole
- VehicleOwnership
- PlanChangeSource
- 2026_12_04_100000_create_fleet_tables.php
- run.sh
- Illuminate\Database\Eloquent\Factories\Factory
- ci.yml
- env
- VehicleFactory
- postgres
- PlanVersion.php
- Illuminate\Database\Eloquent\Factories\Factory
- frontend
- secrets
- RuleSeverity
- AuditLog
- on

## God Nodes (most connected - your core abstractions)
1. `DistributionRequest` - 34 edges
2. `DistributionValidationTest` - 31 edges
3. `PlanningAuthorizationTest` - 26 edges
4. `PlanningSchemaTest` - 21 edges
5. `User` - 20 edges
6. `DistributionPlan` - 18 edges
7. `DistributionRequestTest` - 18 edges
8. `DistributionRequestController` - 16 edges
9. `RequestStatus` - 14 edges
10. `Trip` - 13 edges

## Surprising Connections (you probably didn't know these)
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `{closure#3}()` --references_constant--> `DistributionPlan`  [EXTRACTED]
  backend/tests/Feature/PlanningAuthorizationTest.php → backend/app/Domain/Planning/Models/DistributionPlan.php
- `{closure#8}()` --references_constant--> `DistributionPlan`  [EXTRACTED]
  backend/tests/Feature/PlanningAuthorizationTest.php → backend/app/Domain/Planning/Models/DistributionPlan.php
- `{closure#3}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/database/factories/DistributionRequestFactory.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (84 total, 32 thin omitted)

### Community 0 - "Illuminate\Http\Request"
Cohesion: 0.15
Nodes (5): DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.12
Nodes (7): Permission, TripCrew, RequestApproval, RequestAttachment, RequestItem, RequestLocation, RequestType

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "App.jsx"
Cohesion: 0.13
Nodes (31): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+23 more)

### Community 5 - "App\Models\User"
Cohesion: 0.06
Nodes (23): FleetPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, AppServiceProvider, {closure#1}(), {closure#10}() (+15 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

### Community 7 - "PlanningAuthorizationTest"
Cohesion: 0.06
Nodes (3): DistributionRequestTest, FleetMasterDataTest, PlanningAuthorizationTest

### Community 8 - "DmsSeeder.php"
Cohesion: 0.09
Nodes (4): UserFactory, DatabaseSeeder, DmsSeeder, FleetSeeder

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 12 - "CargoClass"
Cohesion: 0.12
Nodes (7): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, StoreDistributionRequest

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

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, GITHUB_TOKEN, steps, steps, env, name, run (+9 more)

### Community 41 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.15
Nodes (3): PlanChangeRequest, TripJob, DistributionRequest

### Community 43 - "Trip"
Cohesion: 0.16
Nodes (3): Vehicle, Trip, TripFactory

### Community 44 - "User"
Cohesion: 0.14
Nodes (3): Department, Role, User

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.25
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+3 more)

### Community 48 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 50 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 52 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 54 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 56 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 58 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 59 - "VehicleStatus"
Cohesion: 0.29
Nodes (6): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired

### Community 60 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 61 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 63 - "PlanChangeStatus"
Cohesion: 0.33
Nodes (5): PlanChangeStatus, Approved, Cancelled, Pending, Rejected

### Community 64 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 65 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 66 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 67 - "CrewRole"
Cohesion: 0.40
Nodes (4): CrewRole, Crew, Driver, Helper

### Community 68 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 69 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 74 - "ci.yml"
Cohesion: 0.20
Nodes (9): defaults, runs-on, timeout-minutes, concurrency, cancel-in-progress, group, jobs, backend (+1 more)

### Community 75 - "env"
Cohesion: 0.20
Nodes (10): env, runs-on, timeout-minutes, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT (+2 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 80 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.12
Nodes (3): Shipment, DistributionRequestFactory, ShipmentFactory

### Community 81 - "frontend"
Cohesion: 0.29
Nodes (7): defaults, run, defaults, runs-on, timeout-minutes, frontend, working-directory

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 85 - "RuleSeverity"
Cohesion: 0.50
Nodes (3): RuleSeverity, Error, Warning

### Community 86 - "AuditLog"
Cohesion: 0.20
Nodes (4): AuditLog, AuditLogger, {closure#9}(), {closure#3}()

### Community 88 - "on"
Cohesion: 0.50
Nodes (4): on, pull_request, push, branches

## Knowledge Gaps
- **89 isolated node(s):** `Fragile`, `General`, `Hazardous`, `LiquidGas`, `PressurizedGas` (+84 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 372 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **32 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `DistributionRequestController.php`, `App\Models\User`, `DistributionValidationTest`, `PlanningAuthorizationTest`, `Trip`, `Illuminate\Database\Eloquent\Relations\HasMany`, `RequestService.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `AuditLog`?**
  _High betweenness centrality (0.057) - this node is a cross-community bridge._
- **What connects `Fragile`, `General`, `Hazardous` to the rest of the system?**
  _89 weakly-connected nodes found - possible missing edges._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.11822660098522167 - nodes in this community are weakly interconnected._
- **Why does `PlanningSchemaTest` connect `PlanningSchemaTest` to `PlanningAuthorizationTest`, `PlanningSchemaTest.php`, `.allows`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._
- **Why does `DistributionValidationTest` connect `DistributionValidationTest` to `App\Models\User`, `PlanningAuthorizationTest`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `App.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1289198606271777 - nodes in this community are weakly interconnected._