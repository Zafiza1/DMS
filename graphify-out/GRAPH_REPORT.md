# Graph Report - dms-t056  (2026-12-15)

## Corpus Check
- 422 files · ~408,042 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4666 nodes · 11319 edges · 212 communities (118 shown, 94 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 179 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2f533499`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- PlanLifecycle.php
- RequestStatus
- PgTestCase
- RbacCatalogueTest
- composer.json
- require-dev
- scripts
- .userWithRole
- Illuminate\Database\Eloquent\Relations\BelongsTo
- RequestListQuery.php
- config
- RoleCutover
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- .createDraft
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- DistributionRequest
- PlanDetail.jsx
- FleetDetailSchemaTest.php
- with
- LocationFactory.php
- CrewMemberRequest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- AuthController.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- .record
- Tests\TestCase
- ErrorCodeScanner
- App\Models\User
- Illuminate\Foundation\Testing\RefreshDatabase
- LocationsSchemaTest.php
- LocationMigrationTest
- PlanChangeKind
- pg.sh
- Icon
- PlanLifecycleTest
- RoleChangeRequestFactory.php
- PlanChangeQaTest
- run.sh
- backend/package.json
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- RoleChangeService
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- Illuminate\Http\JsonResponse
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- Vehicle
- ErpSyncRun
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- App\Domain\Identity\Models\Role
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- Closure
- FieldDevice
- RbacSeeder.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- Queue.jsx
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- RoleCutoverPgTest.php
- CrewRoleReportTest
- PlanChangeApplier.php
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- ReadinessSchemaPgTest.php
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- Tests\TestCase
- FieldEvent
- Illuminate\Http\JsonResponse
- DistributionPlan
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- .message
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- CrewMember
- backend/vite.config.js
- LocationApiPgTest.php
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- scripts
- .as
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeSource
- ApiProblem
- 0001_01_01_000001_create_cache_table.php
- TripReadinessWarning
- Shipment
- ConstraintEngineTest.php
- Illuminate\Support\Str
- Reencrypt.php
- VehicleBlockMigrationTest
- scripts
- .withTwoOfEach
- ErrorFormatTest
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- Illuminate\Database\Eloquent\Model
- env
- CargoRuleMatrixTest
- MultiRoleSodTest
- RuntimeException
- RoleAdminPgTest
- api.php
- Shift
- 2026_12_03_050000_create_identity_tables.php
- App\Domain\Identity\Models\Role
- AdminTestCase
- FieldEventDiscard
- EncryptedColumns
- UserAdminService
- SelectableLocation
- Illuminate\Support\Facades\Route
- .rcr
- CrewLeave
- ConstraintViolation
- ApprovalAction
- TokenMigrationGuardPgTest
- 2026_12_05_270000_027_protect_role_admin_tables.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- 2026_12_04_100000_create_fleet_tables.php
- 2026_12_05_250000_025_users_must_change_password.php
- .role
- Illuminate\Support\Facades\DB

## God Nodes (most connected - your core abstractions)
1. `User` - 254 edges
2. `DistributionRequest` - 120 edges
3. `DistributionPlan` - 99 edges
4. `Trip` - 68 edges
5. `TestCase` - 58 edges
6. `RoleChangeRequest` - 56 edges
7. `Vehicle` - 53 edges
8. `CrewMember` - 52 edges
9. `Icon()` - 51 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#11}()` --references--> `RequestStatus`  [EXTRACTED]
  backend/app/Domain/Requests/Http/Queries/RequestListQuery.php → backend/app/Domain/Requests/Enums/RequestStatus.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#10}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (212 total, 94 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.07
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.10
Nodes (13): {closure#1}(), ConstraintRefusal, {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}() (+5 more)

### Community 6 - "RequestStatus"
Cohesion: 0.10
Nodes (15): {closure#8}(), RequestStatus, Cancelled, Closed, Draft, InProgress, InReview, Planned (+7 more)

### Community 7 - "PgTestCase"
Cohesion: 0.13
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.10
Nodes (3): PermissionCatalogue, {closure#1}(), RbacCatalogueTest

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

### Community 13 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (12): FieldUpload, TripStop, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, RequestAttachment (+4 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (12): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestPriority, High, Low, Normal (+4 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.12
Nodes (5): CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, RoleMapping

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 22 - ".createDraft"
Cohesion: 0.06
Nodes (5): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest, IntakeFixtures

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (8): PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource

### Community 37 - "DistributionRequest"
Cohesion: 0.08
Nodes (9): DistributionRequestController, DistributionRequestResource, DistributionRequest, {closure#1}(), {closure#2}(), IntakeService, RequestService, RequestWarnings (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.08
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.09
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+17 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 59 - ".record"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 62 - "App\Models\User"
Cohesion: 0.13
Nodes (18): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+10 more)

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.13
Nodes (5): DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest, TestCase

### Community 64 - "LocationsSchemaTest.php"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 66 - "PlanChangeKind"
Cohesion: 0.10
Nodes (11): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, StopRole, Delivery, Depot (+3 more)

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

### Community 78 - "PlanGherkinGapsTest"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}(), PlanGherkinGapsTest

### Community 79 - "VehicleBlock"
Cohesion: 0.09
Nodes (9): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, VehicleBlock (+1 more)

### Community 80 - "RoleChangeService"
Cohesion: 0.09
Nodes (13): {closure#3}(), {closure#1}(), ExpireRoleChanges, RoleChangeController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}() (+5 more)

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
Cohesion: 0.13
Nodes (6): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, Trip, GET /api/v1/_t/rules()

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.12
Nodes (7): {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, AuthController, RequestLocationController, StoreRequestLocationRequest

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

### Community 95 - "Vehicle"
Cohesion: 0.06
Nodes (6): CrewMember, Vehicle, FleetPolicy, CrewMemberFactory, TripFactory, VehicleFactory

### Community 96 - "ErpSyncRun"
Cohesion: 0.07
Nodes (6): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}(), {closure#20}() (+9 more)

### Community 102 - "ErrorCatalogueTest.php"
Cohesion: 0.10
Nodes (3): ViolationCode, GET /api/v1/_c/rules(), POST /api/v1/_c/validate()

### Community 103 - "PlanChangeRequest"
Cohesion: 0.08
Nodes (16): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+8 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (13): FieldEventReview, AppSetting, VehicleAttachment, DataMigrationLog, AppSettingFactory, DataMigrationLogFactory, DistributionPlanFactory, DistributionRequestFactory (+5 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.11
Nodes (5): AppendOnlyTriggerTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.05
Nodes (21): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+13 more)

### Community 118 - "Closure"
Cohesion: 0.09
Nodes (11): {closure#1}(), EnforcePasswordChange, RequireTokenAbility, {closure#15}(), CorrelationId, RejectMalformedJson, {closure#1}(), {closure#2}() (+3 more)

### Community 120 - "RbacSeeder.php"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.10
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - ".rotateKeys"
Cohesion: 0.18
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "RoleCutoverPgTest.php"
Cohesion: 0.08
Nodes (6): RevokeAllTokens, RoleCutoverCommand, RoleCutoverSignoffCommand, {closure#1}(), RoleCutoverRollback, RoleCutoverSignoff

### Community 131 - "PlanChangeApplier.php"
Cohesion: 0.12
Nodes (7): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#9}(), TripJob

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (12): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest, CancelDistributionRequest, IndonesianMessages, {closure#1}(), IntakeRules (+4 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.16
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 141 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (8): {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, CrewMemberResource, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}()

### Community 146 - "DistributionPlan"
Cohesion: 0.06
Nodes (13): AuditLogger, {closure#1}(), LocationMigrationTool, {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#1}() (+5 more)

### Community 150 - ".message"
Cohesion: 0.10
Nodes (7): AdminProblem, RequestProblem, AttachmentService, {closure#1}(), {closure#3}(), {closure#2}(), UrgentReason

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.19
Nodes (3): RoleCutoverPgTest, RoleCutoverRollbackTest, CutoverScenario

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "CrewMember"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 157 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 158 - "User"
Cohesion: 0.07
Nodes (8): RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 166 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 167 - "ApiProblem"
Cohesion: 0.29
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.06
Nodes (16): {closure#8}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#10}(), {closure#5}() (+8 more)

### Community 171 - "ConstraintEngineTest.php"
Cohesion: 0.11
Nodes (8): {closure#1}(), CargoCompatibilityRule, CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas

### Community 173 - "Reencrypt.php"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - ".withTwoOfEach"
Cohesion: 0.16
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 181 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.05
Nodes (15): AuditLog, Department, PendingCredential, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#1}() (+7 more)

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 191 - "2026_12_03_050000_create_identity_tables.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}()

### Community 192 - "App\Domain\Identity\Models\Role"
Cohesion: 0.11
Nodes (6): {closure#1}(), TokenValidity, Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 196 - "UserAdminService"
Cohesion: 0.10
Nodes (4): RoleAdminController, AdminChangeNotification, AdminNotifier, UserAdminService

### Community 197 - "SelectableLocation"
Cohesion: 0.24
Nodes (4): PasswordNotContainingEmail, SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "ConstraintViolation"
Cohesion: 0.31
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 202 - "ApprovalAction"
Cohesion: 0.29
Nodes (6): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 212 - "Illuminate\Support\Facades\DB"
Cohesion: 0.08
Nodes (3): TokenRevoker, {closure#2}(), RbacLists

## Knowledge Gaps
- **124 isolated node(s):** `Draft`, `Submitted`, `InReview`, `Validated`, `Revision` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1444 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **94 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `RoleCutoverPgTest.php`, `PlanBuilderApiTest`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RequestListQuery.php`, `TripStatus`, `FieldEvent`, `Tests\TestCase`, `DistributionPlan`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `LocationsSchemaPgTest`, `CrewMember`, `LocationApiPgTest.php`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `.as`, `Illuminate\Http\Request`, `Shipment`, `ConstraintEngineTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Support\Str`, `FleetApiTest`, `RoleTablesSchemaTest.php`, `.withTwoOfEach`, `PlanChangeTest`, `AppServiceProvider.php`, `Illuminate\Database\Eloquent\Model`, `AuthController.php`, `LocationApiTest`, `DbGrantsTest.php`, `RequestQueueTest`, `RoleAdminPgTest`, `Tests\TestCase`, `Illuminate\Foundation\Testing\RefreshDatabase`, `App\Domain\Identity\Models\Role`, `AdminTestCase`, `FieldEventDiscard`, `PlanChangeKind`, `UserAdminService`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `CrewLeave`, `ProtectedRows.php`, `PlanGherkinGapsTest`, `VehicleBlock`, `RoleChangeService`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `Vehicle`, `ErpSyncRun`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `Location`, `ErrorFormatTest.php`, `Closure`, `FieldDevice`, `RequestQueueQaTest`, `ChangePasswordTest`?**
  _High betweenness centrality (0.173) - this node is a cross-community bridge._
- **What connects `Draft`, `Submitted`, `InReview` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `Illuminate\Foundation\Http\FormRequest`, `PlanLifecycle.php`, `RequestStatus`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RequestListQuery.php`, `DistributionPlan`, `.message`, `.createDraft`, `LocationsSchemaPgTest`, `LocationApiPgTest.php`, `User`, `RequestIntakePgTest.php`, `ConstraintEngineTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `Illuminate\Support\Str`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Model`, `LocationApiTest`, `App\Models\User`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanGherkinGapsTest`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\JsonResponse`, `RequestIntakeSchemaTest.php`, `ErpSyncRun`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.045) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.06896551724137931 - nodes in this community are weakly interconnected._
- **Why does `DistributionPlan` connect `DistributionPlan` to `PlanChangeApplier.php`, `Illuminate\Foundation\Http\FormRequest`, `PlanLifecycle.php`, `TripStatus`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `User`, `Illuminate\Http\Request`, `Shipment`, `ConstraintEngineTest.php`, `ConstraintEngineTest`, `PlanChangeTest`, `Illuminate\Database\Eloquent\Model`, `CargoRuleMatrixTest`, `App\Models\User`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanChangeKind`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `App\Domain\Planning\Models\Trip`, `PlanChangeApplier`, `Vehicle`, `PlanChangeRequest`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._