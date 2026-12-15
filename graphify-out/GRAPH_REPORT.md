# Graph Report - dms-t060  (2026-12-15)

## Corpus Check
- 414 files · ~405,133 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4633 nodes · 11106 edges · 204 communities (110 shown, 94 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 173 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2a59de57`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- RoleCutoverRollback.php
- ErpSyncRun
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
- bootstrap/app.php
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- RbacCatalogueTest.php
- Illuminate\Support\Facades\Schema
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- .record
- Tests\TestCase
- ErrorCodeScanner
- PlanLifecycle.php
- Illuminate\Support\Facades\DB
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
- Illuminate\Support\Collection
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
- T060CutoverPgTest
- Illuminate\Console\Command
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- RoleChangeRequest
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RoleCutover.php
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- PlanningRbacMatrixTest
- CrewMember
- ErrorCatalogueTest.php
- FieldDevice
- ErrorCatalogueTest.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- Illuminate\Database\QueryException
- Queue.jsx
- Reencrypt.php
- 2026_12_05_190000_019_create_role_tables.php
- T060GrantsPgTest
- CrewRoleReportTest
- RoleChangeService.php
- ConstraintViolation
- T060TriggersPgTest
- Illuminate\Support\Facades\Schema
- .hash
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Location
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- PlanChangeController
- FieldEvent
- RoleCutoverTest
- DistributionPlan
- T060RetentionPgTest
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- AdminProblem
- VehicleAttachment
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- User.php
- backend/vite.config.js
- FieldAssistSession
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- scripts
- .as
- ApiProblem
- DowntimePermissionTest
- ErpSchemaTest
- 2026_12_03_050100_create_distribution_requests_tables.php
- ApiProblem
- MultiRoleSodTest
- TripReadinessWarning
- Shipment
- Vehicle
- UserFactory.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- VehicleBlockMigrationTest
- scripts
- .withTwoOfEach
- ErrorFormatTest
- ErrorCatalogueTest
- RequestQueueTest
- PlanChangeSource
- env
- 0001_01_01_000001_create_cache_table.php
- 2026_12_04_100000_create_fleet_tables.php
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- PlanSnapshot
- CodeSequence
- AdminTestCase
- Trip
- AdminChangeNotification
- Tests\TestCase
- .rcr
- 2026_12_05_270000_027_protect_role_admin_tables.php
- 2026_12_05_250000_025_users_must_change_password.php
- .role
- .issueField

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
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#32}()` --calls--> `FieldEvent`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEvent.php

## Import Cycles
- None detected.

## Communities (204 total, 94 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 6 - "ErpSyncRun"
Cohesion: 0.07
Nodes (6): ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, PgRequirement, PgTestCase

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
Cohesion: 0.08
Nodes (7): TokenRevoker, TokenValidity, AppServiceProvider, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.05
Nodes (16): {closure#1}(), Permission, Role, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, PlanVersion, ChecklistItem (+8 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.04
Nodes (27): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestPriority, High (+19 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.14
Nodes (4): CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover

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
Nodes (10): FieldUpload, ChecklistItemChange, TripCheckIn, TripChecklist, TripChecklistResult, TripLoadingCheck, RequestApproval, FieldUploadFactory (+2 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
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

### Community 42 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 44 - "DistributionRequest"
Cohesion: 0.06
Nodes (7): Department, RoleMigrationBatch, {closure#2}(), DistributionRequest, {closure#4}(), DistributionRequestFactory, RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+18 more)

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
Cohesion: 0.10
Nodes (12): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#4}(), {closure#5}() (+4 more)

### Community 60 - "Tests\TestCase"
Cohesion: 0.06
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 62 - "PlanLifecycle.php"
Cohesion: 0.11
Nodes (12): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+4 more)

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (7): AuditLog, DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest, RevokeAllTokensTest, TestCase

### Community 64 - "LocationsSchemaTest.php"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "PlanChangeKind"
Cohesion: 0.05
Nodes (24): CrewRole, Crew, Driver, Helper, VehicleOwnership, Own, Rental, Vendor (+16 more)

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
Cohesion: 0.14
Nodes (11): {closure#3}(), RoleAdminController, AdminNotifier, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), RoleChangeService (+3 more)

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.12
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.08
Nodes (9): AuditLogger, {closure#4}(), CrewMemberController, CrewMemberResource, RoleChangeResource, AuthController, LocationMigrationController, CargoCompatibilityRuleController (+1 more)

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

### Community 96 - "Illuminate\Console\Command"
Cohesion: 0.13
Nodes (6): RevokeAllTokens, RoleCutoverCommand, RoleCutoverSignoffCommand, {closure#1}(), ExpireRoleChanges, RoleCutoverSignoff

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.09
Nodes (16): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}(), {closure#20}() (+8 more)

### Community 102 - "RoleChangeRequest"
Cohesion: 0.12
Nodes (3): RoleChangeController, RoleChangePolicy, RoleChangeRequest

### Community 103 - "PlanChangeRequest"
Cohesion: 0.12
Nodes (14): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+6 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (13): FieldEventReview, AppSetting, CrewLeave, Shift, DataMigrationLog, AppSettingFactory, CrewLeaveFactory, DataMigrationLogFactory (+5 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.07
Nodes (9): AppendOnlyTriggerTest, AttributionFkTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, RetentionPathPgTest, ProtectedRows (+1 more)

### Community 117 - "CrewMember"
Cohesion: 0.09
Nodes (5): TripAssignmentHistory, CrewMember, CrewMemberFactory, TripAssignmentHistoryFactory, {closure#43}()

### Community 118 - "ErrorCatalogueTest.php"
Cohesion: 0.06
Nodes (10): EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, SelectableLocation, CorrelationId, RejectMalformedJson, report(), up() (+2 more)

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.09
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 127 - "Reencrypt.php"
Cohesion: 0.06
Nodes (9): {closure#1}(), {closure#2}(), Reencrypt, EncryptedColumns, ReencryptRefused, ReencryptPgTest, ReencryptCommandTest, ReencryptCoverageTest (+1 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 131 - "RoleChangeService.php"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#5}(), {closure#1}(), {closure#3}(), {closure#4}()

### Community 132 - "ConstraintViolation"
Cohesion: 0.17
Nodes (7): {closure#1}(), ConstraintRefusal, ConstraintViolation, RuleSeverity, Error, Warning, GET /api/v1/_c/rules()

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "Location"
Cohesion: 0.05
Nodes (22): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+14 more)

### Community 141 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 146 - "DistributionPlan"
Cohesion: 0.08
Nodes (7): {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder

### Community 149 - "Illuminate\Foundation\Testing\DatabaseTransactions"
Cohesion: 0.09
Nodes (3): T060MigrationRoundTripPgTest, TokenLifetimePgTest, TokenMigrationGuardPgTest

### Community 151 - "VehicleAttachment"
Cohesion: 0.13
Nodes (9): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk, VehicleAttachment (+1 more)

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.13
Nodes (10): RoleCutoverPgTest, RoleCutoverRollbackTest, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}() (+2 more)

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "User.php"
Cohesion: 0.15
Nodes (3): PendingCredential, {closure#2}(), {closure#3}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 157 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 158 - "User"
Cohesion: 0.07
Nodes (9): FleetPolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User (+1 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 163 - "ApiProblem"
Cohesion: 0.24
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

### Community 166 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 167 - "ApiProblem"
Cohesion: 0.33
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (24): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#2}(), {closure#3}() (+16 more)

### Community 171 - "Vehicle"
Cohesion: 0.06
Nodes (12): Vehicle, VehicleAvailability, {closure#1}(), CargoCompatibilityRule, {closure#1}(), CargoClass, Fragile, General (+4 more)

### Community 173 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - ".withTwoOfEach"
Cohesion: 0.20
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 181 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 188 - "api.php"
Cohesion: 0.10
Nodes (4): {closure#1}(), UserAdminController, UserAdminResource, GET /request-types()

### Community 191 - "CodeSequence"
Cohesion: 0.15
Nodes (3): {closure#1}(), LocationMigrationTool, CodeSequence

### Community 194 - "Trip"
Cohesion: 0.10
Nodes (6): FieldEventDiscard, {closure#8}(), {closure#9}(), Trip, FieldEventDiscardFactory, TripFactory

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 212 - ".issueField"
Cohesion: 0.16
Nodes (3): TokenIssuer, RoleRemovedTokenTest, T060TokenUuidPgTest

## Knowledge Gaps
- **123 isolated node(s):** `DriverException`, `Planner`, `WarehouseDeviation`, `Approved`, `Cancelled` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1473 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **94 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `RoleChangeService.php`, `RoleCutoverRollback.php`, `ErpSyncRun`, `Illuminate\Database\QueryException`, `Location`, `.userWithRole`, `Illuminate\Database\Eloquent\Model`, `TripStatus`, `RequestListQuery.php`, `FieldEvent`, `DistributionPlan`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `VehicleAttachment`, `AdminProblem`, `User.php`, `FieldAssistSession`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `.as`, `Illuminate\Http\Request`, `DistributionValidationTest`, `MultiRoleSodTest`, `Shipment`, `Vehicle`, `DistributionRequest`, `RoleTablesSchemaTest.php`, `FleetApiTest`, `.withTwoOfEach`, `PlanChangeTest`, `ProtectedRows.php`, `RbacCatalogueTest.php`, `Illuminate\Support\Facades\Schema`, `RequestQueueTest`, `DbGrantsTest.php`, `DistributionRequestTest`, `RoleAdminPgTest`, `api.php`, `Tests\TestCase`, `PlanLifecycle.php`, `PlanSnapshot`, `Illuminate\Support\Facades\DB`, `AdminTestCase`, `Trip`, `PlanChangeKind`, `AdminChangeNotification`, `RoleChangeRequestFactory.php`, `Tests\TestCase`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `RoleChangeService`, `.issueField`, `Illuminate\Support\Collection`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RoleChangeRequest`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `CrewMember`, `ErrorCatalogueTest.php`, `FieldDevice`, `ErrorCatalogueTest.php`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `ChangePasswordTest`, `Illuminate\Database\QueryException`?**
  _High betweenness centrality (0.208) - this node is a cross-community bridge._
- **What connects `DriverException`, `Planner`, `WarehouseDeviation` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Support\Facades\DB` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Illuminate\Database\QueryException`, `Illuminate\Database\Eloquent\Model`, `DowntimePermissionTest`, `DistributionValidationTest`, `MultiRoleSodTest`, `Vehicle`, `ConstraintEngineTest`, `FleetApiTest`, `VehicleBlockMigrationTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `PlanChangeTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `Illuminate\Support\Collection`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorCatalogueTest.php`, `ErrorCatalogueTest.php`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `Illuminate\Database\QueryException`?**
  _High betweenness centrality (0.052) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `ErpSyncRun`, `Illuminate\Database\QueryException`, `Location`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `DistributionPlan`, `User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `Vehicle`, `ConstraintEngineTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `.record`, `PlanLifecycle.php`, `Illuminate\Support\Facades\DB`, `PlanChangeKind`, `PlanGherkinGapsTest`, `Illuminate\Support\Collection`, `RequestIntakeSchemaTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `Illuminate\Database\QueryException`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._