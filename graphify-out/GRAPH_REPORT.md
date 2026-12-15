# Graph Report - dms-t050  (2026-12-15)

## Corpus Check
- 475 files · ~431,437 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 5135 nodes · 12655 edges · 229 communities (127 shown, 102 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 235 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `0c215f11`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- DistributionPlan
- RequestStatus
- Illuminate\Database\QueryException
- RouteRbacMatrixTest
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
- .createDraft
- PlanDetail.jsx
- with
- LocationFactory.php
- ApiProblem
- Trip
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- Illuminate\Http\JsonResponse
- LocationType
- AppServiceProvider.php
- Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RuntimeException
- FieldTablesSchemaTest.php
- VehicleController.php
- App\Models\User
- ErpCursor
- FleetMasterDataTest
- User
- IntakeService
- LocationMigrationTest
- PlanChangeApplier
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
- .record
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- RoleChangeController
- FleetDetailSchemaPgTest.php
- ErpDocument
- ErpSyncServiceTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- VehicleController
- CrewPiiMigrationTest
- Illuminate\Foundation\Http\FormRequest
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
- Illuminate\Database\Eloquent\Factories\HasFactory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- ErpSyncServiceTest.php
- ConstraintViolation
- Closure
- .hash
- VehicleAttachment
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- DistributionRequest
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- Illuminate\Foundation\Testing\RefreshDatabase
- .message
- .as
- Illuminate\Validation\Validator
- PlanChangeTest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeService
- ReadinessSchemaPgTest.php
- DbGrantsTest.php
- ErpSchemaPgTest.php
- AttributionFkTest
- .as
- LocationsSchemaTest
- ErpRequestMapper.php
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- Queue.jsx
- .assertTriggerRefuses
- ConstraintEngineTest.php
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- LocationApiPgTest.php
- FieldDevice
- PHPUnit\Framework\Attributes\DataProvider
- ErpSchemaTest
- ErpSyncFixtures
- CrewPii
- CrewRoleReportTest.php
- RuntimeException
- Shipment
- VehicleBlockService
- PlanConstraintChecker.php
- Reencrypt.php
- VehicleBlockMigrationTest
- Illuminate\Database\Eloquent\Factories\Factory
- .withTwoOfEach
- MultiRoleSodTest
- backend/vite.config.js
- Tests\Support\PgTestCase
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- ErpConnectionSecretTest
- Illuminate\Support\Carbon
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- VehicleBlockService.php
- RbacCatalogueTest.php
- CrewRole
- AdminTestCase
- MockErpAdapterTest
- EncryptedColumns
- AdminChangeNotification
- FieldAssistSession
- 2026_12_03_050200_create_audit_outbox_tables.php
- .rcr
- CrewPiiPgTest
- 2026_12_05_220000_022_encrypt_crew_pii.php
- ErrorFormatTest
- RoleCutoverRollbackTest.php
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- scripts
- 2026_12_05_250000_025_users_must_change_password.php
- scripts
- .role
- TokenMigrationGuardTest
- FieldEventDiscard
- CrewLeave
- 2026_12_04_000000_add_distribution_validation_fields.php
- TokenAbilityMatrixTest
- VehicleOwnership
- CloseSetupMode.php
- .rawVehicle
- PendingCredentialsPgTest
- StopRole
- TokenMigrationGuardPgTest
- 0001_01_01_000001_create_cache_table.php
- 2026_12_04_100000_create_fleet_tables.php
- RevokeAllTokensTest
- UserFactory

## God Nodes (most connected - your core abstractions)
1. `User` - 238 edges
2. `DistributionRequest` - 133 edges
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
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#1}()` --calls--> `RbacSeeder`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutover.php → backend/database/seeders/RbacSeeder.php
- `{closure#4}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Http/Requests/PlanRequest.php → backend/app/Domain/Requests/Models/DistributionRequest.php
- `{closure#10}()` --references--> `DistributionRequest`  [EXTRACTED]
  backend/app/Domain/Planning/Services/PlanLifecycle.php → backend/app/Domain/Requests/Models/DistributionRequest.php

## Import Cycles
- None detected.

## Communities (229 total, 102 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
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

### Community 5 - "DistributionPlan"
Cohesion: 0.06
Nodes (15): AuditLogger, StorePlanChangeRequest, PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded (+7 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (23): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+15 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.13
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

### Community 8 - "RouteRbacMatrixTest"
Cohesion: 0.09
Nodes (6): PlanningRbacMatrixTest, RbacMatrix, {closure#1}(), {closure#2}(), RouteRbacMatrixTest, RunsRbacMatrix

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
Cohesion: 0.05
Nodes (10): TokenRevoker, TokenValidity, PermissionCatalogue, {closure#1}(), AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest (+2 more)

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (28): AuditLog, FieldEvent, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#2}(), {closure#1}(), ErpConnection (+20 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (8): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#19}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.13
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

### Community 22 - "FieldUpload"
Cohesion: 0.12
Nodes (4): FieldUpload, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (10): CrewMemberResource, PlanChangeController, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource (+2 more)

### Community 37 - ".createDraft"
Cohesion: 0.06
Nodes (4): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ApiProblem"
Cohesion: 0.22
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

### Community 44 - "Trip"
Cohesion: 0.06
Nodes (6): Department, RoleMigrationBatch, Trip, TripChecklist, RoleMigrationBatchFactory, TripFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (28): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+20 more)

### Community 50 - "Illuminate\Http\JsonResponse"
Cohesion: 0.07
Nodes (12): {closure#4}(), CrewMemberController, {closure#2}(), CrewMemberRequest, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource (+4 more)

### Community 51 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 53 - "Role"
Cohesion: 0.07
Nodes (11): {closure#1}(), PendingCredential, Permission, RetiredRoles, Role, {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.09
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "RuntimeException"
Cohesion: 0.09
Nodes (10): ErpOwnershipLost, ErpSyncInProgress, ErpFailureTracker, {closure#1}(), ErpRunRegistry, {closure#1}(), {closure#2}(), {closure#3}() (+2 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.07
Nodes (9): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#24}(), {closure#4}() (+1 more)

### Community 60 - "App\Models\User"
Cohesion: 0.20
Nodes (17): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+9 more)

### Community 61 - "ErpCursor"
Cohesion: 0.12
Nodes (5): ErpPartner, ErpRejectedDocument, {closure#1}(), {closure#4}(), ErpPayloadMapper

### Community 63 - "User"
Cohesion: 0.04
Nodes (16): CrewMember, {closure#1}(), Vehicle, FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, DistributionPlanPolicy (+8 more)

### Community 64 - "IntakeService"
Cohesion: 0.18
Nodes (5): DistributionRequestController, AttachmentService, IntakeService, RequestService, RequestWarnings

### Community 66 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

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
Cohesion: 0.15
Nodes (4): {closure#1}(), {closure#6}(), {closure#7}(), PlanGherkinGapsTest

### Community 79 - "VehicleBlock"
Cohesion: 0.11
Nodes (6): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlock, VehicleBlockFactory

### Community 80 - ".record"
Cohesion: 0.16
Nodes (10): {closure#3}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#6}() (+2 more)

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
Nodes (4): {closure#28}(), {closure#29}(), VehicleAvailability, PlanConstraintChecker

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "ErpDocument"
Cohesion: 0.10
Nodes (7): ErpDocument, ErpOutcome, ErpRequestDraft, ErpRequestMapper, {closure#1}(), {closure#2}(), ErpDocumentProcessor

### Community 90 - "ErpSyncServiceTest"
Cohesion: 0.16
Nodes (3): MockErpAdapter, __construct(), ErpSyncServiceTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 93 - "VehicleController"
Cohesion: 0.11
Nodes (6): {closure#25}(), VehicleController, VehicleRequest, {closure#2}(), {closure#3}(), VehicleDetailResource

### Community 96 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.11
Nodes (7): CancelDistributionRequest, IndonesianMessages, IntakeRules, StoreDistributionRequest, UpdateDistributionRequest, UploadRequestAttachment, ValidateDistributionRequest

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
Cohesion: 0.05
Nodes (32): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+24 more)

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
Cohesion: 0.05
Nodes (10): ReadinessResourceType, Crew, Vehicle, AppSetting, Shift, TripReadinessWarning, DataMigrationLog, DataMigrationLogFactory (+2 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.12
Nodes (5): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ErpFixtures, ProtectedRows, ReadinessFixtures

### Community 114 - "Location"
Cohesion: 0.05
Nodes (25): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+17 more)

### Community 115 - "ErpSyncServiceTest.php"
Cohesion: 0.14
Nodes (6): ErpCursor, ErpPage, ErpAdapterResolver, ErpSourceAdapter, ErpAdapterException, fetchChanges()

### Community 117 - "ConstraintViolation"
Cohesion: 0.20
Nodes (6): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning, GET /api/v1/_t/rules()

### Community 118 - "Closure"
Cohesion: 0.06
Nodes (11): {closure#1}(), EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, SelectableLocation, RejectMalformedJson, {closure#1}(), {closure#2}() (+3 more)

### Community 120 - "VehicleAttachment"
Cohesion: 0.15
Nodes (4): {closure#1}(), VehicleAttachment, {closure#1}(), VehicleDocumentController

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.14
Nodes (3): TokenIssuer, ChangePasswordTest, RoleRemovedTokenTest

### Community 125 - "DistributionRequest"
Cohesion: 0.07
Nodes (5): DistributionRequestResource, DistributionRequest, {closure#1}(), {closure#2}(), {closure#4}()

### Community 127 - ".rotateKeys"
Cohesion: 0.18
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.06
Nodes (5): {closure#1}(), ErpMapperTest, ErpPriorityTest, VehicleTestCase, IntakeFixtures

### Community 130 - ".message"
Cohesion: 0.18
Nodes (4): RequestProblem, {closure#1}(), {closure#3}(), UrgentReason

### Community 131 - ".as"
Cohesion: 0.09
Nodes (5): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest

### Community 132 - "Illuminate\Validation\Validator"
Cohesion: 0.11
Nodes (6): {closure#2}(), {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest, {closure#1}()

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#4}(), Migration013Rollback

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.27
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "RoleChangeService"
Cohesion: 0.11
Nodes (6): {closure#1}(), ExpireRoleChanges, RoleAdminController, AdminNotifier, RoleChangeService, UserAdminService

### Community 146 - "ErpRequestMapper.php"
Cohesion: 0.24
Nodes (5): {closure#1}(), ErpLine, {closure#2}(), {closure#1}(), {closure#3}()

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.14
Nodes (5): RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff, report(), up()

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

### Community 156 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 158 - "ConstraintEngineTest.php"
Cohesion: 0.08
Nodes (10): ViolationCode, CargoCompatibilityRule, {closure#1}(), CargoCompatibilityRulePolicy, CargoClass, Fragile, General, Hazardous (+2 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 166 - "ErpSyncFixtures"
Cohesion: 0.18
Nodes (4): ErpRunLogTest, ErpAppRolePgTest, ErpConcurrencyPgTest, ErpSyncFixtures

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (29): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), TripJobStatus, Cancelled (+21 more)

### Community 171 - "VehicleBlockService"
Cohesion: 0.14
Nodes (6): {closure#27}(), VehicleProblem, {closure#2}(), VehicleBlockService, VehicleExpiryService, VehicleNotifier

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.12
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#5}()

### Community 173 - "Reencrypt.php"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (12): FieldEventReview, AppSettingFactory, DistributionPlanFactory, DistributionRequestFactory, FieldEventFactory, FieldEventReviewFactory, VehicleAttachmentFactory, {closure#3}() (+4 more)

### Community 178 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 181 - "UserAdminService.php"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 185 - "Illuminate\Support\Carbon"
Cohesion: 0.22
Nodes (3): {closure#13}(), VehicleResource, DocumentStatus

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 190 - "VehicleBlockService.php"
Cohesion: 0.18
Nodes (5): VehicleBlockType, Downtime, Maintenance, {closure#26}(), {closure#1}()

### Community 192 - "CrewRole"
Cohesion: 0.14
Nodes (5): CrewRole, Crew, Driver, Helper, CrewMemberFactory

### Community 197 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 198 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 204 - "TripStatus"
Cohesion: 0.17
Nodes (11): TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit, PartiallyCompleted (+3 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 209 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 215 - "2026_12_04_000000_add_distribution_validation_fields.php"
Cohesion: 0.22
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}()

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 222 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

## Knowledge Gaps
- **124 isolated node(s):** `DriverException`, `Planner`, `WarehouseDeviation`, `Approved`, `Cancelled` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1523 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **102 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanBuilderApiTest`, `DistributionPlan`, `Illuminate\Support\Facades\DB`, `RoleChangeService`, `RbacCatalogueTest`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `DbGrantsTest.php`, `.as`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `FieldUpload`, `AdminProblem`, `LocationsSchemaPgTest`, `TripAssignmentHistory`, `ConstraintEngineTest.php`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `LocationApiPgTest.php`, `FieldDevice`, `Illuminate\Http\Request`, `Shipment`, `RoleTablesSchemaTest.php`, `Trip`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Http\JsonResponse`, `AppServiceProvider.php`, `UserAdminService.php`, `Role`, `LocationApiTest`, `RequestQueueTest`, `RoleAdminPgTest`, `RbacCatalogueTest.php`, `CrewRole`, `AdminTestCase`, `AdminChangeNotification`, `FieldAssistSession`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `RoleCutoverRollbackTest.php`, `VehicleBlock`, `.record`, `FieldEventDiscard`, `CrewLeave`, `FleetDetailSchemaPgTest.php`, `CloseSetupMode.php`, `RequestIntakeSchemaTest.php`, `ProtectedRows.php`, `ErrorCatalogueTest.php`, `.of`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `.userWith`, `Location`, `Closure`, `RequestQueueQaTest`, `ChangePasswordTest`?**
  _High betweenness centrality (0.125) - this node is a cross-community bridge._
- **What connects `DriverException`, `Planner`, `WarehouseDeviation` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `DistributionRequest` to `Illuminate\Foundation\Testing\RefreshDatabase`, `.message`, `PlanBuilderApiTest`, `Illuminate\Validation\Validator`, `DistributionPlan`, `RequestStatus`, `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `ErpRequestMapper.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `LocationsSchemaPgTest`, `ConstraintEngineTest.php`, `RequestIntakePgTest.php`, `LocationApiPgTest.php`, `Illuminate\Http\Request`, `.createDraft`, `Shipment`, `ConstraintEngineTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `RequestQueueTest`, `LocationApiTest`, `RuntimeException`, `User`, `IntakeService`, `ErpDocument`, `ErpSyncServiceTest`, `RequestIntakeSchemaTest.php`, `Illuminate\Foundation\Http\FormRequest`, `.of`, `RequestDataMigrationTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Location`, `ErpSyncServiceTest.php`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.08695652173913043 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `User` to `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanBuilderApiTest`, `.as`, `Illuminate\Validation\Validator`, `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Model`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `ConstraintEngineTest.php`, `PHPUnit\Framework\Attributes\DataProvider`, `RuntimeException`, `VehicleBlockService`, `Trip`, `PlanConstraintChecker.php`, `ConstraintEngineTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Http\JsonResponse`, `VehicleController.php`, `VehicleAvailability.php`, `VehicleBlockService.php`, `PlanLifecycleTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `VehicleController`, `.of`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `VehicleAttachment`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._