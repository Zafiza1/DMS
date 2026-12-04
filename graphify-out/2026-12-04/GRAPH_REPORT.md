# Graph Report - DMS  (2026-12-04)

## Corpus Check
- 86 files · ~62,788 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 20, .example 1, .xml 1)

## Summary
- 543 nodes · 941 edges · 41 communities (19 shown, 22 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 19 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `1029593a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\Request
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
- TestCase

## God Nodes (most connected - your core abstractions)
1. `DistributionValidationTest` - 31 edges
2. `DistributionRequest` - 25 edges
3. `User` - 21 edges
4. `DistributionRequestTest` - 17 edges
5. `DistributionRequestController` - 16 edges
6. `RequestStatus` - 14 edges
7. `DistributionRequestPolicy` - 11 edges
8. `api()` - 11 edges
9. `useAuth()` - 9 edges
10. `require-dev` - 9 edges

## Surprising Connections (you probably didn't know these)
- `tailwindcss@^4.3.5` --declares--> `tailwindcss`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `@tailwindcss/vite@^4.3.5` --declares--> `@tailwindcss/vite`  [EXTRACTED]
  frontend/package.json → backend/package.json
- `DistributionRequestController` --references--> `RequestService`  [EXTRACTED]
  backend/app/Domain/Requests/Http/Controllers/DistributionRequestController.php → backend/app/Domain/Requests/Services/RequestService.php
- `{closure#2}()` --references_constant--> `ApprovalAction`  [EXTRACTED]
  backend/app/Domain/Requests/Services/RequestService.php → backend/app/Domain/Requests/Enums/ApprovalAction.php
- `{closure#2}()` --references_constant--> `RequestStatus`  [EXTRACTED]
  backend/app/Domain/Requests/Services/RequestService.php → backend/app/Domain/Requests/Enums/RequestStatus.php

## Import Cycles
- None detected.

## Communities (41 total, 22 thin omitted)

### Community 0 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (6): DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, GET /request-types()

### Community 1 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.06
Nodes (12): AuditLog, Department, Permission, Role, RequestApproval, RequestAttachment, RequestItem, RequestLocation (+4 more)

### Community 2 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.06
Nodes (32): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+24 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "App.jsx"
Cohesion: 0.13
Nodes (31): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), getToken(), setToken() (+23 more)

### Community 5 - "User"
Cohesion: 0.09
Nodes (5): {closure#9}(), DistributionRequest, DistributionRequestPolicy, AppServiceProvider, GET /()

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (18): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+10 more)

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
Cohesion: 0.13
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

## Knowledge Gaps
- **25 isolated node(s):** `Fragile`, `General`, `Hazardous`, `LiquidGas`, `PressurizedGas` (+20 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 184 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **22 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `DistributionRequest` connect `User` to `Illuminate\Database\Eloquent\Concerns\HasUuids`, `DistributionRequestController.php`, `DistributionRequestTest`?**
  _High betweenness centrality (0.057) - this node is a cross-community bridge._
- **What connects `Fragile`, `General`, `Hazardous` to the rest of the system?**
  _25 weakly-connected nodes found - possible missing edges._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.12307692307692308 - nodes in this community are weakly interconnected._
- **Why does `User` connect `Illuminate\Database\Eloquent\Concerns\HasUuids` to `UserFactory.php`, `DistributionRequestTest`, `User`, `AuthController.php`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Concerns\HasUuids` be split into smaller, more focused modules?**
  _Cohesion score 0.06349206349206349 - nodes in this community are weakly interconnected._
- **Why does `{closure#2}()` connect `RequestStatus` to `RequestService.php`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Schema\Blueprint` be split into smaller, more focused modules?**
  _Cohesion score 0.05764145954521417 - nodes in this community are weakly interconnected._