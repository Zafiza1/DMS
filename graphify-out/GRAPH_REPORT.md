# Graph Report - dms-t056  (2026-12-15)

## Corpus Check
- 437 files · ~413,805 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4847 nodes · 11744 edges · 220 communities (133 shown, 87 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 189 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `70b5c444`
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
- .createDraft
- ExampleTest
- autoload-dev
- extra
- laravel-boost
- Controller.php
- Illuminate\Http\Request
- PlanDetail.jsx
- with
- LocationFactory.php
- bootstrap/app.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- VehicleAttachment
- PlanBuilder.php
- AppServiceProvider.php
- Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RequestValidationSodTest
- VehicleController.php
- App\Models\User
- ErrorCodeScanner
- VehicleRequest.php
- TestCase
- DistributionRequest
- LocationMigrationTest
- PlanChangeKind
- pg.sh
- Icon
- PlanLifecycleTest
- Illuminate\Database\Eloquent\Factories\Factory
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
- PlanChangeRequest
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanChangeTest
- ErrorCatalogueTest.php
- .of
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- App\Domain\Identity\Models\Role
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- Illuminate\Database\QueryException
- ErrorFormatTest.php
- RoleCutoverTest
- DistributionRequestController.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- SuspendsHardening
- CrewRoleReportTest
- .as
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeService
- UserAdminService
- ReadinessSchemaPgTest
- Trip
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- Illuminate\Http\JsonResponse
- PlanController
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- .message
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- ConstraintEngineTest.php
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- DistributionPlan
- PlanGherkinGapsTest.php
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeSource
- ApiProblem
- 0001_01_01_000001_create_cache_table.php
- UserAdminService
- Shipment
- VehicleAvailability
- PlanConstraintChecker.php
- Reencrypt.php
- VehicleBlockMigrationTest
- Queue.jsx
- .withTwoOfEach
- LocationType
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- FieldEventReview
- CargoRuleMatrixTest.php
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- TripJobStatus
- Illuminate\Support\Facades\DB
- AppServiceProvider
- AdminTestCase
- .hasPermission
- EncryptedColumns
- AdminChangeNotification
- MultiRoleSodTest
- UserFactory.php
- .rcr
- Illuminate\Console\Command
- 2026_12_03_050100_create_distribution_requests_tables.php
- VehicleFactory.php
- backend/vite.config.js
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- StopRole
- 2026_12_04_100000_create_fleet_tables.php
- ApprovalAction
- 2026_12_03_050200_create_audit_outbox_tables.php
- .role
- scripts
- VehicleBlockType
- 2026_12_05_100000_010_create_locations_and_data_migration_log.php
- 2026_12_05_250000_025_users_must_change_password.php
- scripts
- VehicleOwnership
- .rawVehicle

## God Nodes (most connected - your core abstractions)
1. `User` - 240 edges
2. `DistributionRequest` - 116 edges
3. `DistributionPlan` - 91 edges
4. `Vehicle` - 86 edges
5. `RoleChangeRequest` - 56 edges
6. `Icon()` - 51 edges
7. `TestCase` - 50 edges
8. `Trip` - 48 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `CrewMember` - 45 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#11}()` --references--> `RequestStatus`  [EXTRACTED]
  backend/app/Domain/Requests/Http/Queries/RequestListQuery.php → backend/app/Domain/Requests/Enums/RequestStatus.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#10}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#11}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (220 total, 87 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}()

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.14
Nodes (11): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+3 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (17): {closure#8}(), RequestStatus, Cancelled, Closed, Draft, InProgress, InReview, Planned (+9 more)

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
Cohesion: 0.17
Nodes (4): AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.04
Nodes (16): AuditLog, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun (+8 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (8): RequestPriority, High, Low, Normal, Urgent, {closure#11}(), {closure#19}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.11
Nodes (7): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), RoleCutoverRollback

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
Cohesion: 0.08
Nodes (3): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (8): CrewMemberResource, AuthController, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "bootstrap/app.php"
Cohesion: 0.13
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.06
Nodes (7): FieldAssistSession, Department, RoleMigrationBatch, ChecklistItem, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (26): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+18 more)

### Community 50 - "VehicleAttachment"
Cohesion: 0.16
Nodes (4): {closure#1}(), VehicleAttachment, {closure#1}(), VehicleDocumentController

### Community 51 - "PlanBuilder.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), LocationMigrationTool, {closure#1}(), {closure#2}(), PlanBuilder, CodeSequence

### Community 53 - "Role"
Cohesion: 0.10
Nodes (7): {closure#1}(), PendingCredential, Permission, Role, {closure#1}(), {closure#2}(), {closure#3}()

### Community 54 - "LocationApiTest"
Cohesion: 0.06
Nodes (10): SelectableLocation, ErrorFormatTest, POST /api/v1/_t/validate(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+2 more)

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.04
Nodes (21): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#24}(), {closure#25}() (+13 more)

### Community 60 - "App\Models\User"
Cohesion: 0.07
Nodes (18): {closure#1}(), {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 62 - "VehicleRequest.php"
Cohesion: 0.11
Nodes (4): {closure#13}(), {closure#2}(), VehicleResource, DocumentStatus

### Community 63 - "TestCase"
Cohesion: 0.09
Nodes (4): CargoRuleHseGateTest, ExampleTest, RevokeAllTokensTest, TestCase

### Community 64 - "DistributionRequest"
Cohesion: 0.09
Nodes (8): DistributionRequest, {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), IntakeService, UrgentReason, {closure#4}()

### Community 66 - "PlanChangeKind"
Cohesion: 0.10
Nodes (12): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, PlanChangeKind, Crew, Other (+4 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (9): CrewLeave, AppSettingFactory, CrewLeaveFactory, CrewMemberFactory, DistributionPlanFactory, DistributionRequestFactory, RoleChangeRequestFactory, TripFactory (+1 more)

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
Nodes (7): {closure#3}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#6}(), {closure#7}()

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
Cohesion: 0.22
Nodes (4): {closure#28}(), {closure#29}(), PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 87 - "RoleChangeRequest"
Cohesion: 0.12
Nodes (3): RoleChangeController, RoleChangePolicy, RoleChangeRequest

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 96 - "PlanChangeRequest"
Cohesion: 0.12
Nodes (6): PlanChangeDecided, PlanChangeRequested, PlanChangeController, PlanChangeResource, PlanChangeRequest, PlanChangeRequestPolicy

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.09
Nodes (16): {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}(), {closure#20}() (+8 more)

### Community 102 - "ErrorCatalogueTest.php"
Cohesion: 0.10
Nodes (3): ViolationCode, GET /api/v1/_c/rules(), POST /api/v1/_c/validate()

### Community 103 - ".of"
Cohesion: 0.12
Nodes (14): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService, {closure#1}(), ConstraintRefusal (+6 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "App\Domain\Identity\Models\Role"
Cohesion: 0.06
Nodes (3): {closure#1}(), {closure#3}(), RoleMapping

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.19
Nodes (3): {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (8): FieldDevice, AppSetting, Shift, DataMigrationLog, DataMigrationLogFactory, FieldDeviceFactory, ShiftFactory, {closure#41}()

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.11
Nodes (4): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, PendingCredentialsPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.05
Nodes (22): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+14 more)

### Community 118 - "ErrorFormatTest.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#2}(), CrewMemberRequest, EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, {closure#15}(), CorrelationId (+3 more)

### Community 120 - "DistributionRequestController.php"
Cohesion: 0.12
Nodes (4): DistributionRequestController, DistributionRequestResource, AttachmentService, RequestWarnings

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.12
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.13
Nodes (4): TokenIssuer, TokenRevoker, ChangePasswordTest, RoleRemovedTokenTest

### Community 126 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.04
Nodes (13): FieldUpload, {closure#2}(), {closure#10}(), PlanVersion, TripStop, ChecklistItemChange, TripCheckIn, TripChecklist (+5 more)

### Community 127 - ".rotateKeys"
Cohesion: 0.18
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 131 - ".as"
Cohesion: 0.09
Nodes (5): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest

### Community 132 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (12): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest, CancelDistributionRequest, IndonesianMessages, {closure#1}(), IntakeRules (+4 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 138 - "RoleChangeService"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#2}(), RoleChangeService

### Community 139 - "UserAdminService"
Cohesion: 0.30
Nodes (3): {closure#1}(), UserAdminController, UserAdminResource

### Community 141 - "Trip"
Cohesion: 0.07
Nodes (8): FieldEventDiscard, ReadinessResourceType, Crew, Vehicle, TripReadinessWarning, Trip, FieldEventDiscardFactory, TripReadinessWarningFactory

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.10
Nodes (7): AuditLogger, {closure#4}(), CrewMemberController, RoleChangeResource, LocationMigrationController, CargoCompatibilityRuleController, {closure#1}()

### Community 149 - "Illuminate\Foundation\Testing\DatabaseTransactions"
Cohesion: 0.05
Nodes (3): ChangeNotApplicable, TokenLifetimePgTest, VehicleApiPgTest

### Community 150 - ".message"
Cohesion: 0.15
Nodes (3): VehicleProblem, AdminProblem, RequestProblem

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
Cohesion: 0.18
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 156 - "ConstraintEngineTest.php"
Cohesion: 0.09
Nodes (9): CargoCompatibilityRule, {closure#1}(), CargoCompatibilityRulePolicy, CargoClass, Fragile, General, Hazardous, LiquidGas (+1 more)

### Community 158 - "User"
Cohesion: 0.06
Nodes (10): CrewMember, {closure#1}(), Vehicle, FleetPolicy, UserAdminPolicy, LocationPolicy, User, DmsSeeder (+2 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "DistributionPlan"
Cohesion: 0.09
Nodes (8): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, DistributionPlan, DistributionPlanPolicy

### Community 162 - "PlanGherkinGapsTest.php"
Cohesion: 0.12
Nodes (3): {closure#1}(), {closure#6}(), {closure#7}()

### Community 165 - "ErpSchemaTest"
Cohesion: 0.12
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 166 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 167 - "ApiProblem"
Cohesion: 0.22
Nodes (4): ApiProblem, ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "UserAdminService"
Cohesion: 0.16
Nodes (3): RoleAdminController, AdminNotifier, UserAdminService

### Community 170 - "Shipment"
Cohesion: 0.05
Nodes (17): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#5}(), {closure#7}() (+9 more)

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.11
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#5}()

### Community 173 - "Reencrypt.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 176 - ".withTwoOfEach"
Cohesion: 0.17
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 177 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 181 - "UserAdminService.php"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 184 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 185 - "CargoRuleMatrixTest.php"
Cohesion: 0.24
Nodes (4): ConstraintViolation, RuleSeverity, Error, Warning

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 190 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 191 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (6): VehicleTestCase, {closure#2}(), RealLoginTest, IntakeFixtures, LegacyGrants, RbacLists

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 200 - "Illuminate\Console\Command"
Cohesion: 0.14
Nodes (3): RevokeAllTokens, {closure#1}(), ExpireRoleChanges

### Community 201 - "2026_12_03_050100_create_distribution_requests_tables.php"
Cohesion: 0.25
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.21
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

### Community 203 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 204 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 209 - "ApprovalAction"
Cohesion: 0.29
Nodes (6): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate

### Community 210 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 212 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 213 - "VehicleBlockType"
Cohesion: 0.40
Nodes (4): VehicleBlockType, Downtime, Maintenance, {closure#1}()

### Community 217 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **124 isolated node(s):** `Draft`, `Submitted`, `InReview`, `Validated`, `Revision` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1492 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **87 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `PlanLifecycle.php`, `Illuminate\Database\QueryException`, `RoleChangeService`, `UserAdminService`, `Illuminate\Database\Eloquent\Model`, `Trip`, `RequestListQuery.php`, `FieldEvent`, `Illuminate\Http\JsonResponse`, `RoleCutover`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `LocationsSchemaPgTest`, `ConstraintEngineTest.php`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `DistributionPlan`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\Schema`, `UserAdminService`, `Shipment`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `.withTwoOfEach`, `PlanBuilder.php`, `AppServiceProvider.php`, `UserAdminService.php`, `Role`, `LocationApiTest`, `FieldEventReview`, `CargoRuleMatrixTest.php`, `DbGrantsTest.php`, `RoleAdminPgTest`, `App\Models\User`, `RequestQueueTest`, `Illuminate\Support\Facades\DB`, `TestCase`, `AdminTestCase`, `PlanChangeKind`, `.hasPermission`, `Illuminate\Database\Eloquent\Factories\Factory`, `PlanChangeQaTest`, `VehicleBlock`, `.record`, `RoleChangeRequest`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RetentionPathPgTest.php`, `PlanChangeRequest`, `ErrorCatalogueTest.php`, `.of`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `Location`, `Illuminate\Database\QueryException`, `ErrorFormatTest.php`, `RequestQueueQaTest`, `ChangePasswordTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`?**
  _High betweenness centrality (0.169) - this node is a cross-community bridge._
- **What connects `Draft`, `Submitted`, `InReview` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `PlanBuilderApiTest`, `Illuminate\Foundation\Http\FormRequest`, `PlanLifecycle.php`, `RequestStatus`, `Illuminate\Database\QueryException`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `.message`, `.createDraft`, `LocationsSchemaPgTest`, `ConstraintEngineTest.php`, `User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\Schema`, `Shipment`, `ConstraintEngineTest`, `PlanBuilder.php`, `RequestQueueTest`, `Role`, `LocationApiTest`, `RequestValidationSodTest`, `CargoRuleMatrixTest.php`, `VehicleRequest.php`, `Illuminate\Support\Facades\DB`, `.hasPermission`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestIntakeSchemaTest.php`, `.of`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `Illuminate\Database\QueryException`, `DistributionRequestController.php`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.046) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `User` to `PlanBuilderApiTest`, `.as`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Http\JsonResponse`, `.createDraft`, `ConstraintEngineTest.php`, `PlanGherkinGapsTest.php`, `Illuminate\Support\Facades\Schema`, `VehicleAvailability`, `PlanConstraintChecker.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `VehicleAttachment`, `CargoRuleMatrixTest.php`, `VehicleController.php`, `App\Models\User`, `VehicleAvailability.php`, `VehicleRequest.php`, `Illuminate\Support\Facades\DB`, `PlanLifecycleTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `VehicleFactory.php`, `PlanGherkinGapsTest`, `VehicleBlock`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `.of`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Database\QueryException`, `Illuminate\Support\Str`, `Illuminate\Database\Eloquent\Relations\BelongsTo`?**
  _High betweenness centrality (0.037) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._