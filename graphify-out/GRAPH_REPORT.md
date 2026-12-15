# Graph Report - dms-t062  (2026-12-15)

## Corpus Check
- 410 files · ~404,596 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4542 nodes · 10904 edges · 206 communities (107 shown, 99 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 173 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `1830f112`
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
- PgTestCase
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
- RequestIntakePgTest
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
- DbGrantsTest
- Illuminate\Support\Facades\Route
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- .record
- Tests\TestCase
- RoleCutoverRollbackTest.php
- App\Models\User
- Illuminate\Foundation\Testing\RefreshDatabase
- rehearse.sh
- LocationMigrationTest
- PlanChangeApplier.php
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
- LocationApiPgTest.php
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- Illuminate\Support\Str
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Illuminate\Validation\Rule
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- .record
- FieldDevice
- App\Domain\Identity\Models\Role
- 2026_12_05_150000_015_request_data_migration.php
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- VehicleBlockMigrationTest.php
- Queue.jsx
- .rotateKeys
- Tests\Support\PgTestCase
- RoleChangeRequest
- CrewRoleReportTest
- RoleChangeService.php
- PlanRequest.php
- CrewPiiPgTest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Illuminate\Support\Facades\Schema
- Location
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- Tests\TestCase
- FieldEvent
- Illuminate\Http\JsonResponse
- PlanBuilder.php
- FieldTablesPgTest
- RoleCutoverPgTest.php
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
- DowntimePermissionTest
- ErpSchemaTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- .hash
- FieldEventFactory.php
- Trip
- Vehicle
- Reencrypt
- RuntimeException
- 0001_01_01_000002_create_jobs_table.php
- scripts
- .withTwoOfEach
- ErrorFormatTest
- VehicleBlockOrigin
- Tests\Support\PgTestCase
- RequestQueueTest
- PlanVersion
- env
- DistributionPlan
- MultiRoleSodTest
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- PlanSnapshot
- .rawVehicle
- AppServiceProvider
- AdminTestCase
- FieldEventDiscard
- EncryptedColumns
- AdminChangeNotification
- 2026_12_04_000000_add_distribution_validation_fields.php
- FleetMasterDataTest
- .rcr
- TokenLifetimePgTest
- Illuminate\Support\Facades\DB
- 2026_12_03_050200_create_audit_outbox_tables.php
- .role
- TokenLifetimeTest.php

## God Nodes (most connected - your core abstractions)
1. `User` - 274 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 97 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `RoleChangeRequest` - 56 edges
7. `Vehicle` - 53 edges
8. `CrewMember` - 52 edges
9. `Icon()` - 51 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php

## Import Cycles
- None detected.

## Communities (206 total, 99 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.11
Nodes (13): {closure#1}(), ConstraintRefusal, {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}() (+5 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (24): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+16 more)

### Community 7 - "PgTestCase"
Cohesion: 0.14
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
Cohesion: 0.18
Nodes (4): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (23): Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun (+15 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (9): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#19}(), {closure#20}() (+1 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.14
Nodes (5): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover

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

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (12): EnforcePasswordChange, RequireTokenAbility, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, CorrelationId (+4 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (9): FieldAssistSession, Department, RoleMigrationBatch, {closure#2}(), {closure#4}(), DistributionRequestFactory, FieldAssistSessionFactory, RoleMigrationBatchFactory (+1 more)

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.06
Nodes (39): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+31 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.09
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - ".record"
Cohesion: 0.10
Nodes (13): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+5 more)

### Community 62 - "App\Models\User"
Cohesion: 0.13
Nodes (18): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+10 more)

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.03
Nodes (23): AuditLog, CrewMember, Vehicle, RetiredRoles, Role, {closure#6}(), ViolationCode, {closure#5}() (+15 more)

### Community 64 - "rehearse.sh"
Cohesion: 0.22
Nodes (16): cleanup(), DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, free_mb() (+8 more)

### Community 66 - "PlanChangeApplier.php"
Cohesion: 0.06
Nodes (16): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, {closure#11}(), {closure#2}(), {closure#7}() (+8 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 71 - "PlanChangeQaTest"
Cohesion: 0.14
Nodes (3): PlanChangeQaTest, {closure#1}(), RequestQueueQaTest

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

### Community 80 - "RoleChangeService"
Cohesion: 0.16
Nodes (6): {closure#1}(), ExpireRoleChanges, AdminNotifier, {closure#1}(), RoleChangeService, {closure#7}()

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
Cohesion: 0.12
Nodes (9): {closure#8}(), {closure#9}(), VehicleAvailability, ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning (+1 more)

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.13
Nodes (7): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService, AuthController

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.08
Nodes (10): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+2 more)

### Community 95 - "LocationApiPgTest.php"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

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
Nodes (7): ErrorCatalogue, {closure#13}(), {closure#14}(), ErrorCatalogueTest, GET /api/v1/_c/rules(), POST /api/v1/_c/validate(), ErrorCodeScanner

### Community 103 - "PlanChangeRequest"
Cohesion: 0.08
Nodes (21): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+13 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.11
Nodes (12): {closure#1}(), Migration015Rollback, OperatorIdentity, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+4 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (23): FieldEventReview, ReadinessResourceType, Crew, Vehicle, AppSetting, CrewLeave, Shift, TripReadinessWarning (+15 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.19
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Illuminate\Validation\Rule"
Cohesion: 0.06
Nodes (10): VehicleOwnership, Own, Rental, Vendor, {closure#1}(), LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest (+2 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.09
Nodes (4): PasswordNotContainingEmail, SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - ".record"
Cohesion: 0.36
Nodes (5): {closure#3}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#6}()

### Community 119 - "FieldDevice"
Cohesion: 0.18
Nodes (3): FieldDevice, FieldDeviceFactory, {closure#41}()

### Community 120 - "App\Domain\Identity\Models\Role"
Cohesion: 0.08
Nodes (6): {closure#1}(), RoleMapping, {closure#1}(), {closure#2}(), {closure#3}(), RbacLists

### Community 121 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.12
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

### Community 131 - "RoleChangeService.php"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#5}(), {closure#1}(), {closure#3}(), {closure#4}(), PendingCredential

### Community 132 - "PlanRequest.php"
Cohesion: 0.14
Nodes (10): StopRole, Delivery, Depot, Pickup, Return, ServicePoint, {closure#1}(), {closure#2}() (+2 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "Location"
Cohesion: 0.05
Nodes (27): AuditLogger, LocationSource, Master, Migration, RequestForm, LocationType, Customer, Other (+19 more)

### Community 141 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 144 - "FieldEvent"
Cohesion: 0.12
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (10): {closure#4}(), CrewMemberController, {closure#1}(), {closure#2}(), CrewMemberRequest, CrewMemberResource, LocationMigrationController, LocationMigrationTool (+2 more)

### Community 146 - "PlanBuilder.php"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 149 - "RoleCutoverPgTest.php"
Cohesion: 0.07
Nodes (5): RevokeAllTokens, RoleCutoverSignoffCommand, CloseSetupMode, {closure#1}(), RoleCutoverSignoff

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

### Community 158 - "User"
Cohesion: 0.07
Nodes (9): FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy (+1 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 170 - "Trip"
Cohesion: 0.04
Nodes (18): FieldUpload, {closure#10}(), {closure#4}(), {closure#7}(), {closure#10}(), {closure#7}(), {closure#8}(), {closure#9}() (+10 more)

### Community 171 - "Vehicle"
Cohesion: 0.06
Nodes (13): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), CargoCompatibilityRule, {closure#1}(), CargoClass, Fragile (+5 more)

### Community 173 - "RuntimeException"
Cohesion: 0.08
Nodes (3): {closure#1}(), ChangeNotApplicable, ReencryptRefused

### Community 174 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 178 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DistributionPlan"
Cohesion: 0.10
Nodes (4): {closure#2}(), PlanController, PlanResource, DistributionPlan

### Community 191 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 197 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 205 - "Illuminate\Support\Facades\DB"
Cohesion: 0.10
Nodes (10): {closure#1}(), {closure#2}(), report(), up(), createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger() (+2 more)

### Community 206 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **129 isolated node(s):** `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` (+124 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1441 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **99 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `RoleChangeRequest`, `PlanBuilderApiTest`, `RoleChangeService.php`, `PlanLifecycle.php`, `RequestStatus`, `Location`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `TripStatus`, `Tests\TestCase`, `Illuminate\Http\JsonResponse`, `PlanBuilder.php`, `RoleCutoverPgTest.php`, `AdminProblem`, `LocationsSchemaPgTest`, `CrewMember`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `.as`, `DistributionValidationTest`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `FieldEventFactory.php`, `Trip`, `Vehicle`, `Illuminate\Database\Eloquent\Relations\HasMany`, `RoleTablesSchemaTest.php`, `FleetApiTest`, `PlanChangeTest`, `RequestQueueTest`, `PlanVersion`, `Illuminate\Support\Facades\Route`, `LocationApiTest`, `DbGrantsTest.php`, `DistributionRequestTest`, `RoleAdminPgTest`, `MultiRoleSodTest`, `Tests\TestCase`, `RoleCutoverRollbackTest.php`, `PlanSnapshot`, `Illuminate\Foundation\Testing\RefreshDatabase`, `AdminTestCase`, `FieldEventDiscard`, `PlanChangeApplier.php`, `AdminChangeNotification`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `Illuminate\Support\Facades\DB`, `PlanGherkinGapsTest`, `VehicleBlock`, `RoleChangeService`, `TokenLifetimeTest.php`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `LocationApiPgTest.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `ErrorFormatTest.php`, `.record`, `FieldDevice`, `App\Domain\Identity\Models\Role`, `ChangePasswordTest`?**
  _High betweenness centrality (0.177) - this node is a cross-community bridge._
- **What connects `DB_CONNECTION`, `DB_HOST`, `DB_PORT` to the rest of the system?**
  _129 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionPlan` connect `DistributionPlan` to `PlanRequest.php`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Model`, `TripStatus`, `Illuminate\Http\JsonResponse`, `PlanBuilder.php`, `User`, `Trip`, `Vehicle`, `ConstraintEngineTest`, `PlanningSchemaTest`, `PlanChangeTest`, `PlanSnapshot`, `Illuminate\Foundation\Testing\RefreshDatabase`, `App\Models\User`, `PlanChangeApplier.php`, `PlanChangeQaTest`, `App\Domain\Planning\Models\Trip`, `PlanChangeApplier`, `PlanChangeRequest`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.06951871657754011 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `PgTestCase`, `Location`, `DowntimePermissionTest`, `DistributionValidationTest`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `ErrorFormatTest`, `PlanChangeTest`, `RequestQueueTest`, `LocationApiTest`, `MultiRoleSodTest`, `DistributionRequestTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.032) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._