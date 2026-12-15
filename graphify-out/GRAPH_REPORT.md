# Graph Report - dms-t070  (2026-12-15)

## Corpus Check
- 398 files · ~372,530 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 4289 nodes · 10137 edges · 195 communities (111 shown, 84 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 180 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `37351241`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- Tests\TestCase
- RequestStatus
- PgHarnessTest.php
- RbacCatalogueTest
- composer.json
- require-dev
- scripts
- .userWithRole
- bootstrap/app.php
- RequestListQuery.php
- config
- Illuminate\Database\Eloquent\Relations\BelongsTo
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- FieldEvent
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- RequestIntakeTest
- PlanDetail.jsx
- with
- LocationFactory.php
- ConstraintEngineTest.php
- ErpDocumentProcessor
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- RequestAttachmentTest
- Migration013Rollback.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- MockErpAdapter
- Tests\Support\PgTestCase
- ErrorCodeScanner
- User
- App\Models\User
- ErpPayloadMapper
- LocationMigrationTest
- FieldUpload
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
- ErpSyncServiceTest
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- RequestQueueTest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- App\Domain\Integrations\Models\ErpSyncRun
- Trip
- RoleTablesPgTest.php
- Queue.jsx
- Illuminate\Database\Eloquent\Relations\HasMany
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- ProtectedRows
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Shift
- 2026_12_05_140000_014_request_intake_columns.php
- RequestProblem
- PlanConstraintChecker.php
- PlanningRbacMatrixTest
- ErrorFormatTest.php
- MassAssignmentRequestTest
- App\Domain\Requests\Models\DistributionRequest
- ErpSchemaPgTest
- .assertTriggerRefuses
- CrewPiiMigrationTest.php
- App\Domain\Requests\Models\DistributionRequest
- RetentionPathPgTest.php
- VehicleBlockMigrationTest.php
- Queue.jsx
- ReadinessSchemaPgTest.php
- 2026_12_05_190000_019_create_role_tables.php
- 0001_01_01_000000_create_users_table.php
- CrewRoleReportTest
- RbacSeeder.php
- Illuminate\Foundation\Http\FormRequest
- api.php
- ConstraintViolation
- Illuminate\Http\JsonResponse
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeRequest
- DistributionPlan
- ReadinessSchemaPgTest
- TripStatus
- ErpRequestMapper.php
- RequestValidationSodTest
- 2026_12_05_220000_022_encrypt_crew_pii.php
- VehicleController.php
- CodeSequence
- Illuminate\Database\Eloquent\Model
- FieldTablesPgTest
- 2026_12_05_150000_015_request_data_migration.php
- LocationApiPgTest.php
- VehicleAttachmentKind
- Illuminate\Foundation\Testing\DatabaseTransactions
- FleetMasterDataTest
- 2026_12_05_180000_018b_create_field_tables.php
- Vehicle
- backend/vite.config.js
- FieldDevice
- ErrorFormatTest
- RequestIntakePgTest.php
- TripAssignmentHistory
- scripts
- Location
- RequestQueueQaTest
- DowntimePermissionTest
- ErpSchemaTest
- .row
- ApiProblem
- 2026_12_03_050100_create_distribution_requests_tables.php
- Illuminate\Database\Eloquent\Factories\Factory
- Trip
- Migration015Rollback
- Illuminate\Foundation\Testing\RefreshDatabase
- CargoCompatibilityRule
- Illuminate\Database\Eloquent\Factories\HasFactory
- scripts
- ErpSyncRun
- FieldEventReview
- ErrorCatalogueTest
- Vehicle.php
- 0001_01_01_000002_create_jobs_table.php
- ApiProblem
- env
- RbacLists.php
- PlanVersion
- MultiRoleSodTest
- TripReadinessWarning
- .rawVehicle
- .rcr
- ErpConnectionSecretTest
- PlanSnapshot
- .role

## God Nodes (most connected - your core abstractions)
1. `User` - 172 edges
2. `DistributionPlan` - 100 edges
3. `DistributionRequest` - 92 edges
4. `Trip` - 68 edges
5. `TestCase` - 58 edges
6. `Vehicle` - 54 edges
7. `CrewMember` - 53 edges
8. `Icon()` - 51 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `Location` - 42 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --calls--> `RequestItem`  [INFERRED]
  backend/app/Domain/Integrations/Erp/Mapping/ErpRequestMapper.php → backend/app/Domain/Requests/Models/RequestItem.php
- `{closure#3}()` --calls--> `RequestLocation`  [INFERRED]
  backend/app/Domain/Integrations/Erp/Mapping/ErpRequestMapper.php → backend/app/Domain/Requests/Models/RequestLocation.php
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#2}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php
- `{closure#3}()` --references--> `Role`  [EXTRACTED]
  backend/app/Models/User.php → backend/app/Domain/Identity/Models/Role.php

## Import Cycles
- None detected.

## Communities (195 total, 84 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.08
Nodes (11): {closure#1}(), {closure#2}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}() (+3 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 6 - "RequestStatus"
Cohesion: 0.06
Nodes (24): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+16 more)

### Community 8 - "RbacCatalogueTest"
Cohesion: 0.11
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
Cohesion: 0.11
Nodes (6): TokenIssuer, TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.07
Nodes (15): CrewRole, Crew, Driver, Helper, {closure#3}(), {closure#4}(), CrewMemberController, {closure#1}() (+7 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (9): {closure#1}(), RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#20}() (+1 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.07
Nodes (5): ChecklistItemChange, TripCheckIn, TripChecklist, TripLoadingCheck, DistributionRequest

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 22 - "FieldEvent"
Cohesion: 0.09
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (12): PlanChangeResource, CargoCompatibilityRuleResource, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource (+4 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ConstraintEngineTest.php"
Cohesion: 0.07
Nodes (10): AuditLog, ViolationCode, CargoCompatibilityRule, CargoClass, Fragile, General, Hazardous, LiquidGas (+2 more)

### Community 44 - "ErpDocumentProcessor"
Cohesion: 0.10
Nodes (8): ErpDocument, ErpOutcome, ErpRequestDraft, {closure#1}(), {closure#2}(), ErpDocumentProcessor, RequestWarnings, {closure#4}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (25): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+17 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "Migration013Rollback.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 59 - "MockErpAdapter"
Cohesion: 0.09
Nodes (7): ErpCursor, ErpPage, ErpRejectedDocument, ErpSourceAdapter, ErpAdapterException, MockErpAdapter, MockErpAdapterTest

### Community 60 - "Tests\Support\PgTestCase"
Cohesion: 0.12
Nodes (5): ErpMapperTest, ErpPriorityTest, ErpRunLogTest, ErpConcurrencyPgTest, ErpSyncFixtures

### Community 62 - "User"
Cohesion: 0.09
Nodes (6): LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, {closure#2}(), {closure#3}(), User

### Community 63 - "App\Models\User"
Cohesion: 0.14
Nodes (18): DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 64 - "ErpPayloadMapper"
Cohesion: 0.10
Nodes (7): {closure#1}(), ErpLine, ErpPartner, {closure#1}(), {closure#2}(), {closure#4}(), ErpPayloadMapper

### Community 66 - "FieldUpload"
Cohesion: 0.10
Nodes (5): FieldUpload, TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.11
Nodes (15): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+7 more)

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
Nodes (5): {closure#8}(), {closure#9}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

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
Cohesion: 0.09
Nodes (4): {closure#3}(), CrewPii, CrewPiiMigrationTest, CrewPiiPgTest

### Community 95 - "App\Domain\Integrations\Models\ErpSyncRun"
Cohesion: 0.07
Nodes (12): ErpAdapterResolver, ErpOwnershipLost, ErpSyncInProgress, ErpFailureTracker, {closure#1}(), ErpRunRegistry, {closure#1}(), {closure#2}() (+4 more)

### Community 96 - "Trip"
Cohesion: 0.11
Nodes (4): FieldEventDiscard, Trip, FieldEventDiscardFactory, TripFactory

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.07
Nodes (6): FieldAssistSession, RoleMigrationBatch, ChecklistItem, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 103 - "PlanChangeRequest"
Cohesion: 0.09
Nodes (17): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+9 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "ProtectedRows"
Cohesion: 0.13
Nodes (5): TripChecklistResult, AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows, ReadinessFixtures

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 114 - "PlanConstraintChecker.php"
Cohesion: 0.09
Nodes (16): {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#6}(), TripStatus, Assigned, Cancelled (+8 more)

### Community 117 - "ErrorFormatTest.php"
Cohesion: 0.11
Nodes (3): SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 119 - "App\Domain\Requests\Models\DistributionRequest"
Cohesion: 0.16
Nodes (6): AttachmentService, {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), IntakeService

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.07
Nodes (3): ChangeNotApplicable, {closure#5}(), {closure#6}()

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 131 - "RbacSeeder.php"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.05
Nodes (19): StorePlanChangeRequest, StopRole, Delivery, Depot, Pickup, Return, ServicePoint, {closure#1}() (+11 more)

### Community 134 - "ConstraintViolation"
Cohesion: 0.14
Nodes (9): {closure#1}(), ConstraintViolation, PlanChangeSource, DriverException, Planner, WarehouseDeviation, RuleSeverity, Error (+1 more)

### Community 135 - "Illuminate\Http\JsonResponse"
Cohesion: 0.14
Nodes (5): AuthController, LocationMigrationController, PlanChangeController, CargoCompatibilityRuleController, {closure#1}()

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "DistributionPlan"
Cohesion: 0.07
Nodes (12): PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder, {closure#1}(), {closure#2}() (+4 more)

### Community 141 - "TripStatus"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), {closure#7}(), PlanStatus, Active, Cancelled, Draft, PendingApproval (+1 more)

### Community 142 - "ErpRequestMapper.php"
Cohesion: 0.11
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), ErpRequestMapper, ErpAppRolePgTest

### Community 144 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.17
Nodes (8): OperatorIdentity, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 145 - "VehicleController.php"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 146 - "CodeSequence"
Cohesion: 0.08
Nodes (10): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}() (+2 more)

### Community 147 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.06
Nodes (14): Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#1}(), ErpConnection, {closure#1}() (+6 more)

### Community 149 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 150 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 152 - "Illuminate\Foundation\Testing\DatabaseTransactions"
Cohesion: 0.10
Nodes (5): {closure#1}(), LocationsSchemaPgTest, TokenLifetimePgTest, TokenMigrationGuardPgTest, PgTestCase

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "Vehicle"
Cohesion: 0.07
Nodes (6): CrewMember, Vehicle, FleetPolicy, Role, {closure#1}(), DmsSeeder

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 160 - "TripAssignmentHistory"
Cohesion: 0.18
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - "Location"
Cohesion: 0.05
Nodes (24): AuditLogger, LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}() (+16 more)

### Community 166 - ".row"
Cohesion: 0.27
Nodes (8): {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 167 - "ApiProblem"
Cohesion: 0.21
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 168 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 169 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (7): AppSetting, AppSettingFactory, CrewMemberFactory, DistributionPlanFactory, DistributionRequestFactory, ShipmentFactory, UserFactory

### Community 170 - "Trip"
Cohesion: 0.05
Nodes (20): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#4}(), {closure#7}() (+12 more)

### Community 172 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.09
Nodes (5): ExampleTest, RealLoginTest, {closure#1}(), RevokeAllTokensTest, TestCase

### Community 174 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.09
Nodes (6): CrewLeave, VehicleAttachment, DataMigrationLog, CrewLeaveFactory, DataMigrationLogFactory, VehicleAttachmentFactory

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "ErpSyncRun"
Cohesion: 0.08
Nodes (5): ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 177 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 180 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 186 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 188 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 190 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

## Knowledge Gaps
- **124 isolated node(s):** `DriverException`, `Planner`, `WarehouseDeviation`, `Approved`, `Cancelled` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1384 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **84 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\JsonResponse`, `RoleChangeRequest`, `DistributionPlan`, `.userWithRole`, `bootstrap/app.php`, `TripStatus`, `RequestListQuery.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Illuminate\Database\Eloquent\Model`, `FieldEvent`, `LocationApiPgTest.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `Vehicle`, `FieldDevice`, `RequestIntakePgTest.php`, `TripAssignmentHistory`, `Location`, `RequestQueueQaTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Trip`, `ConstraintEngineTest.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `FleetApiTest`, `ErpSyncRun`, `FieldEventReview`, `PlanChangeTest`, `Vehicle.php`, `LocationApiTest`, `PlanVersion`, `App\Models\User`, `PlanSnapshot`, `FieldUpload`, `ShipmentStatus`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `RequestQueueTest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `Trip`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Support\Str`, `PlanningRbacMatrixTest`, `ErrorFormatTest.php`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **What connects `DriverException`, `Planner`, `WarehouseDeviation` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `Trip` connect `Trip` to `DistributionPlan`, `TripStatus`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `VehicleController.php`, `Illuminate\Database\Eloquent\Model`, `FieldEvent`, `Vehicle`, `TripAssignmentHistory`, `Trip`, `ConstraintEngineTest.php`, `Illuminate\Foundation\Testing\RefreshDatabase`, `ConstraintEngineTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `PlanningSchemaTest`, `TripReadinessWarning`, `FieldUpload`, `ShipmentStatus`, `PlanGherkinGapsTest`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `PlanConstraintChecker.php`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Relations\BelongsTo` to `PlanBuilderApiTest`, `Illuminate\Foundation\Http\FormRequest`, `Tests\TestCase`, `RequestStatus`, `DistributionPlan`, `RequestListQuery.php`, `Illuminate\Database\Eloquent\Model`, `LocationApiPgTest.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `Vehicle`, `RequestIntakePgTest.php`, `Location`, `RequestQueueQaTest`, `.row`, `Illuminate\Database\Eloquent\Factories\Factory`, `ConstraintEngineTest.php`, `ErpDocumentProcessor`, `CargoCompatibilityRule`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ConstraintEngineTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `LocationApiTest`, `User`, `App\Models\User`, `ShipmentStatus`, `PlanGherkinGapsTest`, `RequestQueueTest`, `RequestIntakeSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanChangeRequest`, `Illuminate\Support\Str`, `MassAssignmentRequestTest`, `App\Domain\Requests\Models\DistributionRequest`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._