# Graph Report - DMS  (2026-12-04)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 467 nodes · 815 edges · 36 communities (19 shown, 17 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 17 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0d0276cb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- DistributionRequest
- Illuminate\Database\Eloquent\Concerns\HasUuids
- Illuminate\Database\Schema\Blueprint
- frontend/package.json
- App.jsx
- User
- RequestStatus
- DistributionRequestTest
- UserFactory.php
- composer.json
- require-dev
- scripts
- StoreDistributionRequest
- bootstrap/app.php
- AppServiceProvider.php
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

## God Nodes (most connected - your core abstractions)
1. `User` - 35 edges
2. `DistributionRequest` - 32 edges
3. `RequestStatus` - 19 edges
4. `DistributionRequestTest` - 17 edges
5. `DistributionRequestController` - 15 edges
6. `DistributionRequestResource` - 11 edges
7. `api()` - 11 edges
8. `Role` - 10 edges
9. `DistributionRequestPolicy` - 10 edges
10. `Department` - 9 edges

## Surprising Connections (you probably didn't know these)
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `DistributionRequestTest` --references--> `User`  [EXTRACTED]
  backend/tests/Feature/DistributionRequestTest.php → backend/app/Models/User.php
- `DistributionRequestController` --references--> `RequestService`  [EXTRACTED]
  backend/app/Domain/Requests/Http/Controllers/DistributionRequestController.php → backend/app/Domain/Requests/Services/RequestService.php
- `{closure#2}()` --references_constant--> `RequestStatus`  [EXTRACTED]
  backend/app/Domain/Requests/Services/RequestService.php → backend/app/Domain/Requests/Enums/RequestStatus.php

## Import Cycles
- None detected.

## Communities (36 total, 17 thin omitted)

### Community 0 - "DistributionRequest"
Cohesion: 0.06
Nodes (12): AuthController, {closure#8}(), {closure#9}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+4 more)

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.07
Nodes (12): AuditLog, AuditLogger, Department, Permission, Role, RequestApproval, RequestAttachment, RequestItem (+4 more)

### Community 2 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+18 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "App.jsx"
Cohesion: 0.16
Nodes (26): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+18 more)

### Community 5 - "User"
Cohesion: 0.14
Nodes (3): DistributionRequestPolicy, User, GET /()

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (17): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, RequestStatus, Cancelled, Closed (+9 more)

### Community 7 - "DistributionRequestTest"
Cohesion: 0.15
Nodes (3): DistributionRequestTest, ExampleTest, TestCase

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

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

## Knowledge Gaps
- **19 isolated node(s):** `High`, `Low`, `Normal`, `Urgent`, `php` (+14 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 168 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **17 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `DistributionRequest` connect `DistributionRequest` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `User`, `RequestStatus`, `DistributionRequestTest`, `AppServiceProvider.php`?**
  _High betweenness centrality (0.074) - this node is a cross-community bridge._
- **What connects `High`, `Low`, `Normal` to the rest of the system?**
  _19 weakly-connected nodes found - possible missing edges._
- **Should `DistributionRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.057971014492753624 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `DistributionRequest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `RequestStatus`, `DistributionRequestTest`, `UserFactory.php`?**
  _High betweenness centrality (0.068) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.06662770309760374 - nodes in this community are weakly interconnected._
- **Why does `RequestStatus` connect `RequestStatus` to `DistributionRequest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `User`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.06676342525399129 - nodes in this community are weakly interconnected._