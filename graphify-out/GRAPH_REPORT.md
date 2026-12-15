# Graph Report - dms-t060  (2026-12-15)

## Corpus Check
- 429 files · ~410,898 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4819 nodes · 11531 edges · 212 communities (119 shown, 93 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 183 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f18867db`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- api
- DistributionPlan
- RequestStatus
- Illuminate\Database\QueryException
- ErpSyncRun
- composer.json
- require-dev
- scripts
- RbacCatalogueTest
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
- bootstrap/app.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- .record
- CodeSequence
- App\Domain\Identity\Models\Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- PlanChangeTest
- FieldTablesSchemaTest.php
- VehicleController.php
- App\Models\User
- ErrorFormatTest.php
- Illuminate\Foundation\Testing\RefreshDatabase
- T060TriggersPgTest
- LocationMigrationTest
- T060GrantsPgTest
- pg.sh
- Icon
- PlanLifecycleTest
- Queue.jsx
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
- RoleChangeRequest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- FieldDevice
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ReadinessSchemaTest.php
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
- ConstraintViolation
- Closure
- .hash
- T060RetentionPgTest
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- T060CutoverPgTest
- FieldEventReview
- Reencrypt.php
- 2026_12_05_190000_019_create_role_tables.php
- CrewRoleReportTest
- .as
- Illuminate\Validation\Rule
- TripJobStatus
- CrewLeave
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Illuminate\Http\JsonResponse
- ReadinessSchemaPgTest
- UserAdminService
- ErpSchemaPgTest
- LocationType
- FieldEvent
- CrewMemberController.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Illuminate\Support\Facades\DB
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- CargoCompatibilityRule
- backend/vite.config.js
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- MultiRoleSodTest
- .as
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeSource
- 2026_12_03_050200_create_audit_outbox_tables.php
- 0001_01_01_000001_create_cache_table.php
- TripReadinessWarning
- Shipment
- App\Support\Errors\ApiProblem
- PlanConstraintChecker.php
- scripts
- VehicleBlockMigrationTest
- VehicleBlockOrigin
- .withTwoOfEach
- ErrorFormatTest
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- 2026_12_05_250000_025_users_must_change_password.php
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- VehicleApiPgTest
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- T060MigrationRoundTripPgTest
- AppServiceProvider
- RoleRemovedTokenTest
- scripts
- AdminChangeNotification
- LocationApiPgTest.php
- UserFactory.php
- .rcr
- Illuminate\Console\Command
- 2026_12_05_150000_015_request_data_migration.php
- Vehicle
- RoleCutoverRollbackTest.php
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- Role
- 2026_12_04_100000_create_fleet_tables.php
- .role
- VehicleOwnership
- .rawVehicle

## God Nodes (most connected - your core abstractions)
1. `User` - 260 edges
2. `DistributionRequest` - 93 edges
3. `DistributionPlan` - 92 edges
4. `Vehicle` - 86 edges
5. `TestCase` - 56 edges
6. `RoleChangeRequest` - 56 edges
7. `Icon()` - 51 edges
8. `Trip` - 48 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `CrewMember` - 45 edges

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

## Communities (212 total, 93 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "DistributionPlan"
Cohesion: 0.05
Nodes (25): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, {closure#2}(), PlanController (+17 more)

### Community 6 - "RequestStatus"
Cohesion: 0.06
Nodes (23): AuditLogger, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+15 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.09
Nodes (5): PgHarnessTest, TokenLifetimePgTest, TokenMigrationGuardPgTest, PgRequirement, PgTestCase

### Community 8 - "ErpSyncRun"
Cohesion: 0.08
Nodes (5): ErpConnection, ErpSyncCursor, ErpSyncRun, ErpSyncRunItem, ErpFixtures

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
Cohesion: 0.07
Nodes (8): TokenRevoker, PermissionCatalogue, {closure#1}(), AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest, RbacCatalogueTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (22): AuditLog, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpSyncFailure, {closure#1}(), ChecklistItem (+14 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (7): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.12
Nodes (6): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, RoleMapping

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
Cohesion: 0.05
Nodes (12): PlanChangeController, PlanChangeResource, {closure#1}(), {closure#2}(), DistributionRequestController, RequestListQuery, DistributionRequestResource, RequestApprovalResource (+4 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (6): FieldAssistSession, Department, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+18 more)

### Community 50 - ".record"
Cohesion: 0.32
Nodes (6): {closure#3}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#6}(), {closure#7}()

### Community 51 - "CodeSequence"
Cohesion: 0.17
Nodes (3): LocationMigrationController, LocationMigrationTool, CodeSequence

### Community 53 - "App\Domain\Identity\Models\Role"
Cohesion: 0.04
Nodes (6): CloseSetupMode, {closure#1}(), {closure#1}(), {closure#1}(), LegacyGrants, RbacLists

### Community 54 - "LocationApiTest"
Cohesion: 0.14
Nodes (4): {closure#1}(), {closure#5}(), {closure#6}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.03
Nodes (26): VehicleBlockType, Downtime, Maintenance, VehicleStatus, Assigned, Available, Downtime, Maintenance (+18 more)

### Community 60 - "App\Models\User"
Cohesion: 0.07
Nodes (20): VehicleTestCase, FleetMasterDataTest, T060MigrationRoundTripSqliteTest, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}() (+12 more)

### Community 61 - "ErrorFormatTest.php"
Cohesion: 0.09
Nodes (5): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}(), {closure#3}(), {closure#7}()

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.06
Nodes (5): CargoRuleHseGateTest, ExampleTest, RealLoginTest, RevokeAllTokensTest, TestCase

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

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
Cohesion: 0.08
Nodes (6): VehicleBlock, RetiredRoles, VehicleBlockFactory, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 80 - "RoleChangeService"
Cohesion: 0.19
Nodes (5): {closure#1}(), ExpireRoleChanges, {closure#1}(), {closure#2}(), RoleChangeService

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.12
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "App\Domain\Planning\Models\Trip"
Cohesion: 0.16
Nodes (6): {closure#28}(), {closure#29}(), {closure#2}(), {closure#3}(), PlanConstraintChecker, GET /api/v1/_t/rules()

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

### Community 103 - ".of"
Cohesion: 0.09
Nodes (16): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+8 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.23
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.12
Nodes (11): {closure#1}(), Migration015Rollback, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (11): FieldEventDiscard, Shift, AppSettingFactory, CrewMemberFactory, DistributionPlanFactory, FieldEventDiscardFactory, RoleChangeRequestFactory, ShiftFactory (+3 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.07
Nodes (9): AppendOnlyTriggerTest, AttributionFkTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, RetentionPathPgTest, ProtectedRows (+1 more)

### Community 114 - "Location"
Cohesion: 0.05
Nodes (23): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+15 more)

### Community 117 - "ConstraintViolation"
Cohesion: 0.17
Nodes (7): {closure#1}(), ConstraintRefusal, ConstraintViolation, RuleSeverity, Error, Warning, GET /api/v1/_c/rules()

### Community 118 - "Closure"
Cohesion: 0.16
Nodes (6): {closure#1}(), EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, CorrelationId, RejectMalformedJson

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.13
Nodes (3): TokenIssuer, ChangePasswordTest, T060TokenUuidPgTest

### Community 126 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 127 - "Reencrypt.php"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), Reencrypt, EncryptedColumns, ReencryptRefused, ReencryptPgTest, ReencryptCommandTest, ReencryptCoverageTest (+1 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 131 - ".as"
Cohesion: 0.08
Nodes (5): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest

### Community 132 - "Illuminate\Validation\Rule"
Cohesion: 0.06
Nodes (14): {closure#2}(), {closure#1}(), StorePlanChangeRequest, StopRole, Delivery, Depot, Pickup, Return (+6 more)

### Community 133 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.27
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "Illuminate\Http\JsonResponse"
Cohesion: 0.10
Nodes (6): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, AuthController

### Community 143 - "LocationType"
Cohesion: 0.25
Nodes (7): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "CrewMemberController.php"
Cohesion: 0.13
Nodes (9): CrewRole, Crew, Driver, Helper, {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest (+1 more)

### Community 146 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.10
Nodes (4): RoleCutoverSignoffCommand, RoleCutoverSignoff, report(), up()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.19
Nodes (3): RoleCutoverPgTest, RoleCutoverRollbackTest, CutoverScenario

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.16
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "CargoCompatibilityRule"
Cohesion: 0.13
Nodes (10): CargoCompatibilityRuleController, {closure#1}(), CargoCompatibilityRuleResource, CargoCompatibilityRule, CargoClass, Fragile, General, Hazardous (+2 more)

### Community 157 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 158 - "User"
Cohesion: 0.08
Nodes (7): FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 162 - ".as"
Cohesion: 0.14
Nodes (3): AdminListsTest, AdminTestCase, Apr0012Test

### Community 166 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 167 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (23): CrewMember, {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), ViolationCode (+15 more)

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.07
Nodes (9): {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#1}(), {closure#5}(), {closure#6}() (+1 more)

### Community 173 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 175 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 181 - "UserAdminService.php"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#5}(), {closure#1}(), {closure#3}(), {closure#4}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), {closure#2}(), {closure#7}(), VehicleAvailability, {closure#10}()

### Community 195 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 197 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 200 - "Illuminate\Console\Command"
Cohesion: 0.10
Nodes (4): {closure#1}(), Migration013Rollback, RevokeAllTokens, OperatorIdentity

### Community 201 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 202 - "Vehicle"
Cohesion: 0.05
Nodes (11): AppSetting, {closure#1}(), Vehicle, {closure#1}(), VehicleAttachment, {closure#1}(), DataMigrationLog, DataMigrationLogFactory (+3 more)

### Community 203 - "RoleCutoverRollbackTest.php"
Cohesion: 0.15
Nodes (3): {closure#1}(), RoleCutoverRollback, {closure#3}()

### Community 204 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "Role"
Cohesion: 0.09
Nodes (6): {closure#1}(), PendingCredential, Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Master` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1522 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **93 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Illuminate\Validation\Rule`, `DistributionPlan`, `CrewLeave`, `RequestStatus`, `ErpSyncRun`, `Illuminate\Http\JsonResponse`, `RbacCatalogueTest`, `Illuminate\Database\Eloquent\Model`, `UserAdminService`, `RequestListQuery.php`, `FieldEvent`, `Illuminate\Support\Facades\DB`, `FieldUpload`, `AdminProblem`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `MultiRoleSodTest`, `.as`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `.record`, `RequestQueueTest`, `App\Domain\Identity\Models\Role`, `UserAdminService.php`, `DbGrantsTest.php`, `DistributionRequestTest`, `RoleAdminPgTest`, `ErrorFormatTest.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `ProtectedRows.php`, `AdminChangeNotification`, `LocationApiPgTest.php`, `PlanChangeQaTest`, `Vehicle`, `RoleCutoverRollbackTest.php`, `Role`, `VehicleBlock`, `RoleChangeService`, `RoleChangeRequest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `FieldDevice`, `ErrorCatalogueTest.php`, `.of`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `Location`, `RequestQueueQaTest`, `ChangePasswordTest`, `FieldEventReview`?**
  _High betweenness centrality (0.164) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `Vehicle` to `PlanBuilderApiTest`, `.as`, `Illuminate\Validation\Rule`, `DistributionPlan`, `Illuminate\Http\JsonResponse`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Support\Facades\DB`, `User`, `Shipment`, `App\Support\Errors\ApiProblem`, `PlanConstraintChecker.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `App\Domain\Identity\Models\Role`, `VehicleController.php`, `api.php`, `VehicleAvailability.php`, `T060CutoverPgTest.php`, `App\Models\User`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanLifecycleTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `.of`, `Illuminate\Database\Eloquent\Factories\Factory`?**
  _High betweenness centrality (0.050) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Model` to `PlanBuilderApiTest`, `Illuminate\Validation\Rule`, `DistributionPlan`, `RequestStatus`, `RequestListQuery.php`, `Illuminate\Support\Facades\DB`, `User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `VehicleController.php`, `ErrorFormatTest.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `LocationApiPgTest.php`, `Vehicle`, `Role`, `RequestIntakeSchemaTest.php`, `.of`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._