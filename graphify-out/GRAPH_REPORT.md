# Graph Report - dms-t050  (2026-12-14)

## Corpus Check
- 389 files · ~384,711 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4271 nodes · 10292 edges · 195 communities (105 shown, 90 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 156 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `9f8f81b9`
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
- composer.json
- require-dev
- scripts
- RbacCatalogueTest
- bootstrap/app.php
- RequestListQuery.php
- config
- .userWith
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- RunsRbacMatrix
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
- LocationFactory.php
- Closure
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- LocationController.php
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- FieldEvent
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- FieldTablesSchemaTest.php
- PlanBuilder.php
- Illuminate\Database\Eloquent\Relations\BelongsTo
- ErrorCodeScanner
- RoleChangeRequestFactory.php
- TestCase
- TripStatus
- LocationMigrationTest
- VehicleAvailability
- pg.sh
- Icon
- PlanLifecycleTest
- ShipmentStatus
- PlanChangeQaTest
- run.sh
- backend/package.json
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- PlanLifecycle.php
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- DbGrantsTest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- .withTwoOfEach
- api.php
- RoleTablesPgTest.php
- Queue.jsx
- PlanChangeKind
- PlanningAuthorizationTest
- ReadinessSchemaTest.php
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- ProtectedRows
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .record
- .erpConnection
- Illuminate\Routing\Controller
- App\Domain\Identity\Models\Role
- DistributionPlan
- 2026_12_05_220000_022_encrypt_crew_pii.php
- PlanChangeKind
- RoleAdminPgTest
- CrewPiiMigrationTest.php
- .userWithRole
- Vehicle
- VehicleBlockMigrationTest.php
- Queue.jsx
- LocationService
- 2026_12_05_190000_019_create_role_tables.php
- 2026_12_05_150000_015_request_data_migration.php
- ChangePasswordTest
- App\Models\User
- LocationType
- DbGrantsTest.php
- Illuminate\Support\Facades\Schema
- .as
- ConfirmRevalidationTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- AdminProblem
- Location
- ReadinessSchemaPgTest
- FieldDevice
- ErpSchemaPgTest
- .issueField
- DistributionRequestTest
- LocationFormRequest
- Illuminate\Http\JsonResponse
- DistributionRequestFactory.php
- FieldTablesPgTest
- 2026_12_05_270000_027_protect_role_admin_tables.php
- Illuminate\Support\Str
- VehicleAttachmentKind
- LocationsSchemaPgTest
- .row
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- Migration015Rollback
- AppServiceProvider
- RequestIntakePgTest.php
- 0001_01_01_000001_create_cache_table.php
- scripts
- AdminTestCase
- ErrorFormatTest
- DowntimePermissionTest
- FieldEventDiscard
- env
- ApiProblem
- ReadinessResourceType
- LocationProblem
- Shipment
- RequestQueueTest
- .rcr
- RbacLists.php
- PlanStatus
- scripts
- PrivilegedRolesConfigTest
- ErrorCatalogueTest
- RuntimeException
- 2026_12_03_050100_create_distribution_requests_tables.php
- PendingCredential
- AdminChangeNotification
- 0001_01_01_000002_create_jobs_table.php
- Illuminate\Support\Str
- RoleRemovedTokenTest
- TokenMigrationGuardPgTest
- Illuminate\Database\Seeder
- VehicleBlockOrigin
- .role
- PlanChangeSource

## God Nodes (most connected - your core abstractions)
1. `User` - 263 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 97 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `Vehicle` - 53 edges
7. `CrewMember` - 52 edges
8. `Icon()` - 51 edges
9. `RoleChangeRequest` - 50 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#42}()` --calls--> `FieldAssistSession`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldAssistSession.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php

## Import Cycles
- None detected.

## Communities (195 total, 90 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.06
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+3 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "User"
Cohesion: 0.07
Nodes (9): FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy (+1 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (19): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+11 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, PgRequirement, PgTestCase

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 12 - "RbacCatalogueTest"
Cohesion: 0.11
Nodes (3): PermissionCatalogue, {closure#1}(), RbacCatalogueTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.13
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.05
Nodes (13): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestPriority, High, Low, Normal (+5 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 22 - "RunsRbacMatrix"
Cohesion: 0.09
Nodes (5): PlanningRbacMatrixTest, RbacMatrix, RouteRbacMatrixTest, RunsRbacMatrix, TokenAbilityMatrixTest

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (9): CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, StoreDistributionRequest, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "Closure"
Cohesion: 0.10
Nodes (10): EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, SelectableLocation, CorrelationId, RejectMalformedJson, report(), up() (+2 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (6): FieldAssistSession, RoleMigrationBatch, {closure#2}(), {closure#4}(), FieldAssistSessionFactory, RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+20 more)

### Community 48 - "LocationController.php"
Cohesion: 0.13
Nodes (6): {closure#4}(), {closure#5}(), LocationController, UpdateLocationRequest, LocationResource, LocationKey

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "FieldEvent"
Cohesion: 0.09
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 54 - "LocationApiTest"
Cohesion: 0.08
Nodes (7): CrewRoleReportTest, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "PlanBuilder.php"
Cohesion: 0.11
Nodes (6): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence, {closure#1}(), {closure#2}()

### Community 60 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.03
Nodes (28): FieldUpload, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure (+20 more)

### Community 63 - "TestCase"
Cohesion: 0.05
Nodes (11): AuditLog, Department, Role, RequestType, DmsSeeder, CargoRuleHseGateTest, ExampleTest, MultiRoleSodTest (+3 more)

### Community 64 - "TripStatus"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), TripStatus, Assigned, Cancelled, Closed (+7 more)

### Community 66 - "VehicleAvailability"
Cohesion: 0.07
Nodes (20): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+12 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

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

### Community 79 - "VehicleBlock"
Cohesion: 0.12
Nodes (5): VehicleBlockType, Downtime, Maintenance, VehicleBlock, VehicleBlockFactory

### Community 80 - "PlanLifecycle.php"
Cohesion: 0.10
Nodes (12): {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}() (+4 more)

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
Cohesion: 0.16
Nodes (6): ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning, GET /api/v1/_t/rules()

### Community 87 - "DbGrantsTest"
Cohesion: 0.13
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.09
Nodes (4): {closure#3}(), CrewPii, CrewPiiMigrationTest, CrewPiiPgTest

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "PlanChangeKind"
Cohesion: 0.12
Nodes (11): CrewRole, Crew, Driver, Helper, {closure#1}(), {closure#2}(), CrewMemberRequest, {closure#1}() (+3 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.08
Nodes (19): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+11 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "ProtectedRows"
Cohesion: 0.06
Nodes (9): AppendOnlyTriggerTest, AttributionFkTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, RetentionPathPgTest, ProtectedRows (+1 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (19): FieldEventReview, AppSetting, CrewLeave, Shift, TripReadinessWarning, VehicleAttachment, DataMigrationLog, AppSettingFactory (+11 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - ".record"
Cohesion: 0.11
Nodes (11): {closure#1}(), ExpireRoleChanges, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), RoleChangeService (+3 more)

### Community 113 - ".erpConnection"
Cohesion: 0.12
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 114 - "Illuminate\Routing\Controller"
Cohesion: 0.10
Nodes (9): AuditLogger, {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, LocationMigrationController, LocationMigrationTool, CargoCompatibilityRuleController (+1 more)

### Community 115 - "App\Domain\Identity\Models\Role"
Cohesion: 0.08
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), LegacyGrants

### Community 118 - "DistributionPlan"
Cohesion: 0.13
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 119 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.17
Nodes (8): OperatorIdentity, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 120 - "PlanChangeKind"
Cohesion: 0.09
Nodes (14): StorePlanChangeRequest, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle (+6 more)

### Community 124 - "Vehicle"
Cohesion: 0.05
Nodes (13): Vehicle, {closure#1}(), ViolationCode, CargoCompatibilityRule, {closure#1}(), CargoClass, Fragile, General (+5 more)

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "LocationService"
Cohesion: 0.17
Nodes (6): LocationSource, Master, Migration, RequestForm, RequestLocationController, LocationService

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 131 - "App\Models\User"
Cohesion: 0.10
Nodes (18): {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 132 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.14
Nodes (5): {closure#1}(), Migration013Rollback, RevokeAllTokens, CloseSetupMode, {closure#1}()

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "Location"
Cohesion: 0.16
Nodes (5): Location, {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}()

### Community 143 - ".issueField"
Cohesion: 0.18
Nodes (3): TokenIssuer, TokenRevoker, TokenLifetimeTest

### Community 145 - "LocationFormRequest"
Cohesion: 0.21
Nodes (3): LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest

### Community 146 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (8): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, AdminNotifier, UserAdminService, AuthController

### Community 149 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - ".row"
Cohesion: 0.27
Nodes (8): {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.07
Nodes (6): TripAssignmentHistory, CrewMember, PlanVersion, CrewMemberFactory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 166 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 167 - "ApiProblem"
Cohesion: 0.19
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 169 - "LocationProblem"
Cohesion: 0.33
Nodes (3): LocationProblem, {closure#1}(), GET /api/v1/_t/loc/{case}()

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (27): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#2}(), {closure#3}() (+19 more)

### Community 172 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 174 - "PlanStatus"
Cohesion: 0.25
Nodes (6): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 184 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 189 - "Illuminate\Database\Seeder"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 191 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 193 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Customer` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1354 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **90 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `ChangePasswordTest`, `Illuminate\Support\Facades\Schema`, `RequestStatus`, `.as`, `ConfirmRevalidationTest`, `PgHarnessTest.php`, `Location`, `AdminProblem`, `FieldDevice`, `RequestListQuery.php`, `.issueField`, `.userWith`, `DistributionRequestTest`, `Illuminate\Http\JsonResponse`, `DistributionRequestFactory.php`, `Illuminate\Support\Str`, `LocationsSchemaPgTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `FieldEventDiscard`, `DistributionValidationTest`, `Shipment`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanStatus`, `FleetApiTest`, `PlanChangeTest`, `LocationsSchemaTest.php`, `AppServiceProvider.php`, `FieldEvent`, `LocationApiTest`, `AdminChangeNotification`, `RequestQueueQaTest`, `PlanBuilder.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RoleChangeRequestFactory.php`, `TestCase`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `PlanLifecycle.php`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `PlanChangeKind`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.record`, `App\Domain\Identity\Models\Role`, `ErrorFormatTest.php`, `PlanChangeKind`, `Vehicle`, `LocationService`?**
  _High betweenness centrality (0.161) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `TestCase` to `PlanBuilderApiTest`, `PgHarnessTest.php`, `DistributionRequestTest`, `.row`, `TripAssignmentHistory`, `ErrorFormatTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `Shipment`, `RequestQueueTest`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `LocationsSchemaTest.php`, `PlanChangeTest`, `LocationApiTest`, `RequestQueueQaTest`, `PlanBuilder.php`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `Vehicle`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.040) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.05897435897435897 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `User`, `RequestStatus`, `PgHarnessTest.php`, `Location`, `RequestListQuery.php`, `DistributionRequestTest`, `DistributionRequestFactory.php`, `LocationsSchemaPgTest`, `.row`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `RequestQueueTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `LocationsSchemaTest.php`, `LocationApiTest`, `RequestQueueQaTest`, `PlanBuilder.php`, `TestCase`, `VehicleAvailability`, `PlanGherkinGapsTest`, `PlanLifecycle.php`, `RequestIntakeSchemaTest.php`, `PlanChangeKind`, `PlanChangeRequest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Vehicle`, `LocationService`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._