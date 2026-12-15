# Graph Report - dms-t063  (2026-12-15)

## Corpus Check
- 416 files · ~403,440 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4634 nodes · 11199 edges · 219 communities (115 shown, 104 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 184 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `5ca6ca85`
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
- Illuminate\Database\QueryException
- Shipment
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
- Illuminate\Database\Eloquent\Relations\BelongsTo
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
- CrewMemberRequest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- UserFactory.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- .record
- Tests\TestCase
- PlanGherkinGapsTest
- ErpSyncRun
- Illuminate\Support\Facades\DB
- CargoClass
- LocationMigrationTest
- LocationController.php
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
- RoleChangeService.php
- Illuminate\Database\Eloquent\Builder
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
- RbacCatalogueTest
- PlanChangeController
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- App\Models\User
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
- .as
- PlanningRbacMatrixTest
- Closure
- FieldDevice
- RbacSeeder.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- VehicleBlockMigrationTest.php
- Queue.jsx
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- RbacCatalogueTest.php
- CrewRoleReportTest
- Role
- PlanRequest.php
- .record
- Migration013Rollback
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Trip
- bootstrap/app.php
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- Illuminate\Routing\Controller
- DistributionPlan
- Shift
- FieldTablesPgTest
- Tests\Support\PgTestCase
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
- Illuminate\Console\Command
- DowntimePermissionTest
- ErpSchemaTest
- TokenLifetimeTest
- .hash
- 0001_01_01_000001_create_cache_table.php
- TripReadinessWarning
- PlanChangeApplier.php
- Vehicle
- RoleChangeRequest
- Reencrypt.php
- VehicleBlockMigrationTest
- scripts
- .withTwoOfEach
- ErrorFormatTest
- RoleCutoverRollback.php
- Tests\Support\PgTestCase
- RequestQueueTest
- PlanChangeRequest
- env
- PasswordNotContainingEmail
- TripCancelTest
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- ConstraintViolation
- PlanSnapshot.php
- Laravel\Sanctum\PersonalAccessToken
- AdminTestCase
- CargoRuleHseGateTest
- EncryptedColumns
- AdminChangeNotification
- 2026_12_04_000000_add_distribution_validation_fields.php
- FleetMasterDataTest
- .rcr
- RequestPriority
- PrivilegedRolesConfigTest
- CodeSequence
- 2026_12_05_270000_027_protect_role_admin_tables.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- 2026_12_04_100000_create_fleet_tables.php
- 2026_12_05_250000_025_users_must_change_password.php
- ReencryptCoverageTest
- .role
- RoleRemovedTokenTest
- TokenMigrationGuardPgTest
- TokenLifetimePgTest
- RevokeAllTokensTest
- 2026_12_05_120000_012_crew_role_report.php

## God Nodes (most connected - your core abstractions)
1. `User` - 247 edges
2. `DistributionRequest` - 86 edges
3. `DistributionPlan` - 80 edges
4. `Trip` - 64 edges
5. `TestCase` - 58 edges
6. `RoleChangeRequest` - 55 edges
7. `Icon()` - 51 edges
8. `Vehicle` - 48 edges
9. `CrewMember` - 47 edges
10. `CrewPiiMigrationTest` - 46 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php

## Import Cycles
- None detected.

## Communities (219 total, 104 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.20
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.09
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.07
Nodes (17): PlanEditorTrail, {closure#1}(), {closure#4}(), TripPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#2}() (+9 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (20): AuditLogger, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+12 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, PgRequirement

### Community 8 - "Shipment"
Cohesion: 0.11
Nodes (8): {closure#11}(), {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), Shipment, {closure#19}()

### Community 9 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 10 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 11 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.05
Nodes (17): Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, PlanChangeSource, DriverException, Planner (+9 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.12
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

### Community 22 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.05
Nodes (10): FieldUpload, TripStop, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, FieldUploadFactory (+2 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (10): CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, RequestListQuery, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+2 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.23
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (8): FieldAssistSession, RoleMigrationBatch, {closure#2}(), {closure#4}(), DistributionRequestFactory, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+20 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 59 - ".record"
Cohesion: 0.09
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 60 - "Tests\TestCase"
Cohesion: 0.04
Nodes (8): {closure#13}(), {closure#1}(), {closure#5}(), {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}(), LegacyGrants

### Community 62 - "ErpSyncRun"
Cohesion: 0.08
Nodes (5): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRunItem, ErpFixtures

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.04
Nodes (7): {closure#4}(), AuditLog, DmsSeeder, ExampleTest, RealLoginTest, PgTestCase, TestCase

### Community 64 - "CargoClass"
Cohesion: 0.06
Nodes (16): VehicleRequest, LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse (+8 more)

### Community 66 - "LocationController.php"
Cohesion: 0.05
Nodes (21): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+13 more)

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

### Community 79 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.06
Nodes (14): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, {closure#1}() (+6 more)

### Community 80 - "RoleChangeService"
Cohesion: 0.20
Nodes (4): AdminNotifier, {closure#1}(), {closure#2}(), RoleChangeService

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
Cohesion: 0.18
Nodes (5): {closure#1}(), ConstraintRefusal, PlanConstraintChecker, GET /api/v1/_c/rules(), GET /api/v1/_t/rules()

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (7): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService, AuthController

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

### Community 96 - "PlanChangeController"
Cohesion: 0.13
Nodes (3): PlanChangeController, PlanChangeResource, StorePlanChangeRequest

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
Nodes (7): ViolationCode, ErrorCatalogue, {closure#13}(), {closure#14}(), ErrorCatalogueTest, POST /api/v1/_c/validate(), ErrorCodeScanner

### Community 103 - "App\Models\User"
Cohesion: 0.07
Nodes (29): {closure#2}(), {closure#3}(), {closure#5}(), PlanChangeService, PlanChangeStatus, Approved, Cancelled, Pending (+21 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.23
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (16): FieldEventDiscard, FieldEventReview, AppSetting, CrewLeave, VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewLeaveFactory (+8 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.15
Nodes (4): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows, ReadinessFixtures

### Community 118 - "Closure"
Cohesion: 0.21
Nodes (5): {closure#1}(), EnforcePasswordChange, RequireTokenAbility, CorrelationId, RejectMalformedJson

### Community 120 - "RbacSeeder.php"
Cohesion: 0.13
Nodes (6): RetiredRoles, PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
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

### Community 131 - "Role"
Cohesion: 0.07
Nodes (7): {closure#1}(), PendingCredential, Role, PlanVersion, {closure#1}(), {closure#2}(), {closure#3}()

### Community 132 - "PlanRequest.php"
Cohesion: 0.07
Nodes (20): CrewRole, Crew, Driver, Helper, PlanStatus, Active, Cancelled, Draft (+12 more)

### Community 133 - ".record"
Cohesion: 0.36
Nodes (5): {closure#3}(), {closure#3}(), {closure#6}(), {closure#6}(), {closure#7}()

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "Trip"
Cohesion: 0.22
Nodes (4): {closure#8}(), {closure#9}(), {closure#7}(), Trip

### Community 139 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 141 - "TripStatus"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), TripStatus, Assigned, Cancelled, Closed (+7 more)

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Routing\Controller"
Cohesion: 0.10
Nodes (8): {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, CrewMemberResource, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}()

### Community 146 - "DistributionPlan"
Cohesion: 0.08
Nodes (7): {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder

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
Cohesion: 0.06
Nodes (11): FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, {closure#1}(), CargoCompatibilityRule, CargoCompatibilityRulePolicy, DistributionPlanPolicy (+3 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - "Illuminate\Console\Command"
Cohesion: 0.09
Nodes (5): RevokeAllTokens, RoleCutoverSignoffCommand, {closure#1}(), ExpireRoleChanges, RoleCutoverSignoff

### Community 166 - "TokenLifetimeTest"
Cohesion: 0.22
Nodes (3): TokenIssuer, TokenRevoker, TokenLifetimeTest

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "PlanChangeApplier.php"
Cohesion: 0.07
Nodes (11): {closure#10}(), {closure#4}(), {closure#8}(), {closure#7}(), {closure#10}(), {closure#5}(), {closure#7}(), {closure#8}() (+3 more)

### Community 171 - "Vehicle"
Cohesion: 0.11
Nodes (3): Vehicle, TripFactory, VehicleFactory

### Community 173 - "Reencrypt.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - ".withTwoOfEach"
Cohesion: 0.16
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 181 - "PlanChangeRequest"
Cohesion: 0.28
Nodes (3): PlanChangeDecided, PlanChangeRequested, PlanChangeRequest

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "PasswordNotContainingEmail"
Cohesion: 0.24
Nodes (4): PasswordNotContainingEmail, SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 184 - "TripCancelTest"
Cohesion: 0.13
Nodes (4): PlanAuditTest, MultiRoleSodTest, TripCancelTest, PlanFixtures

### Community 188 - "api.php"
Cohesion: 0.08
Nodes (3): TripController, AssignTripRequest, GET /request-types()

### Community 190 - "ConstraintViolation"
Cohesion: 0.31
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 191 - "PlanSnapshot.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), PlanSnapshot

### Community 197 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 202 - "RequestPriority"
Cohesion: 0.33
Nodes (5): RequestPriority, High, Low, Normal, Urgent

### Community 204 - "CodeSequence"
Cohesion: 0.15
Nodes (3): {closure#1}(), LocationMigrationTool, CodeSequence

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Cancelled` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1452 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **104 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `RbacCatalogueTest.php`, `PlanBuilderApiTest`, `Role`, `PlanRequest.php`, `.record`, `RequestStatus`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `FieldEvent`, `DistributionPlan`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `AdminProblem`, `CrewMember`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `Illuminate\Http\Request`, `DistributionValidationTest`, `TokenLifetimeTest`, `LocationFactory.php`, `Vehicle`, `Illuminate\Database\Eloquent\Relations\HasMany`, `RoleChangeRequest`, `FleetApiTest`, `RoleTablesSchemaTest.php`, `.withTwoOfEach`, `RoleCutoverRollback.php`, `RequestQueueTest`, `DbGrantsTest.php`, `DistributionRequestTest`, `RoleAdminPgTest`, `Tests\TestCase`, `RetentionPathPgTest.php`, `ErpSyncRun`, `PlanSnapshot.php`, `Illuminate\Support\Facades\DB`, `AdminTestCase`, `LocationController.php`, `CargoRuleHseGateTest`, `AdminChangeNotification`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `RoleChangeService.php`, `Illuminate\Database\Eloquent\Builder`, `RoleChangeService`, `ConstraintEngineTest.php`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `ErrorCatalogueTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `.as`, `ErrorFormatTest.php`, `FieldDevice`, `RequestQueueQaTest`, `ChangePasswordTest`?**
  _High betweenness centrality (0.132) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `Trip` connect `Trip` to `PlanBuilderApiTest`, `Role`, `PlanLifecycle.php`, `Shipment`, `TripStatus`, `Illuminate\Database\Eloquent\Model`, `FieldEvent`, `DistributionPlan`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `CrewMember`, `TripReadinessWarning`, `PlanChangeApplier.php`, `Vehicle`, `ConstraintEngineTest`, `PlanningSchemaTest`, `.record`, `Illuminate\Support\Facades\DB`, `PlanSnapshot.php`, `App\Domain\Planning\Models\Trip`, `ConstraintEngineTest.php`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.08695652173913043 - nodes in this community are weakly interconnected._
- **Why does `ReadinessSchemaTest` connect `ReadinessSchemaTest` to `ReadinessSchemaTest.php`, `ReadinessSchemaPgTest`, `FieldTablesPgTest`, `Tests\TestCase`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._