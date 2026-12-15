# Graph Report - dms-t064  (2026-12-15)

## Corpus Check
- 422 files · ~403,081 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4684 nodes · 11248 edges · 224 communities (126 shown, 98 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 180 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d2548651`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- api
- PlanLifecycle.php
- RequestStatus
- Illuminate\Database\QueryException
- RbacCatalogueTest
- composer.json
- require-dev
- scripts
- .userWithRole
- Illuminate\Database\Eloquent\Model
- RequestListQuery.php
- config
- RoleCutover
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- FieldUpload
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
- Throwable
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- App\Domain\Identity\Models\Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest
- VehicleController.php
- ErrorCodeScanner
- App\Models\User
- Illuminate\Foundation\Testing\RefreshDatabase
- Illuminate\Database\Eloquent\Factories\Factory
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
- UserAdminController.php
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- PlanChangeController
- ErpSyncRun
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- .of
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
- ErrorFormatTest.php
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
- RoleChangePolicy
- CrewRoleReportTest
- .as
- Illuminate\Validation\Rule
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeService
- ReadinessSchemaPgTest
- Trip
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- Illuminate\Http\JsonResponse
- DistributionPlan
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- CrewMember
- backend/vite.config.js
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- scripts
- .as
- CutoverScenario.php
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeSource
- ApiProblem
- 0001_01_01_000001_create_cache_table.php
- TripReadinessWarning
- Shipment
- Vehicle
- PlanConstraintChecker.php
- Reencrypt.php
- VehicleBlockMigrationTest
- scripts
- .withTwoOfEach
- ErrorFormatTest
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- PlanGherkinGapsTest.php
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- ReadinessSchemaPgTest.php
- RbacCatalogueTest.php
- AppServiceProvider
- AdminTestCase
- PlanChangeRequest
- EncryptedColumns
- AdminChangeNotification
- LocationApiPgTest.php
- FleetMasterDataTest
- .rcr
- 2026_12_05_150000_015_request_data_migration.php
- VehicleFactory.php
- RuntimeException
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- bootstrap/app.php
- 2026_12_04_100000_create_fleet_tables.php
- VehicleAttachmentTest
- .attach
- .role
- TokenLifetimeTest.php
- LocationApiTest.php
- ConstraintViolation
- RequestPriority
- 0001_01_01_000000_create_users_table.php
- VehicleBlockType
- VehicleOwnership
- PlanSnapshot
- .rawVehicle
- PendingCredentialsPgTest
- 2026_12_05_120000_012_crew_role_report.php

## God Nodes (most connected - your core abstractions)
1. `User` - 260 edges
2. `DistributionRequest` - 93 edges
3. `DistributionPlan` - 92 edges
4. `Vehicle` - 81 edges
5. `RoleChangeRequest` - 56 edges
6. `TestCase` - 56 edges
7. `Icon()` - 51 edges
8. `Trip` - 48 edges
9. `CrewMember` - 46 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#3}()` --references--> `Vehicle`  [EXTRACTED]
  backend/database/factories/VehicleFactory.php → backend/app/Domain/Fleet/Models/Vehicle.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php

## Import Cycles
- None detected.

## Communities (224 total, 98 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+1 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.12
Nodes (12): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+4 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (21): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+13 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.11
Nodes (4): PgHarnessTest, TokenMigrationGuardPgTest, PgRequirement, PgTestCase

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
Cohesion: 0.21
Nodes (3): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (18): AuditLog, Permission, Role, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ChecklistItemChange, TripCheckIn (+10 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.10
Nodes (3): {closure#15}(), {closure#19}(), {closure#20}()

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

### Community 22 - "FieldUpload"
Cohesion: 0.10
Nodes (6): FieldUpload, {closure#10}(), TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (9): CargoCompatibilityRuleResource, {closure#1}(), {closure#2}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (6): FieldAssistSession, RoleMigrationBatch, ChecklistItem, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+25 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "App\Domain\Identity\Models\Role"
Cohesion: 0.07
Nodes (7): {closure#1}(), PendingCredential, {closure#1}(), {closure#2}(), {closure#3}(), UserFactory, {closure#1}()

### Community 54 - "LocationApiTest"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.05
Nodes (16): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#13}(), {closure#24}() (+8 more)

### Community 62 - "App\Models\User"
Cohesion: 0.20
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.04
Nodes (19): Department, ViolationCode, CargoCompatibilityRule, {closure#1}(), PlanVersion, CargoClass, Fragile, General (+11 more)

### Community 64 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (9): CrewLeave, Shift, AppSettingFactory, CrewLeaveFactory, DistributionPlanFactory, DistributionRequestFactory, ShiftFactory, ShipmentFactory (+1 more)

### Community 66 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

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

### Community 79 - "VehicleBlock"
Cohesion: 0.11
Nodes (6): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlock, VehicleBlockFactory

### Community 80 - "RoleChangeService"
Cohesion: 0.13
Nodes (11): {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+3 more)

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
Cohesion: 0.20
Nodes (4): {closure#28}(), {closure#29}(), PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 87 - "UserAdminController.php"
Cohesion: 0.13
Nodes (5): RoleChangeController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 95 - "PlanChangeController"
Cohesion: 0.11
Nodes (3): PlanChangeController, PlanChangeResource, StorePlanChangeRequest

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

### Community 103 - ".of"
Cohesion: 0.18
Nodes (9): {closure#1}(), {closure#2}(), {closure#5}(), PlanChangeService, PlanChangeStatus, Approved, Cancelled, Pending (+1 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "App\Domain\Identity\Models\Role"
Cohesion: 0.07
Nodes (4): {closure#1}(), RoleCutoverRollback, {closure#3}(), RoleMapping

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.11
Nodes (12): {closure#1}(), Migration015Rollback, OperatorIdentity, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (11): FieldEventReview, AppSetting, {closure#1}(), {closure#2}(), {closure#1}(), VehicleAttachment, DataMigrationLog, DataMigrationLogFactory (+3 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.14
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.04
Nodes (28): LocationSource, Master, Migration, RequestForm, LocationType, Customer, Other, ProjectSite (+20 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.10
Nodes (4): LocationProblem, {closure#1}(), ConstraintRefusal, ApiProblem

### Community 118 - "Closure"
Cohesion: 0.15
Nodes (6): {closure#1}(), EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, CorrelationId, RejectMalformedJson

### Community 119 - "FieldDevice"
Cohesion: 0.18
Nodes (3): FieldDevice, FieldDeviceFactory, {closure#41}()

### Community 120 - "RbacSeeder.php"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.10
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.15
Nodes (3): TokenIssuer, ChangePasswordTest, RoleRemovedTokenTest

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - ".rotateKeys"
Cohesion: 0.18
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 131 - ".as"
Cohesion: 0.14
Nodes (3): DowntimeTest, ExpiryEditAuditTest, VehicleApiTest

### Community 132 - "Illuminate\Validation\Rule"
Cohesion: 0.06
Nodes (19): CrewRole, Crew, Driver, Helper, {closure#2}(), CrewMemberRequest, {closure#2}(), {closure#1}() (+11 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "RoleChangeService"
Cohesion: 0.13
Nodes (6): {closure#1}(), ExpireRoleChanges, RoleAdminController, AdminNotifier, RoleChangeService, UserAdminService

### Community 141 - "Trip"
Cohesion: 0.11
Nodes (4): FieldEventDiscard, Trip, FieldEventDiscardFactory, TripFactory

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.07
Nodes (11): AuditLogger, {closure#4}(), CrewMemberController, CrewMemberResource, VehicleDocumentController, AuthController, LocationMigrationController, {closure#1}() (+3 more)

### Community 146 - "DistributionPlan"
Cohesion: 0.07
Nodes (13): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, {closure#2}(), PlanController (+5 more)

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.10
Nodes (3): RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff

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
Cohesion: 0.09
Nodes (5): TripAssignmentHistory, CrewMember, CrewMemberFactory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 158 - "User"
Cohesion: 0.07
Nodes (8): FleetPolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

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
Cohesion: 0.21
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.05
Nodes (16): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#5}(), {closure#7}() (+8 more)

### Community 171 - "Vehicle"
Cohesion: 0.09
Nodes (8): {closure#25}(), Vehicle, VehicleAvailability, VehicleProblem, {closure#2}(), VehicleBlockService, VehicleExpiryService, VehicleNotifier

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.11
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#5}()

### Community 173 - "Reencrypt.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - ".withTwoOfEach"
Cohesion: 0.15
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 181 - "UserAdminService.php"
Cohesion: 0.15
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 184 - "PlanGherkinGapsTest.php"
Cohesion: 0.12
Nodes (5): {closure#2}(), {closure#3}(), {closure#1}(), {closure#6}(), {closure#7}()

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.14
Nodes (5): {closure#26}(), {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 194 - "PlanChangeRequest"
Cohesion: 0.24
Nodes (5): PlanChangeDecided, PlanChangeRequested, {closure#3}(), {closure#4}(), PlanChangeRequest

### Community 197 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 198 - "FleetMasterDataTest"
Cohesion: 0.14
Nodes (3): AvailabilityRedactionTest, VehicleTestCase, FleetMasterDataTest

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.19
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

### Community 204 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 213 - "LocationApiTest.php"
Cohesion: 0.25
Nodes (5): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}(), {closure#3}(), {closure#7}()

### Community 214 - "ConstraintViolation"
Cohesion: 0.31
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 215 - "RequestPriority"
Cohesion: 0.33
Nodes (5): RequestPriority, High, Low, Normal, Urgent

### Community 216 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 217 - "VehicleBlockType"
Cohesion: 0.40
Nodes (4): VehicleBlockType, Downtime, Maintenance, {closure#1}()

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Cancelled` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1474 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **98 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `RoleChangePolicy`, `PlanBuilderApiTest`, `Illuminate\Validation\Rule`, `PlanLifecycle.php`, `RequestStatus`, `RoleChangeService`, `Illuminate\Database\Eloquent\Model`, `Trip`, `RequestListQuery.php`, `FieldEvent`, `Illuminate\Http\JsonResponse`, `DistributionPlan`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `FieldUpload`, `AdminProblem`, `LocationsSchemaPgTest`, `CrewMember`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `.as`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `.withTwoOfEach`, `AppServiceProvider.php`, `UserAdminService.php`, `App\Domain\Identity\Models\Role`, `DbGrantsTest.php`, `RequestQueueTest`, `DistributionRequestTest`, `RoleAdminPgTest`, `FieldTablesPgTest.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Illuminate\Database\Eloquent\Factories\Factory`, `AdminTestCase`, `PlanChangeRequest`, `RbacCatalogueTest.php`, `AdminChangeNotification`, `LocationApiPgTest.php`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `VehicleBlock`, `RoleChangeService`, `TokenLifetimeTest.php`, `LocationApiTest.php`, `UserAdminController.php`, `FleetDetailSchemaPgTest.php`, `PlanSnapshot`, `RequestIntakeSchemaTest.php`, `PlanChangeController`, `ErpSyncRun`, `ErrorCatalogueTest.php`, `.of`, `App\Domain\Identity\Models\Role`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `Location`, `ErrorFormatTest.php`, `FieldDevice`, `RequestQueueQaTest`, `ChangePasswordTest`, `Illuminate\Support\Str`?**
  _High betweenness centrality (0.178) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `Vehicle` to `PlanBuilderApiTest`, `.as`, `Illuminate\Validation\Rule`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Model`, `Trip`, `Illuminate\Http\JsonResponse`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `User`, `PlanConstraintChecker.php`, `ConstraintEngineTest`, `AppServiceProvider.php`, `PlanGherkinGapsTest.php`, `VehicleController.php`, `PlanChangeTest.php`, `VehicleAvailability.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Illuminate\Database\Eloquent\Factories\Factory`, `PlanChangeRequest`, `VehicleFactory.php`, `PlanGherkinGapsTest`, `VehicleBlock`, `VehicleAttachmentTest`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `RbacSeeder.php`, `Illuminate\Support\Str`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.06722689075630252 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Illuminate\Database\QueryException`, `DistributionValidationTest`, `ConstraintEngineTest`, `VehicleBlockMigrationTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `LocationApiTest.php`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `Illuminate\Support\Str`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._