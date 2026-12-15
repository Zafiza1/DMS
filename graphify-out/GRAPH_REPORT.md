# Graph Report - dms-t062  (2026-12-15)

## Corpus Check
- 425 files · ~411,905 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4728 nodes · 11329 edges · 209 communities (121 shown, 88 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 183 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0b91632b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- api
- Closure
- rehearse.sh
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
- FleetDetailSchemaTest.php
- with
- LocationFactory.php
- PlanBuilder.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- Department
- Queue.jsx
- AppServiceProvider.php
- Illuminate\Support\Facades\Schema
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- FieldDevice
- FieldTablesSchemaTest.php
- VehicleController.php
- App\Models\User
- ErrorCodeScanner
- PlanGherkinGapsTest.php
- Illuminate\Foundation\Testing\RefreshDatabase
- DistributionRequest
- LocationMigrationTest
- PlanChangeKind
- pg.sh
- Icon
- PlanLifecycleTest
- bootstrap/app.php
- PlanChangeQaTest
- run.sh
- backend/package.json
- ci.yml
- env
- api
- postgres
- PlanGherkinGapsTest
- VehicleBlock
- .record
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
- FieldEventReview
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- Shift
- ErrorCatalogueTest.php
- .of
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RoleCutover.php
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
- ConstraintViolation
- ErrorFormatTest.php
- App\Support\Errors\ApiProblem
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- Illuminate\Support\Str
- CrewLeave
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- 2026_12_03_050100_create_distribution_requests_tables.php
- CrewRoleReportTest
- .as
- Illuminate\Validation\Rule
- backend/vite.config.js
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- MultiRoleSodTest
- RoleChangeService
- ReadinessSchemaPgTest
- 2026_12_03_050200_create_audit_outbox_tables.php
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
- ReencryptPgTest
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- scripts
- .as
- VehicleBlockType
- Tests\TestCase
- ErpSchemaTest
- PlanChangeSource
- ApiProblem
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Eloquent\Factories\Factory
- Shipment
- Vehicle
- PlanConstraintChecker.php
- Reencrypt.php
- VehicleBlockMigrationTest
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- .withTwoOfEach
- ErrorFormatTest
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- 2026_12_05_250000_025_users_must_change_password.php
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- ReencryptCoverageTest
- 2026_12_05_120000_012_crew_role_report.php
- scripts
- AdminTestCase
- EncryptedColumns
- AdminChangeNotification
- UserFactory.php
- .rcr
- VehicleFactory.php
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- Role
- 2026_12_04_100000_create_fleet_tables.php
- .role
- VehicleOwnership
- PendingCredentialsPgTest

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
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#37}()` --calls--> `FieldUpload`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldUpload.php

## Import Cycles
- None detected.

## Communities (209 total, 88 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.20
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

### Community 5 - "Closure"
Cohesion: 0.19
Nodes (5): {closure#1}(), EnforcePasswordChange, RequireTokenAbility, CorrelationId, RejectMalformedJson

### Community 6 - "rehearse.sh"
Cohesion: 0.22
Nodes (16): cleanup(), DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME, free_mb() (+8 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.07
Nodes (7): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, TokenMigrationGuardPgTest, PgRequirement, PgTestCase

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.06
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
Cohesion: 0.12
Nodes (6): TokenRevoker, TokenValidity, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (24): AuditLog, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun (+16 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (7): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.09
Nodes (10): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), RoleCutoverRollback, {closure#1}() (+2 more)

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
Nodes (13): CrewMemberResource, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, PasswordNotContainingEmail, PlanChangeController, PlanChangeResource (+5 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 39 - "FleetDetailSchemaTest.php"
Cohesion: 0.05
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "PlanBuilder.php"
Cohesion: 0.10
Nodes (9): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, ApiProblem, ErrorRenderer (+1 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+18 more)

### Community 49 - "PlanningSchemaTest"
Cohesion: 0.06
Nodes (8): CargoClass, Fragile, General, Hazardous, LiquidGas, PressurizedGas, CargoRuleMatrixTest, PlanningSchemaTest

### Community 51 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.04
Nodes (22): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#13}(), {closure#24}() (+14 more)

### Community 60 - "App\Models\User"
Cohesion: 0.11
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 62 - "PlanGherkinGapsTest.php"
Cohesion: 0.17
Nodes (3): {closure#1}(), {closure#6}(), {closure#7}()

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.07
Nodes (7): DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest, RevokeAllTokensTest, LegacyGrants, TestCase

### Community 64 - "DistributionRequest"
Cohesion: 0.05
Nodes (27): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+19 more)

### Community 66 - "PlanChangeKind"
Cohesion: 0.09
Nodes (14): StorePlanChangeRequest, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle (+6 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 69 - "PlanLifecycleTest"
Cohesion: 0.06
Nodes (3): PlanChangeTest, PlanLifecycleTest, PlanningAuthorizationTest

### Community 70 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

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

### Community 80 - ".record"
Cohesion: 0.19
Nodes (9): {closure#3}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#6}() (+1 more)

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
Cohesion: 0.18
Nodes (4): {closure#1}(), LocationMigrationTool, PlanChangeApplier, CodeSequence

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 96 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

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

### Community 103 - ".of"
Cohesion: 0.06
Nodes (26): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+18 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.07
Nodes (5): FieldEventDiscard, AppSetting, DataMigrationLog, DataMigrationLogFactory, FieldEventDiscardFactory

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.15
Nodes (4): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows, ReadinessFixtures

### Community 114 - "Location"
Cohesion: 0.05
Nodes (21): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+13 more)

### Community 117 - "ConstraintViolation"
Cohesion: 0.24
Nodes (5): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning

### Community 118 - "ErrorFormatTest.php"
Cohesion: 0.10
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.06
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.15
Nodes (3): TokenIssuer, ChangePasswordTest, RoleRemovedTokenTest

### Community 125 - "Illuminate\Support\Str"
Cohesion: 0.04
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, ChangeNotApplicable

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 131 - ".as"
Cohesion: 0.08
Nodes (5): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest

### Community 132 - "Illuminate\Validation\Rule"
Cohesion: 0.07
Nodes (13): CrewRole, Crew, Driver, Helper, {closure#2}(), CrewMemberRequest, {closure#2}(), {closure#1}() (+5 more)

### Community 133 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.14
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "RoleChangeService"
Cohesion: 0.15
Nodes (6): {closure#1}(), ExpireRoleChanges, RoleAdminController, AdminNotifier, RoleChangeService, UserAdminService

### Community 141 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (8): AuditLogger, {closure#4}(), CrewMemberController, AuthController, LocationMigrationController, RequestLocationController, CargoCompatibilityRuleController, {closure#1}()

### Community 146 - "DistributionPlan"
Cohesion: 0.11
Nodes (7): {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.17
Nodes (3): RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.21
Nodes (3): RoleCutoverPgTest, RoleCutoverRollbackTest, CutoverScenario

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "CrewMember"
Cohesion: 0.07
Nodes (6): TripAssignmentHistory, CrewMember, FleetPolicy, CrewMemberFactory, TripAssignmentHistoryFactory, {closure#43}()

### Community 158 - "User"
Cohesion: 0.07
Nodes (9): RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRule, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy (+1 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 163 - "VehicleBlockType"
Cohesion: 0.40
Nodes (4): VehicleBlockType, Downtime, Maintenance, {closure#1}()

### Community 164 - "Tests\TestCase"
Cohesion: 0.09
Nodes (3): VehicleTestCase, FleetMasterDataTest, DowntimePermissionTest

### Community 166 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 167 - "ApiProblem"
Cohesion: 0.19
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (11): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, AppSettingFactory, DistributionPlanFactory, RoleChangeRequestFactory, ShipmentFactory (+3 more)

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (19): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#5}(), {closure#7}() (+11 more)

### Community 171 - "Vehicle"
Cohesion: 0.19
Nodes (3): {closure#1}(), Vehicle, VehicleAvailability

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.11
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#5}()

### Community 173 - "Reencrypt.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 176 - ".withTwoOfEach"
Cohesion: 0.20
Nodes (3): CloseSetupMode, {closure#1}(), SetupModeTest

### Community 181 - "UserAdminService.php"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 188 - "api.php"
Cohesion: 0.07
Nodes (5): {closure#1}(), VehicleAttachment, {closure#1}(), VehicleDocumentController, GET /request-types()

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 192 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.21
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

### Community 204 - "TripStatus"
Cohesion: 0.08
Nodes (21): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+13 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "Role"
Cohesion: 0.10
Nodes (7): {closure#1}(), PendingCredential, Permission, Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

## Knowledge Gaps
- **129 isolated node(s):** `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` (+124 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1490 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **88 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Illuminate\Validation\Rule`, `Illuminate\Database\QueryException`, `MultiRoleSodTest`, `RoleChangeService`, `.userWithRole`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `FieldEvent`, `RoleCutover`, `Illuminate\Http\JsonResponse`, `DistributionPlan`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `FieldUpload`, `AdminProblem`, `CrewMember`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `.as`, `Illuminate\Http\Request`, `Tests\TestCase`, `DistributionValidationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `PlanBuilder.php`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `RoleTablesSchemaTest.php`, `.withTwoOfEach`, `Department`, `AppServiceProvider.php`, `Illuminate\Support\Facades\Schema`, `UserAdminService.php`, `DbGrantsTest.php`, `FieldDevice`, `DistributionRequestTest`, `RoleAdminPgTest`, `RequestQueueTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `DistributionRequest`, `AdminTestCase`, `PlanChangeKind`, `AdminChangeNotification`, `PlanChangeQaTest`, `Role`, `VehicleBlock`, `.record`, `RoleChangeRequest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RetentionPathPgTest.php`, `FieldEventReview`, `ErrorCatalogueTest.php`, `.of`, `RoleCutover.php`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `.userWith`, `Location`, `ErrorFormatTest.php`, `RequestQueueQaTest`, `ChangePasswordTest`, `Illuminate\Support\Str`, `CrewLeave`?**
  _High betweenness centrality (0.127) - this node is a cross-community bridge._
- **What connects `DB_CONNECTION`, `DB_HOST`, `DB_PORT` to the rest of the system?**
  _129 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `Vehicle` to `PlanBuilderApiTest`, `.as`, `Illuminate\Validation\Rule`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Http\JsonResponse`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `CrewMember`, `FleetDetailSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `Shipment`, `PlanConstraintChecker.php`, `ConstraintEngineTest`, `Illuminate\Support\Facades\Schema`, `VehicleController.php`, `App\Models\User`, `api.php`, `VehicleAvailability.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanGherkinGapsTest.php`, `PlanLifecycleTest`, `VehicleFactory.php`, `PlanGherkinGapsTest`, `VehicleBlock`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `.of`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `App\Support\Errors\ApiProblem`, `Illuminate\Support\Str`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Illuminate\Database\QueryException`, `MultiRoleSodTest`, `DistributionValidationTest`, `Shipment`, `ConstraintEngineTest`, `VehicleBlockMigrationTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `Illuminate\Support\Str`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._