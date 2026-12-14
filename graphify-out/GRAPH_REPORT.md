# Graph Report - dms-t059  (2026-12-14)

## Corpus Check
- 397 files · ~387,140 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4304 nodes · 10523 edges · 192 communities (105 shown, 87 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 164 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4290d8c1`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- AdminUserDetail.jsx
- User
- RequestStatus
- PgHarnessTest.php
- composer.json
- require-dev
- scripts
- .userWithRole
- Illuminate\Validation\ValidationException
- RequestListQuery.php
- config
- .userWith
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- App\Domain\Identity\Models\Role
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
- Closure
- RoleTablesSchemaTest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- Location
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider
- FieldEvent
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestQueueQaTest
- DistributionPlan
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
- Illuminate\Routing\Controller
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
- RoleChangeRequest
- RoleTablesPgTest.php
- Queue.jsx
- CrewRole
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- ProtectedRows
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .record
- .erpConnection
- App\Models\User
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- PlanController
- 2026_12_05_220000_022_encrypt_crew_pii.php
- PlanChangeController
- RoleAdminPgTest
- CrewPiiMigrationTest.php
- VehicleBlockMigrationTest
- RbacCatalogueTest
- Illuminate\Support\Str
- ChangePasswordTest
- UserAdminService.php
- 2026_12_05_190000_019_create_role_tables.php
- 2026_12_05_150000_015_request_data_migration.php
- CrewRoleReportTest.php
- Illuminate\Support\Facades\DB
- ConfirmRevalidationTest
- .as
- RoleChangeService
- AdminTestCase
- 2026_12_05_130000_013_locations_from_request_stops.php
- AdminProblem
- ReadinessSchemaPgTest
- FieldEventReview
- ErpSchemaPgTest
- LocationApiPgTest.php
- DistributionRequestTest
- PlanVersion
- Illuminate\Http\JsonResponse
- FieldTablesPgTest
- 2026_12_05_270000_027_protect_role_admin_tables.php
- Illuminate\Database\QueryException
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- CrewPii
- api.php
- RequestIntakePgTest.php
- 0001_01_01_000001_create_cache_table.php
- scripts
- .rawVehicle
- ApiProblem
- DowntimePermissionTest
- PlanRequest.php
- env
- ApiProblem
- TripReadinessWarning
- AttributionFkTest
- Shipment
- CrewPiiPgTest
- RetentionPathPgTest
- RbacLists.php
- ErrorFormatTest
- scripts
- RequestQueueTest
- CrewLeave
- ErrorCatalogueTest
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- RoleChangeService.php
- AdminChangeNotification
- TokenMigrationGuardPgTest
- FleetMasterDataTest
- VehicleBlockOrigin
- VehicleBlockType
- Illuminate\Database\Seeder
- TokenLifetimeTest.php
- PlanChangeSource

## God Nodes (most connected - your core abstractions)
1. `User` - 263 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 97 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `Icon()` - 55 edges
7. `api()` - 54 edges
8. `Vehicle` - 53 edges
9. `CrewMember` - 52 edges
10. `RoleChangeRequest` - 50 edges

## Surprising Connections (you probably didn't know these)
- `Layout()` --indirect_call--> `roleLabel()`  [INFERRED]
  frontend/src/components/Layout.jsx → frontend/src/labels.js
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php

## Import Cycles
- None detected.

## Communities (192 total, 87 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (54): ConstraintPanel(), ViolationList(), CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL (+46 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.06
Nodes (11): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+3 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (18): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+10 more)

### Community 4 - "AdminUserDetail.jsx"
Cohesion: 0.11
Nodes (50): updateUser(), ApiError(), BANNER, Banner(), Dialog(), EmptyView(), ErrorState(), Field() (+42 more)

### Community 5 - "User"
Cohesion: 0.06
Nodes (11): Vehicle, FleetPolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, {closure#2}(), DistributionRequest, DistributionRequestPolicy (+3 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (19): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+11 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.11
Nodes (4): PgHarnessTest, TokenLifetimePgTest, PgRequirement, PgTestCase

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

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (17): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+9 more)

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

### Community 22 - "App\Domain\Identity\Models\Role"
Cohesion: 0.07
Nodes (6): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#2}(), LegacyGrants

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (9): CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.16
Nodes (29): PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase(), ChangeItem(), ChangeList() (+21 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "Closure"
Cohesion: 0.08
Nodes (10): {closure#1}(), EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, {closure#15}(), CorrelationId, RejectMalformedJson, {closure#1}() (+2 more)

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (6): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, VehicleFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+20 more)

### Community 48 - "Location"
Cohesion: 0.06
Nodes (13): LocationProblem, {closure#4}(), {closure#5}(), LocationController, RequestLocationController, LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest (+5 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "FieldEvent"
Cohesion: 0.11
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 54 - "LocationApiTest"
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.09
Nodes (5): DistributionPlan, DistributionPlanPolicy, {closure#1}(), {closure#2}(), PlanBuilder

### Community 60 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.03
Nodes (27): FieldUpload, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure (+19 more)

### Community 63 - "TestCase"
Cohesion: 0.04
Nodes (21): AuditLog, CrewMember, Department, Role, {closure#1}(), ViolationCode, CargoCompatibilityRule, {closure#1}() (+13 more)

### Community 64 - "TripStatus"
Cohesion: 0.08
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 66 - "VehicleAvailability"
Cohesion: 0.06
Nodes (19): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+11 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.13
Nodes (52): AdminOnly(), App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout() (+44 more)

### Community 70 - "Illuminate\Routing\Controller"
Cohesion: 0.10
Nodes (8): {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, CrewMemberResource, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}()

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
Cohesion: 0.10
Nodes (31): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, buildQuery(), cancelChange(), changePassword() (+23 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 80 - "PlanLifecycle.php"
Cohesion: 0.10
Nodes (13): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+5 more)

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

### Community 87 - "DbGrantsTest"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 95 - ".withTwoOfEach"
Cohesion: 0.15
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 96 - "RoleChangeRequest"
Cohesion: 0.14
Nodes (3): RoleChangeController, RoleChangePolicy, RoleChangeRequest

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.07
Nodes (44): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, DIRECTIONS, LOCATION_ROLES, pick() (+36 more)

### Community 99 - "CrewRole"
Cohesion: 0.10
Nodes (11): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, StopRole, Delivery, Depot (+3 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.09
Nodes (17): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+9 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "ProtectedRows"
Cohesion: 0.13
Nodes (5): AppendOnlyTriggerTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (15): {closure#1}(), {closure#4}(), Migration013Rollback, {closure#1}(), Migration015Rollback, RevokeAllTokens, {closure#10}(), {closure#3}() (+7 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (16): FieldDevice, AppSetting, Shift, VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewMemberFactory, DataMigrationLogFactory (+8 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - ".record"
Cohesion: 0.30
Nodes (7): {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#6}(), {closure#7}()

### Community 114 - "App\Models\User"
Cohesion: 0.13
Nodes (18): {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.09
Nodes (5): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}(), {closure#3}(), {closure#7}()

### Community 119 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.17
Nodes (8): OperatorIdentity, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.07
Nodes (3): ChangeNotApplicable, {closure#5}(), {closure#6}()

### Community 124 - "RbacCatalogueTest"
Cohesion: 0.11
Nodes (3): PermissionCatalogue, {closure#1}(), RbacCatalogueTest

### Community 125 - "Illuminate\Support\Str"
Cohesion: 0.05
Nodes (3): FieldEventDiscard, FieldEventDiscardFactory, FieldEventFactory

### Community 127 - "UserAdminService.php"
Cohesion: 0.14
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 130 - "CrewRoleReportTest.php"
Cohesion: 0.13
Nodes (3): report(), up(), CrewRoleReportTest

### Community 132 - "Illuminate\Support\Facades\DB"
Cohesion: 0.05
Nodes (20): AuditLogger, LocationSource, Master, Migration, RequestForm, LocationType, Customer, Other (+12 more)

### Community 135 - "RoleChangeService"
Cohesion: 0.14
Nodes (4): {closure#1}(), ExpireRoleChanges, AdminNotifier, RoleChangeService

### Community 136 - "AdminTestCase"
Cohesion: 0.20
Nodes (3): AdminListsTest, AdminTestCase, RoleRemovedTokenTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 141 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 143 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 146 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (7): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService, AuthController

### Community 149 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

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

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 163 - "ApiProblem"
Cohesion: 0.18
Nodes (6): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning, ApiProblem

### Community 165 - "PlanRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 166 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 167 - "ApiProblem"
Cohesion: 0.21
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (26): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#2}(), {closure#3}() (+18 more)

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 180 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 181 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 186 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 188 - "VehicleBlockType"
Cohesion: 0.50
Nodes (3): VehicleBlockType, Downtime, Maintenance

### Community 189 - "Illuminate\Database\Seeder"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 193 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Customer` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1356 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **87 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `AppServiceProvider.php`, `Illuminate\Support\Facades\DB`, `ConfirmRevalidationTest`, `RequestStatus`, `RoleChangeService`, `.as`, `AdminProblem`, `FieldEventReview`, `RequestListQuery.php`, `LocationApiPgTest.php`, `.userWith`, `PlanVersion`, `Illuminate\Http\JsonResponse`, `DistributionRequestTest`, `App\Domain\Identity\Models\Role`, `Illuminate\Database\QueryException`, `MultiRoleSodTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Closure`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `FleetApiTest`, `Location`, `CrewLeave`, `PlanChangeTest`, `Illuminate\Support\Facades\Route`, `RequestQueueTest`, `RoleChangeService.php`, `AdminChangeNotification`, `RequestQueueQaTest`, `DistributionPlan`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `TokenLifetimeTest.php`, `TestCase`, `RoleChangeRequestFactory.php`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `PlanLifecycle.php`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `.withTwoOfEach`, `RoleChangeRequest`, `CrewRole`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.record`, `ErrorFormatTest.php`, `Illuminate\Support\Str`, `ChangePasswordTest`, `UserAdminService.php`?**
  _High betweenness centrality (0.168) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.09624537281861449 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `User` to `PlanBuilderApiTest`, `Illuminate\Support\Facades\DB`, `RequestStatus`, `RequestListQuery.php`, `LocationApiPgTest.php`, `DistributionRequestTest`, `Illuminate\Database\QueryException`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `PlanRequest.php`, `DistributionValidationTest`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `Location`, `RequestQueueTest`, `LocationApiTest`, `RequestQueueQaTest`, `DistributionPlan`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `TestCase`, `PlanGherkinGapsTest`, `PlanLifecycle.php`, `RequestIntakeSchemaTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `ErrorFormatTest.php`, `UserAdminService.php`?**
  _High betweenness centrality (0.043) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.05897435897435897 - nodes in this community are weakly interconnected._
- **Why does `FieldTablesSchemaTest` connect `FieldTablesSchemaTest` to `FleetMasterDataTest`, `Illuminate\Database\Eloquent\Relations\HasMany`, `FieldTablesPgTest`, `FieldTablesSchemaTest.php`, `TestCase`?**
  _High betweenness centrality (0.041) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.14035087719298245 - nodes in this community are weakly interconnected._