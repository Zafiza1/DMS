# Graph Report - dms-t060  (2026-12-15)

## Corpus Check
- 414 files · ~403,780 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4625 nodes · 11092 edges · 202 communities (108 shown, 94 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 173 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `7b78943a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- api
- RoleCutoverRollback.php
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
- CrewMemberRequest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- App\Domain\Identity\Models\Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest
- FieldTablesSchemaTest.php
- .record
- Tests\TestCase
- ErrorCodeScanner
- App\Models\User
- Illuminate\Foundation\Testing\RefreshDatabase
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
- T060CutoverPgTest.php
- Illuminate\Console\Command
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ReadinessSchemaTest.php
- DbGrantsTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- LocationFormRequest
- PlanningRbacMatrixTest
- ErrorCatalogueTest.php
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
- T060GrantsPgTest
- CrewRoleReportTest
- RoleChangeService.php
- LocationApiPgTest.php
- T060TriggersPgTest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- LocationService
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- CrewPiiPgTest
- FieldEventFactory.php
- CrewMemberController.php
- DistributionPlan
- T060RetentionPgTest
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- 2026_12_05_220000_022_encrypt_crew_pii.php
- backend/vite.config.js
- FieldEventReview
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- scripts
- .as
- DowntimePermissionTest
- ErpSchemaTest
- LocationProblem
- ApiProblem
- TripReadinessWarning
- Shipment
- Vehicle.php
- UserFactory.php
- Reencrypt.php
- VehicleBlockMigrationTest
- scripts
- .withTwoOfEach
- ErrorFormatTest
- ErrorCatalogueTest
- 0001_01_01_000000_create_users_table.php
- RequestQueueTest
- VehicleBlockOrigin
- env
- .rawVehicle
- DistributionRequestTest
- RoleAdminPgTest
- api.php
- Location
- AppServiceProvider
- AdminTestCase
- FieldEventDiscard
- UserAdminService
- FleetMasterDataTest
- .rcr
- CrewPii.php
- LocationKey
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
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (202 total, 94 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.05
Nodes (13): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}() (+5 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "RoleCutoverRollback.php"
Cohesion: 0.10
Nodes (8): CutoverRefused, OwnerCheck, {closure#1}(), RoleCutoverRollback, {closure#1}(), {closure#3}(), RoleCutoverSignoff, RoleMapping

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (20): AuditLogger, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+12 more)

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
Cohesion: 0.18
Nodes (4): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (29): AuditLog, FieldEvent, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor (+21 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (9): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#19}(), {closure#20}() (+1 more)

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
Nodes (9): CargoCompatibilityRuleResource, {closure#1}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource (+1 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.11
Nodes (6): ApiProblem, ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (6): FieldAssistSession, RoleMigrationBatch, DistributionPlanFactory, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+25 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 52 - "App\Domain\Identity\Models\Role"
Cohesion: 0.09
Nodes (5): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), RbacLists

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - ".record"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 62 - "App\Models\User"
Cohesion: 0.16
Nodes (18): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+10 more)

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.04
Nodes (20): Vehicle, Department, Role, {closure#1}(), ViolationCode, CargoCompatibilityRule, {closure#1}(), CargoClass (+12 more)

### Community 64 - "LocationsSchemaTest.php"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "PlanChangeKind"
Cohesion: 0.05
Nodes (23): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, PlanChangeKind, Crew, Other (+15 more)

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
Cohesion: 0.12
Nodes (5): VehicleBlockType, Downtime, Maintenance, VehicleBlock, VehicleBlockFactory

### Community 80 - "RoleChangeService"
Cohesion: 0.13
Nodes (9): {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), RoleChangeService, {closure#6}(), {closure#7}() (+1 more)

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
Cohesion: 0.11
Nodes (10): {closure#8}(), {closure#9}(), VehicleAvailability, {closure#1}(), ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error (+2 more)

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.07
Nodes (11): {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, PasswordNotContainingEmail, AuthController, LocationController, LocationMigrationController (+3 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 96 - "Illuminate\Console\Command"
Cohesion: 0.13
Nodes (5): RevokeAllTokens, RoleCutoverCommand, RoleCutoverSignoffCommand, {closure#1}(), ExpireRoleChanges

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.08
Nodes (17): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}(), {closure#20}() (+9 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.06
Nodes (22): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+14 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.07
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (17): TripAssignmentHistory, AppSetting, CrewLeave, CrewMember, Shift, VehicleAttachment, DataMigrationLog, AppSettingFactory (+9 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.06
Nodes (9): AppendOnlyTriggerTest, AttributionFkTest, {closure#41}(), ImmutableColumnsTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, RetentionPathPgTest, ProtectedRows (+1 more)

### Community 114 - "LocationFormRequest"
Cohesion: 0.16
Nodes (4): LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest

### Community 118 - "ErrorCatalogueTest.php"
Cohesion: 0.06
Nodes (9): {closure#1}(), EnforcePasswordChange, RequireTokenAbility, SelectableLocation, CorrelationId, RejectMalformedJson, POST /api/v1/_c/validate(), POST /api/v1/_t/validate() (+1 more)

### Community 120 - "RbacSeeder.php"
Cohesion: 0.19
Nodes (4): RetiredRoles, DatabaseSeeder, FleetSeeder, RbacSeeder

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

### Community 131 - "RoleChangeService.php"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#5}(), {closure#1}(), {closure#3}(), {closure#4}(), PendingCredential

### Community 132 - "LocationApiPgTest.php"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.15
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 136 - "ReencryptCoverageTest.php"
Cohesion: 0.10
Nodes (3): EncryptedColumns, ReencryptCoverageTest, ReencryptFixtureCast

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "LocationService"
Cohesion: 0.16
Nodes (6): LocationSource, Master, Migration, RequestForm, RequestLocationController, LocationService

### Community 141 - "TripStatus"
Cohesion: 0.07
Nodes (21): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), PlanStatus, Active, Cancelled, Draft (+13 more)

### Community 145 - "CrewMemberController.php"
Cohesion: 0.16
Nodes (5): {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, CrewMemberResource

### Community 146 - "DistributionPlan"
Cohesion: 0.05
Nodes (21): LocationMigrationTool, {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder (+13 more)

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - "RoleCutoverRollbackTest"
Cohesion: 0.20
Nodes (3): RoleCutoverPgTest, RoleCutoverRollbackTest, CutoverScenario

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 157 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 158 - "User"
Cohesion: 0.05
Nodes (13): FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, {closure#2}() (+5 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 166 - "LocationProblem"
Cohesion: 0.31
Nodes (3): LocationProblem, {closure#1}(), GET /api/v1/_t/loc/{case}()

### Community 167 - "ApiProblem"
Cohesion: 0.21
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "TripReadinessWarning"
Cohesion: 0.15
Nodes (5): ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.03
Nodes (26): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#2}(), {closure#3}() (+18 more)

### Community 173 - "Reencrypt.php"
Cohesion: 0.18
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - ".withTwoOfEach"
Cohesion: 0.14
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 179 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 181 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 191 - "Location"
Cohesion: 0.11
Nodes (5): Location, {closure#1}(), {closure#2}(), {closure#5}(), {closure#6}()

### Community 196 - "UserAdminService"
Cohesion: 0.12
Nodes (4): RoleAdminController, AdminChangeNotification, AdminNotifier, UserAdminService

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 204 - "LocationKey"
Cohesion: 0.38
Nodes (3): {closure#4}(), {closure#5}(), LocationKey

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 212 - ".issueField"
Cohesion: 0.19
Nodes (3): TokenIssuer, TokenRevoker, RoleRemovedTokenTest

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Cancelled` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1468 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **94 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `RoleChangeService.php`, `LocationApiPgTest.php`, `RoleCutoverRollback.php`, `RequestStatus`, `Illuminate\Database\QueryException`, `Illuminate\Support\Str`, `LocationService`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `TripStatus`, `FieldEventFactory.php`, `DistributionPlan`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `FieldUpload`, `AdminProblem`, `LocationsSchemaPgTest`, `FieldEventReview`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `.as`, `Illuminate\Http\Request`, `DistributionValidationTest`, `LocationProblem`, `Shipment`, `Vehicle.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `UserFactory.php`, `FleetApiTest`, `RoleTablesSchemaTest.php`, `.withTwoOfEach`, `PlanChangeTest`, `App\Domain\Identity\Models\Role`, `Illuminate\Support\Str`, `LocationApiTest`, `RequestQueueTest`, `DistributionRequestTest`, `RoleAdminPgTest`, `Tests\TestCase`, `Location`, `Illuminate\Foundation\Testing\RefreshDatabase`, `AdminTestCase`, `FieldEventDiscard`, `PlanChangeKind`, `UserAdminService`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `RoleChangeService`, `.issueField`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `RequestIntakeSchemaTest.php`, `DbGrantsTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `ProtectedRows`, `ErrorFormatTest.php`, `ErrorCatalogueTest.php`, `FieldDevice`, `RequestQueueQaTest`, `ChangePasswordTest`?**
  _High betweenness centrality (0.202) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `Illuminate\Database\QueryException`, `DowntimePermissionTest`, `DistributionValidationTest`, `Shipment`, `ConstraintEngineTest`, `FleetApiTest`, `VehicleBlockMigrationTest`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `PlanChangeTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `Location`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErrorFormatTest.php`, `ErrorCatalogueTest.php`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.034) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.05391120507399577 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `User` to `PlanBuilderApiTest`, `LocationApiPgTest.php`, `RequestStatus`, `LocationService`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `DistributionPlan`, `LocationsSchemaPgTest`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `RequestQueueTest`, `LocationApiTest`, `DistributionRequestTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Location`, `PlanChangeKind`, `PlanGherkinGapsTest`, `RequestIntakeSchemaTest.php`, `PlanChangeRequest`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._