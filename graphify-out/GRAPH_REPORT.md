# Graph Report - dms-t070  (2026-12-15)

## Corpus Check
- 456 files · ~419,579 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4911 nodes · 12098 edges · 202 communities (115 shown, 87 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 228 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `941da533`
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
- with
- LocationFactory.php
- Illuminate\Http\JsonResponse
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- App\Domain\Integrations\Models\ErpSyncRun
- AppServiceProvider.php
- ErpSyncServiceTest
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- .record
- FleetMasterDataTest
- Carbon\CarbonImmutable
- App\Models\User
- TestCase
- LocationsSchemaTest.php
- LocationMigrationTest
- PlanChangeKind
- pg.sh
- Icon
- PlanLifecycleTest
- Tests\Support\PgTestCase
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
- Vehicle.php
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
- Illuminate\Database\Eloquent\Factories\HasFactory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- LocationFormRequest
- Closure
- RequestIntakePgTest
- RbacSeeder.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- .fetchChanges
- ChangePasswordTest
- Illuminate\Database\Eloquent\Factories\Factory
- Queue.jsx
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- RoleCutoverPgTest.php
- CrewRoleReportTest
- .assertTriggerRefuses
- Illuminate\Foundation\Http\FormRequest
- 2026_12_05_150000_015_request_data_migration.php
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- ReadinessSchemaPgTest.php
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- Tests\TestCase
- RoleCutoverRollback.php
- Illuminate\Http\JsonResponse
- DistributionPlan
- ErpConnectionSecretTest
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
- RoleChangeController
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeSource
- 0001_01_01_000000_create_users_table.php
- 0001_01_01_000001_create_cache_table.php
- Trip
- Shipment
- UserAdminService.php
- RevokeAllTokensTest
- Reencrypt.php
- VehicleBlockMigrationTest
- scripts
- .withTwoOfEach
- .rawVehicle
- Tests\Support\PgTestCase
- env
- MultiRoleSodTest
- RuntimeException
- RoleAdminPgTest
- api.php
- Laravel\Sanctum\PersonalAccessToken
- AdminTestCase
- EncryptedColumns
- AdminChangeNotification
- .rcr
- ConstraintViolation
- ErpDocument
- TokenMigrationGuardPgTest
- 2026_12_05_270000_027_protect_role_admin_tables.php
- 2026_12_04_100000_create_fleet_tables.php
- .role
- Illuminate\Support\Facades\DB

## God Nodes (most connected - your core abstractions)
1. `User` - 252 edges
2. `DistributionRequest` - 121 edges
3. `DistributionPlan` - 99 edges
4. `Trip` - 68 edges
5. `TestCase` - 58 edges
6. `RoleChangeRequest` - 56 edges
7. `Vehicle` - 53 edges
8. `CrewMember` - 52 edges
9. `Icon()` - 51 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --calls--> `RequestLocation`  [INFERRED]
  backend/app/Domain/Integrations/Erp/Mapping/ErpRequestMapper.php → backend/app/Domain/Requests/Models/RequestLocation.php
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#2}()` --calls--> `RequestItem`  [INFERRED]
  backend/app/Domain/Integrations/Erp/Mapping/ErpRequestMapper.php → backend/app/Domain/Requests/Models/RequestItem.php
- `__construct()` --references--> `MockErpAdapter`  [EXTRACTED]
  backend/tests/Feature/Erp/ErpSyncServiceTest.php → backend/app/Domain/Integrations/Erp/Mock/MockErpAdapter.php

## Import Cycles
- None detected.

## Communities (202 total, 87 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilderApiTest, RequestQueueTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+1 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.11
Nodes (12): {closure#4}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (24): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+16 more)

### Community 7 - "PgTestCase"
Cohesion: 0.13
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.09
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
Cohesion: 0.03
Nodes (30): FieldEvent, FieldUpload, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#2}(), ErpSyncFailure, ErpSyncRunItem (+22 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.05
Nodes (19): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+11 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.11
Nodes (6): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}()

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
Nodes (4): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (7): PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestItemResource, RequestLocationResource, RequestWarningResource

### Community 37 - "DistributionRequest"
Cohesion: 0.05
Nodes (11): DistributionRequestController, CancelDistributionRequest, DistributionRequestResource, RequestAttachmentResource, DistributionRequest, AttachmentService, {closure#1}(), {closure#2}() (+3 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "Illuminate\Http\JsonResponse"
Cohesion: 0.13
Nodes (4): AuthController, ApiProblem, ErrorRenderer, {closure#4}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+25 more)

### Community 51 - "App\Domain\Integrations\Models\ErpSyncRun"
Cohesion: 0.07
Nodes (16): ErpCursor, ErpPage, ErpAdapterResolver, ErpSourceAdapter, ErpAdapterException, ErpOwnershipLost, ErpSyncInProgress, ErpFailureTracker (+8 more)

### Community 53 - "ErpSyncServiceTest"
Cohesion: 0.14
Nodes (3): MockErpAdapter, ErpSyncServiceTest, ErpConcurrencyPgTest

### Community 54 - "LocationApiTest"
Cohesion: 0.06
Nodes (10): SelectableLocation, ErrorFormatTest, POST /api/v1/_t/validate(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+2 more)

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 59 - ".record"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 61 - "Carbon\CarbonImmutable"
Cohesion: 0.08
Nodes (10): {closure#1}(), ErpLine, ErpPartner, ErpRejectedDocument, {closure#1}(), {closure#2}(), {closure#4}(), ErpPayloadMapper (+2 more)

### Community 62 - "App\Models\User"
Cohesion: 0.11
Nodes (19): RoleChangePolicy, DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}() (+11 more)

### Community 63 - "TestCase"
Cohesion: 0.03
Nodes (16): AuditLog, CrewMember, Vehicle, FleetPolicy, Department, ViolationCode, CrewMemberFactory, DmsSeeder (+8 more)

### Community 64 - "LocationsSchemaTest.php"
Cohesion: 0.11
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "PlanChangeKind"
Cohesion: 0.13
Nodes (7): StorePlanChangeRequest, StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "Tests\Support\PgTestCase"
Cohesion: 0.10
Nodes (3): ErpAppRolePgTest, {closure#2}(), ErpSyncFixtures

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
Cohesion: 0.05
Nodes (19): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, {closure#1}() (+11 more)

### Community 80 - "RoleChangeService"
Cohesion: 0.09
Nodes (13): {closure#3}(), {closure#1}(), ExpireRoleChanges, AdminNotifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}() (+5 more)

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
Cohesion: 0.17
Nodes (5): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.12
Nodes (6): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService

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

### Community 96 - "ErpSyncRun"
Cohesion: 0.09
Nodes (5): {closure#1}(), ErpConnection, ErpSyncCursor, ErpSyncRun, ErpFixtures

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
Cohesion: 0.05
Nodes (6): ErrorCatalogue, {closure#13}(), {closure#14}(), ErrorCatalogueTest, POST /api/v1/_c/validate(), ErrorCodeScanner

### Community 103 - "PlanChangeRequest"
Cohesion: 0.10
Nodes (15): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), PlanChangeService, PlanChangeStatus (+7 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.11
Nodes (12): {closure#1}(), Migration015Rollback, OperatorIdentity, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.05
Nodes (12): FieldDevice, FieldEventReview, AppSetting, Shift, DataMigrationLog, AppSettingFactory, DataMigrationLogFactory, FieldDeviceFactory (+4 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.10
Nodes (5): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, ProtectedRows, ReadinessFixtures

### Community 114 - "Location"
Cohesion: 0.06
Nodes (20): AuditLogger, LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}() (+12 more)

### Community 117 - "LocationFormRequest"
Cohesion: 0.12
Nodes (5): LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, LocationResource

### Community 118 - "Closure"
Cohesion: 0.10
Nodes (8): EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, CorrelationId, RejectMalformedJson, {closure#1}(), {closure#2}(), {closure#3}()

### Community 120 - "RbacSeeder.php"
Cohesion: 0.11
Nodes (8): {closure#1}(), Permission, RetiredRoles, Role, {closure#1}(), DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.11
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 124 - "ChangePasswordTest"
Cohesion: 0.13
Nodes (4): TokenIssuer, TokenRevoker, ChangePasswordTest, RoleRemovedTokenTest

### Community 125 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (9): CrewLeave, VehicleAttachment, CrewLeaveFactory, DistributionPlanFactory, DistributionRequestFactory, FieldEventFactory, RoleChangeRequestFactory, UserFactory (+1 more)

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
Nodes (5): RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff, report(), up()

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (11): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest, IndonesianMessages, {closure#1}(), IntakeRules, StoreDistributionRequest (+3 more)

### Community 133 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.15
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 141 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.08
Nodes (14): CrewRole, Crew, Driver, Helper, {closure#4}(), CrewMemberController, {closure#1}(), {closure#2}() (+6 more)

### Community 146 - "DistributionPlan"
Cohesion: 0.07
Nodes (8): {closure#2}(), PlanController, PlanResource, DistributionPlan, DistributionPlanPolicy, {closure#1}(), {closure#2}(), PlanBuilder

### Community 150 - ".message"
Cohesion: 0.11
Nodes (5): AdminProblem, RequestProblem, {closure#1}(), {closure#3}(), UrgentReason

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.20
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
Cohesion: 0.06
Nodes (8): UserAdminPolicy, PendingCredential, LocationPolicy, CargoCompatibilityRule, CargoCompatibilityRulePolicy, {closure#2}(), {closure#3}(), User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 166 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 167 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 169 - "Trip"
Cohesion: 0.07
Nodes (9): FieldEventDiscard, ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, Trip, FieldEventDiscardFactory, TripFactory (+1 more)

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (34): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}() (+26 more)

### Community 173 - "Reencrypt.php"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - ".withTwoOfEach"
Cohesion: 0.14
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 177 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "ConstraintViolation"
Cohesion: 0.17
Nodes (7): {closure#1}(), ConstraintRefusal, ConstraintViolation, RuleSeverity, Error, Warning, GET /api/v1/_c/rules()

### Community 203 - "ErpDocument"
Cohesion: 0.09
Nodes (8): ErpDocument, ErpOutcome, ErpRequestDraft, {closure#3}(), ErpRequestMapper, {closure#1}(), {closure#2}(), ErpDocumentProcessor

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 212 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (6): {closure#1}(), ErpPriorityTest, ErpRunLogTest, IntakeFixtures, LegacyGrants, RbacLists

## Knowledge Gaps
- **124 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Master` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1477 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **87 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `TripStatus`, `RequestListQuery.php`, `RoleCutoverRollback.php`, `Illuminate\Http\JsonResponse`, `DistributionPlan`, `Tests\TestCase`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `.message`, `LocationsSchemaPgTest`, `CrewMember`, `LocationApiPgTest.php`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `Trip`, `Illuminate\Http\JsonResponse`, `UserAdminService.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Shipment`, `FleetApiTest`, `RoleTablesSchemaTest.php`, `.withTwoOfEach`, `PlanChangeTest`, `AppServiceProvider.php`, `LocationApiTest`, `DbGrantsTest.php`, `RoleAdminPgTest`, `RetentionPathPgTest.php`, `App\Models\User`, `TestCase`, `LocationsSchemaTest.php`, `AdminTestCase`, `PlanChangeKind`, `AdminChangeNotification`, `Tests\Support\PgTestCase`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `RoleChangeService`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `Vehicle.php`, `ErpSyncRun`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `.userWith`, `Location`, `RbacSeeder.php`, `RequestQueueQaTest`, `ChangePasswordTest`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.139) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `Illuminate\Foundation\Http\FormRequest`, `PlanLifecycle.php`, `RequestStatus`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RequestListQuery.php`, `Illuminate\Http\JsonResponse`, `DistributionPlan`, `.message`, `.createDraft`, `LocationsSchemaPgTest`, `LocationApiPgTest.php`, `User`, `RequestIntakePgTest.php`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `LocationApiTest`, `App\Models\User`, `TestCase`, `LocationsSchemaTest.php`, `ErpDocument`, `PlanGherkinGapsTest`, `Illuminate\Support\Facades\DB`, `RequestIntakeSchemaTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Location`, `LocationFormRequest`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Should `PlanBuilderApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.14761904761904762 - nodes in this community are weakly interconnected._
- **Why does `CrewPiiMigrationTest` connect `CrewPiiMigrationTest` to `CrewPiiMigrationTest.php`, `Illuminate\Support\Facades\DB`, `TestCase`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.06722689075630252 - nodes in this community are weakly interconnected._