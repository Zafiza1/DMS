# Graph Report - dms-t047  (2026-12-12)

## Corpus Check
- 291 files · ~297,196 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3141 nodes · 7331 edges · 162 communities (89 shown, 73 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 102 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `16c50377`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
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
- App\Domain\Planning\Models\DistributionPlan
- PlanningAuthorizationTest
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
- Location.php
- TestCase
- App\Domain\Fleet\Models\CrewMember
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- CrewPiiMigrationTest
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- PlanChangeKind
- Migration013Rollback.php
- Role
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- DistributionPlan
- Illuminate\Database\Eloquent\Concerns\HasUuids
- PlanGherkinGapsTest.php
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
- DistributionRequestController.php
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
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- Illuminate\Database\Eloquent\Relations\HasMany
- PlanChangeController
- Illuminate\Database\Eloquent\Relations\BelongsTo
- RoleTablesPgTest.php
- Queue.jsx
- StopRole
- api.php
- DistributionRequestController.php
- Illuminate\Database\Eloquent\Factories\HasFactory
- App\Domain\Planning\Models\PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- PlanStatus
- CrewMember
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- TripReadinessWarning
- App\Models\User
- 2026_12_05_140000_014_request_intake_columns.php
- FleetMasterDataTest
- Illuminate\Support\Str
- .record
- PlanningRbacMatrixTest
- CrewPii
- CrewPiiPgTest
- App\Domain\Requests\Models\DistributionRequest
- RoleChangeRequest
- FieldAssistSession
- VehicleBlockMigrationTest
- PlanChangeRequest.php
- FieldEventReview
- PlanVersion
- LocationType
- 2026_12_05_190000_019_create_role_tables.php
- VehicleFactory.php
- .hasPermission
- User.php
- DowntimePermissionTest
- 2026_12_05_220000_022_encrypt_crew_pii.php
- DistributionPlanPolicy
- FieldEvent
- CargoCompatibilityRule
- 2026_12_05_130000_013_locations_from_request_stops.php
- MultiRoleSodTest
- .rcr
- FieldDevice
- TripStatus
- PlanConstraintChecker.php
- ViolationCode.php
- VehicleAttachment
- .store
- CrewRoleReportTest
- CrewPiiMigrationTest.php
- FieldTablesPgTest
- TripAssignmentHistory
- CargoRuleHseGateTest
- 2026_12_03_050200_create_audit_outbox_tables.php
- 2026_12_05_180000_018b_create_field_tables.php
- CrewRole
- PlanSnapshot
- CodeSequence.php
- TokenMigrationGuardPgTest
- RequestIntakePgTest.php
- VehicleOwnership
- RevokeAllTokensTest

## God Nodes (most connected - your core abstractions)
1. `User` - 116 edges
2. `Icon()` - 51 edges
3. `CrewPiiMigrationTest` - 46 edges
4. `RequestDataMigrationTest` - 40 edges
5. `ConstraintEngineTest` - 40 edges
6. `RoleTablesSchemaTest` - 38 edges
7. `DistributionRequest` - 38 edges
8. `api()` - 38 edges
9. `FieldTablesSchemaTest` - 37 edges
10. `Alert()` - 33 edges

## Surprising Connections (you probably didn't know these)
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#2}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `{closure#3}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `{closure#41}()` --calls--> `FieldDevice`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php

## Import Cycles
- None detected.

## Communities (162 total, 73 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.06
Nodes (42): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+34 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.11
Nodes (19): CargoCompatibilityRulePolicy, User, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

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

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (6): {closure#1}(), {closure#11}(), {closure#15}(), {closure#19}(), {closure#20}(), RequestListQuery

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

### Community 21 - "App\Domain\Planning\Models\DistributionPlan"
Cohesion: 0.26
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilder

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (8): VehicleResource, CargoCompatibilityRuleResource, DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (34): ConstraintPanel(), ViolationList(), readableErrors(), toIso(), toLocalInput(), Badge(), StatusBadge(), changeStatus() (+26 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.06
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 41 - "Location.php"
Cohesion: 0.10
Nodes (6): LocationSource, Master, Migration, RequestForm, Location, LocationFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.06
Nodes (36): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}() (+28 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 54 - "Migration013Rollback.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 55 - "Role"
Cohesion: 0.07
Nodes (9): RetiredRoles, Role, PermissionCatalogue, {closure#1}(), DatabaseSeeder, FleetSeeder, RbacSeeder, PrivilegedRolesConfigTest (+1 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.10
Nodes (5): {closure#2}(), PlanController, PlanResource, DistributionPlan, UserFactory

### Community 60 - "Illuminate\Database\Eloquent\Concerns\HasUuids"
Cohesion: 0.06
Nodes (14): AuditLog, AuditLogger, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, CargoCompatibilityRule, TripCrew (+6 more)

### Community 62 - "PlanGherkinGapsTest.php"
Cohesion: 0.05
Nodes (21): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#4}(), {closure#6}() (+13 more)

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

### Community 73 - "DistributionRequestController.php"
Cohesion: 0.10
Nodes (3): AuthController, {closure#1}(), RequestService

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

### Community 80 - "PlanRequest.php"
Cohesion: 0.10
Nodes (8): {closure#1}(), {closure#2}(), VehicleRequest, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest, StoreDistributionRequest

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
Cohesion: 0.13
Nodes (9): {closure#8}(), {closure#9}(), VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning (+1 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (6): Vehicle, Department, RoleMigrationBatch, Trip, RoleMigrationBatchFactory, TripFactory

### Community 96 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.06
Nodes (11): FieldUpload, PlanChangeRequest, Shipment, TripJob, {closure#2}(), DistributionRequest, RequestWarning, {closure#4}() (+3 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (32): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, LOCATION_ROLES, pick(), PLAN_STATUS (+24 more)

### Community 99 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 101 - "DistributionRequestController.php"
Cohesion: 0.12
Nodes (7): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberRequest, CrewMemberResource, CargoCompatibilityRuleController, {closure#1}()

### Community 102 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.09
Nodes (6): AppSetting, Shift, DataMigrationLog, AppSettingFactory, DataMigrationLogFactory, ShiftFactory

### Community 103 - "App\Domain\Planning\Models\PlanChangeRequest"
Cohesion: 0.14
Nodes (13): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+5 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "PlanStatus"
Cohesion: 0.29
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 106 - "CrewMember"
Cohesion: 0.10
Nodes (4): CrewLeave, CrewMember, CrewLeaveFactory, CrewMemberFactory

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.07
Nodes (20): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+12 more)

### Community 109 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 110 - "App\Models\User"
Cohesion: 0.05
Nodes (8): FieldEventDiscard, DistributionPlanFactory, DistributionRequestFactory, FieldAssistSessionFactory, FieldDeviceFactory, FieldEventDiscardFactory, FieldEventFactory, FieldUploadFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "Illuminate\Support\Str"
Cohesion: 0.09
Nodes (5): TokenLifetimePgTest, {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 114 - ".record"
Cohesion: 0.20
Nodes (6): {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#9}(), PlanLifecycle

### Community 120 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.14
Nodes (6): {closure#10}(), {closure#11}(), {closure#13}(), {closure#3}(), {closure#7}(), {closure#8}()

### Community 124 - "PlanChangeRequest.php"
Cohesion: 0.33
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 125 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 127 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 133 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.17
Nodes (8): report(), up(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 135 - "FieldEvent"
Cohesion: 0.12
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 136 - "CargoCompatibilityRule"
Cohesion: 0.20
Nodes (6): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.19
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#28}(), {closure#29}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 142 - "PlanConstraintChecker.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}()

### Community 144 - "VehicleAttachment"
Cohesion: 0.13
Nodes (9): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk, VehicleAttachment (+1 more)

### Community 147 - "CrewPiiMigrationTest.php"
Cohesion: 0.07
Nodes (3): ChangeNotApplicable, {closure#5}(), {closure#6}()

### Community 149 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 153 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "CrewRole"
Cohesion: 0.40
Nodes (4): CrewRole, Crew, Driver, Helper

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Active` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1012 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **73 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `.hasPermission`, `User.php`, `DistributionPlanPolicy`, `MultiRoleSodTest`, `PlanConstraintChecker.php`, `RequestListQuery.php`, `PlanningAuthorizationTest`, `DistributionValidationTest`, `App\Domain\Fleet\Models\CrewMember`, `FleetApiTest`, `PlanChangeTest`, `Role`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Concerns\HasUuids`, `PlanGherkinGapsTest.php`, `Tests\TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `PlanStateTransitionMatrixTest`, `PlanningRbacMatrixTest`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11215686274509803 - nodes in this community are weakly interconnected._
- **Why does `PlanningAuthorizationTest` connect `PlanningAuthorizationTest` to `User`, `Tests\TestCase`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `LocationMigrationTest` connect `LocationMigrationTest` to `Tests\TestCase`, `LocationsSchemaTest.php`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05585106382978723 - nodes in this community are weakly interconnected._