# Graph Report - dms-t054  (2026-12-14)

## Corpus Check
- 363 files · ~362,464 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 4054 nodes · 9553 edges · 189 communities (101 shown, 88 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 137 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `990c6f6c`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- api
- Vehicle
- RequestStatus
- PgHarnessTest.php
- RbacCatalogueTest
- composer.json
- require-dev
- scripts
- .userWithRole
- ErpSyncRun
- RequestListQuery.php
- config
- .buildScenario
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- DistributionValidationTest
- PlanDetail.jsx
- with
- LocationFactory.php
- CrewMemberRequest.php
- RoleTablesSchemaTest.php
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- RoleCutoverPgTest.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- .record
- Tests\TestCase
- ErrorCodeScanner
- App\Models\User
- Illuminate\Foundation\Testing\RefreshDatabase
- CodeSequence
- LocationMigrationTest
- FieldUpload
- pg.sh
- Icon
- PlanLifecycleTest
- RoleChangeRequest
- PlanChangeQaTest
- run.sh
- backend/package.json
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- CargoCompatibilityRule
- LocationApiPgTest.php
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- PlanChangeRequest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- PlanChangeController
- ConstraintEngineTest.php
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- 2026_12_05_150000_015_request_data_migration.php
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- RoleCutover
- FieldDevice
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- PlanLifecycle.php
- Queue.jsx
- 2026_12_04_000000_add_distribution_validation_fields.php
- 2026_12_05_190000_019_create_role_tables.php
- Trip
- CrewRoleReportTest
- Role
- PlanRequest.php
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- DbGrantsTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- PlanController
- ReadinessSchemaPgTest.php
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- TokenLifetimeTest.php
- FieldEventFactory
- Illuminate\Http\JsonResponse
- DistributionPlan
- FieldTablesPgTest
- VehicleFactory
- .warning
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- Illuminate\Foundation\Testing\DatabaseTransactions
- scripts
- .rawVehicle
- DowntimePermissionTest
- ErpSchemaTest
- CargoRuleMatrixTest
- ApiProblem
- RuntimeException
- TripReadinessWarning
- Shipment
- FieldAssistSession
- Tests\TestCase
- PlanGherkinGapsTest.php
- VehicleBlockMigrationTest
- scripts
- Shift
- ErrorFormatTest
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- PlanVersion
- env
- RbacLists.php
- MultiRoleSodTest
- 2026_12_03_050200_create_audit_outbox_tables.php
- TokenLifetimePgTest

## God Nodes (most connected - your core abstractions)
1. `User` - 195 edges
2. `DistributionPlan` - 101 edges
3. `DistributionRequest` - 98 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `Vehicle` - 54 edges
7. `CrewMember` - 53 edges
8. `Icon()` - 51 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `Location` - 42 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#1}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverRollback.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#1}()` --calls--> `User`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverRollback.php → backend/app/Models/User.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php

## Import Cycles
- None detected.

## Communities (189 total, 88 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}() (+3 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "Vehicle"
Cohesion: 0.08
Nodes (4): CrewMember, Vehicle, FleetPolicy, DmsSeeder

### Community 6 - "RequestStatus"
Cohesion: 0.08
Nodes (20): AuditLogger, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+12 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.14
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.07
Nodes (7): RetiredRoles, PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder, RbacCatalogueTest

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
Cohesion: 0.17
Nodes (4): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "ErpSyncRun"
Cohesion: 0.07
Nodes (6): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (7): RequestPriority, High, Low, Normal, Urgent, {closure#19}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - ".buildScenario"
Cohesion: 0.12
Nodes (3): RoleCutoverPgTest, RoleCutoverTest, CutoverScenario

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 22 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (21): FieldEvent, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult (+13 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.09
Nodes (9): CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.11
Nodes (9): {closure#15}(), CorrelationId, RejectMalformedJson, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), report() (+1 more)

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "DistributionRequest"
Cohesion: 0.06
Nodes (7): Department, RoleMigrationBatch, ChecklistItem, {closure#2}(), {closure#4}(), DistributionRequestFactory, RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (27): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+19 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - ".record"
Cohesion: 0.11
Nodes (13): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+5 more)

### Community 62 - "App\Models\User"
Cohesion: 0.20
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.09
Nodes (5): AuditLog, ExampleTest, RealLoginTest, RevokeAllTokensTest, TestCase

### Community 64 - "CodeSequence"
Cohesion: 0.10
Nodes (11): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}() (+3 more)

### Community 66 - "FieldUpload"
Cohesion: 0.10
Nodes (5): FieldUpload, TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 73 - "backend/package.json"
Cohesion: 0.17
Nodes (15): devDependencies, concurrently@^10.0.3, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite, vite (+7 more)

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.29
Nodes (7): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME

### Community 76 - "api"
Cohesion: 0.15
Nodes (18): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, api(), fieldErrors(), getToken() (+10 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "CargoCompatibilityRule"
Cohesion: 0.07
Nodes (12): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, {closure#1}() (+4 more)

### Community 80 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.13
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.14
Nodes (6): VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning

### Community 87 - "PlanChangeRequest"
Cohesion: 0.20
Nodes (4): PlanChangeDecided, PlanChangeRequested, PlanChangeRequest, PlanChangeRequestPolicy

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 95 - "PlanChangeController"
Cohesion: 0.11
Nodes (3): PlanChangeController, PlanChangeResource, StorePlanChangeRequest

### Community 96 - "ConstraintEngineTest.php"
Cohesion: 0.08
Nodes (9): ViolationCode, CargoCompatibilityRule, CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas (+1 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.15
Nodes (13): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}(), {closure#4}() (+5 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.08
Nodes (21): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService, {closure#1}(), ConstraintRefusal (+13 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.14
Nodes (5): TokenIssuer, {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.11
Nodes (12): {closure#1}(), Migration015Rollback, OperatorIdentity, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (17): FieldEventDiscard, FieldEventReview, AppSetting, CrewLeave, VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewLeaveFactory (+9 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 113 - "ProtectedRows"
Cohesion: 0.10
Nodes (5): AppendOnlyTriggerTest, AttributionFkTest, AppendOnlyTriggerPgTest, ProtectedRows, ReadinessFixtures

### Community 114 - "Location"
Cohesion: 0.05
Nodes (22): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+14 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.11
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "RoleCutover"
Cohesion: 0.12
Nodes (8): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), {closure#3}(), {closure#18}()

### Community 123 - "PlanLifecycle.php"
Cohesion: 0.10
Nodes (16): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+8 more)

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "Trip"
Cohesion: 0.15
Nodes (6): {closure#8}(), {closure#9}(), {closure#2}(), {closure#3}(), Trip, TripFactory

### Community 131 - "Role"
Cohesion: 0.09
Nodes (6): Permission, Role, {closure#1}(), {closure#2}(), {closure#3}(), UserFactory

### Community 132 - "PlanRequest.php"
Cohesion: 0.06
Nodes (22): CrewRole, Crew, Driver, Helper, VehicleOwnership, Own, Rental, Vendor (+14 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.14
Nodes (6): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.17
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 141 - "TripStatus"
Cohesion: 0.06
Nodes (22): {closure#1}(), {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), PlanStatus, Active, Cancelled (+14 more)

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.08
Nodes (9): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, AuthController, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}() (+1 more)

### Community 146 - "DistributionPlan"
Cohesion: 0.09
Nodes (10): DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}(), {closure#4}(), {closure#5}() (+2 more)

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 158 - "User"
Cohesion: 0.11
Nodes (5): LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 167 - "ApiProblem"
Cohesion: 0.29
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.05
Nodes (20): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#4}(), {closure#6}() (+12 more)

### Community 171 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 173 - "PlanGherkinGapsTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 185 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Master` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1345 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **88 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `PlanRequest.php`, `Vehicle`, `RequestStatus`, `ErpSyncRun`, `TripStatus`, `TokenLifetimeTest.php`, `RequestListQuery.php`, `Illuminate\Http\JsonResponse`, `DistributionPlan`, `FieldEventFactory`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `LocationsSchemaPgTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `FieldAssistSession`, `DistributionRequest`, `PlanGherkinGapsTest.php`, `FleetApiTest`, `PlanChangeTest`, `RequestQueueTest`, `RoleCutoverPgTest.php`, `PlanVersion`, `LocationApiTest`, `MultiRoleSodTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `FieldUpload`, `RoleChangeRequest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `CargoCompatibilityRule`, `LocationApiPgTest.php`, `PlanChangeRequest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `PlanChangeController`, `ConstraintEngineTest.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `ErrorFormatTest.php`, `FieldDevice`, `RequestQueueQaTest`, `PlanLifecycle.php`?**
  _High betweenness centrality (0.122) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `Role`, `PlanRequest.php`, `Vehicle`, `RequestStatus`, `RequestListQuery.php`, `DistributionPlan`, `LocationsSchemaPgTest`, `User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `DistributionRequest`, `ConstraintEngineTest`, `PlanGherkinGapsTest.php`, `PlanChangeTest`, `AppServiceProvider.php`, `RequestQueueTest`, `LocationApiTest`, `MultiRoleSodTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanGherkinGapsTest`, `CargoCompatibilityRule`, `LocationApiPgTest.php`, `RequestIntakeSchemaTest.php`, `ConstraintEngineTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `RequestQueueQaTest`, `PlanLifecycle.php`?**
  _High betweenness centrality (0.036) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Vehicle`, `PgHarnessTest.php`, `DowntimePermissionTest`, `DistributionValidationTest`, `CargoRuleMatrixTest`, `ConstraintEngineTest`, `FleetApiTest`, `PlanGherkinGapsTest.php`, `VehicleBlockMigrationTest`, `ErrorFormatTest`, `PlanChangeTest`, `ErrorCatalogueTest`, `PlanningSchemaTest`, `RequestQueueTest`, `LocationApiTest`, `MultiRoleSodTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ConstraintEngineTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._