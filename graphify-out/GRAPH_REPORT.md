# Graph Report - dms-t070  (2026-12-15)

## Corpus Check
- 471 files · ~425,342 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 5087 nodes · 12523 edges · 215 communities (125 shown, 90 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 235 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `df36dd98`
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
- .createDraft
- PlanDetail.jsx
- with
- LocationFactory.php
- ApiProblem
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- Illuminate\Http\JsonResponse
- CodeSequence
- AppServiceProvider.php
- App\Domain\Identity\Models\Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RuntimeException
- FieldTablesSchemaTest.php
- VehicleController.php
- App\Models\User
- ErpCursor
- FleetMasterDataTest.php
- Illuminate\Support\Facades\DB
- DistributionRequestController.php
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
- ErpConnection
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
- PlanningRbacMatrixTest
- ConstraintViolation
- Closure
- .hash
- RbacSeeder.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- IntakeService
- RoleChangeRequest
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- PlanChangeTest.php
- .message
- .as
- Illuminate\Validation\Rule
- PlanChangeTest
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Illuminate\Support\Str
- RoleChangeService
- ReadinessSchemaPgTest
- RequestIntakePgTest
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- PlanChangeController
- ErpRequestMapper.php
- RoleCutoverPgTest.php
- FieldTablesPgTest
- Tests\TestCase
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- Queue.jsx
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- Migration015Rollback
- FieldDevice
- DowntimePermissionTest
- ErpSchemaTest
- ErpMapperTest
- .row
- TripJobStatus
- VehicleBlockMigrationTest.php
- Shipment
- Vehicle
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
- .windowDays
- RoleAdminPgTest
- api.php
- VehicleAvailability.php
- ReadinessSchemaPgTest.php
- RbacCatalogueTest.php
- AppServiceProvider
- AdminTestCase
- EncryptedColumns
- AdminChangeNotification
- 0001_01_01_000002_create_jobs_table.php
- 2026_12_03_050200_create_audit_outbox_tables.php
- .rcr
- 2026_12_05_150000_015_request_data_migration.php
- VehicleFactory.php
- RoleCutoverRollbackTest.php
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- scripts
- 2026_12_05_250000_025_users_must_change_password.php
- scripts
- .role
- VehicleOwnership
- .rawVehicle
- PendingCredentialsPgTest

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
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#2}()` --calls--> `RequestItem`  [INFERRED]
  backend/app/Domain/Integrations/Erp/Mapping/ErpRequestMapper.php → backend/app/Domain/Requests/Models/RequestItem.php
- `{closure#3}()` --calls--> `RequestLocation`  [EXTRACTED]
  backend/app/Domain/Integrations/Erp/Mapping/ErpRequestMapper.php → backend/app/Domain/Requests/Models/RequestLocation.php
- `__construct()` --references--> `MockErpAdapter`  [EXTRACTED]
  backend/tests/Feature/Erp/ErpSyncServiceTest.php → backend/app/Domain/Integrations/Erp/Mock/MockErpAdapter.php

## Import Cycles
- None detected.

## Communities (215 total, 90 thin omitted)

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

### Community 5 - "DistributionPlan"
Cohesion: 0.05
Nodes (16): PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded, {closure#2}(), PlanController (+8 more)

### Community 6 - "RequestStatus"
Cohesion: 0.06
Nodes (24): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+16 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#4}(), LocationApiPgTest, PgHarnessTest, PgRequirement, PgTestCase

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
Cohesion: 0.03
Nodes (22): AuditLog, Department, Permission, Role, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, {closure#2}() (+14 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.08
Nodes (7): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#20}()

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
Cohesion: 0.10
Nodes (6): FieldUpload, {closure#10}(), TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (11): CrewMemberResource, VehicleResource, {closure#1}(), UserAdminController, UserAdminResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource (+3 more)

### Community 37 - ".createDraft"
Cohesion: 0.05
Nodes (5): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest, IntakeFixtures

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "ApiProblem"
Cohesion: 0.23
Nodes (3): ApiProblem, ErrorRenderer, {closure#4}()

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.08
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+25 more)

### Community 50 - "Illuminate\Http\JsonResponse"
Cohesion: 0.08
Nodes (10): AuditLogger, {closure#4}(), CrewMemberController, VehicleDocumentController, RoleChangeResource, AuthController, LocationMigrationController, RequestLocationController (+2 more)

### Community 51 - "CodeSequence"
Cohesion: 0.08
Nodes (11): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}() (+3 more)

### Community 53 - "App\Domain\Identity\Models\Role"
Cohesion: 0.13
Nodes (6): {closure#1}(), PendingCredential, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}()

### Community 54 - "LocationApiTest"
Cohesion: 0.06
Nodes (10): SelectableLocation, ErrorFormatTest, POST /api/v1/_t/validate(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+2 more)

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "RuntimeException"
Cohesion: 0.07
Nodes (14): ErpAdapterResolver, ErpSourceAdapter, ErpAdapterException, ErpOwnershipLost, ErpSyncInProgress, ErpFailureTracker, {closure#1}(), ErpRunRegistry (+6 more)

### Community 59 - "VehicleController.php"
Cohesion: 0.06
Nodes (11): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#24}(), {closure#26}() (+3 more)

### Community 60 - "App\Models\User"
Cohesion: 0.14
Nodes (18): DistributionRequestPolicy, {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}() (+10 more)

### Community 61 - "ErpCursor"
Cohesion: 0.07
Nodes (9): ErpCursor, ErpPage, ErpPartner, ErpRejectedDocument, {closure#1}(), {closure#4}(), ErpPayloadMapper, fetchChanges() (+1 more)

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.04
Nodes (11): CrewMember, {closure#1}(), Vehicle, FleetPolicy, DmsSeeder, CargoRuleHseGateTest, ExampleTest, RealLoginTest (+3 more)

### Community 66 - "PlanChangeApplier"
Cohesion: 0.12
Nodes (9): StorePlanChangeRequest, PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split (+1 more)

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 71 - "PlanChangeQaTest"
Cohesion: 0.07
Nodes (4): CrewRoleReportTest, LocationsSchemaTest, PlanChangeQaTest, TokenMigrationGuardTest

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
Cohesion: 0.25
Nodes (7): {closure#3}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}()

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
Cohesion: 0.18
Nodes (5): {closure#28}(), {closure#29}(), VehicleAvailability, PlanConstraintChecker, GET /api/v1/_t/rules()

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "ErpDocument"
Cohesion: 0.11
Nodes (7): ErpDocument, ErpOutcome, ErpRequestDraft, ErpRequestMapper, {closure#1}(), {closure#2}(), ErpDocumentProcessor

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 93 - "ErpConnection"
Cohesion: 0.06
Nodes (7): {closure#1}(), ErpConnection, ErpSyncCursor, ErpSyncFailure, ErpSyncRun, ErpSyncRunItem, ErpFixtures

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 96 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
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
Cohesion: 0.06
Nodes (30): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+22 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 110 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.05
Nodes (10): FieldEventDiscard, AppSetting, Shift, {closure#1}(), VehicleAttachment, {closure#1}(), DataMigrationLog, DataMigrationLogFactory (+2 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.14
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.05
Nodes (21): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+13 more)

### Community 117 - "ConstraintViolation"
Cohesion: 0.24
Nodes (5): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning

### Community 118 - "Closure"
Cohesion: 0.10
Nodes (8): EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, CorrelationId, RejectMalformedJson, {closure#1}(), {closure#2}(), {closure#3}()

### Community 120 - "RbacSeeder.php"
Cohesion: 0.14
Nodes (6): RetiredRoles, PermissionCatalogue, DatabaseSeeder, FleetSeeder, {closure#1}(), RbacSeeder

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.10
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.13
Nodes (4): TokenIssuer, TokenRevoker, ChangePasswordTest, RoleRemovedTokenTest

### Community 125 - "IntakeService"
Cohesion: 0.13
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), IntakeService, RequestWarnings, {closure#4}()

### Community 126 - "RoleChangeRequest"
Cohesion: 0.10
Nodes (3): RoleChangePolicy, {closure#5}(), RoleChangeRequest

### Community 127 - ".rotateKeys"
Cohesion: 0.18
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 130 - ".message"
Cohesion: 0.16
Nodes (3): RequestProblem, AttachmentService, UrgentReason

### Community 131 - ".as"
Cohesion: 0.09
Nodes (6): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest, VehicleTestCase

### Community 132 - "Illuminate\Validation\Rule"
Cohesion: 0.08
Nodes (18): CrewRole, Crew, Driver, Helper, {closure#1}(), {closure#2}(), CrewMemberRequest, StopRole (+10 more)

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
Cohesion: 0.14
Nodes (6): {closure#1}(), ExpireRoleChanges, RoleAdminController, AdminNotifier, RoleChangeService, UserAdminService

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 146 - "ErpRequestMapper.php"
Cohesion: 0.19
Nodes (5): {closure#1}(), ErpLine, {closure#2}(), {closure#1}(), {closure#3}()

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.09
Nodes (5): RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff, report(), up()

### Community 149 - "Tests\TestCase"
Cohesion: 0.09
Nodes (6): ErpPriorityTest, ErpRunLogTest, ErpAppRolePgTest, ErpConcurrencyPgTest, VehicleApiPgTest, ErpSyncFixtures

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

### Community 156 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 158 - "User"
Cohesion: 0.08
Nodes (12): UserAdminPolicy, LocationPolicy, CargoCompatibilityRule, {closure#1}(), CargoCompatibilityRulePolicy, CargoClass, Fragile, General (+4 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 161 - "Migration015Rollback"
Cohesion: 0.22
Nodes (3): {closure#1}(), Migration015Rollback, OperatorIdentity

### Community 167 - ".row"
Cohesion: 0.27
Nodes (8): {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 168 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 169 - "VehicleBlockMigrationTest.php"
Cohesion: 0.06
Nodes (7): ReadinessResourceType, Crew, Vehicle, CrewLeave, TripReadinessWarning, CrewLeaveFactory, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (21): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), ViolationCode, {closure#5}() (+13 more)

### Community 171 - "Vehicle"
Cohesion: 0.07
Nodes (13): VehicleBlockType, Downtime, Maintenance, {closure#25}(), VehicleController, VehicleRequest, VehicleProblem, VehicleDetailResource (+5 more)

### Community 172 - "PlanConstraintChecker.php"
Cohesion: 0.08
Nodes (10): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), {closure#1}(), {closure#5}() (+2 more)

### Community 173 - "Reencrypt.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.05
Nodes (11): FieldEventReview, AppSettingFactory, CrewMemberFactory, DistributionPlanFactory, DistributionRequestFactory, FieldEventReviewFactory, ShipmentFactory, UserFactory (+3 more)

### Community 176 - ".withTwoOfEach"
Cohesion: 0.14
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 178 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 181 - "UserAdminService.php"
Cohesion: 0.15
Nodes (6): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 189 - "VehicleAvailability.php"
Cohesion: 0.16
Nodes (4): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}()

### Community 197 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 198 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 201 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.21
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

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

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **124 isolated node(s):** `Draft`, `Submitted`, `InReview`, `Validated`, `Revision` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1522 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **90 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Illuminate\Validation\Rule`, `DistributionPlan`, `Illuminate\Database\QueryException`, `Illuminate\Support\Str`, `RoleChangeService`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `FieldEvent`, `FieldUpload`, `AdminProblem`, `LocationsSchemaPgTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `FieldDevice`, `Illuminate\Http\Request`, `VehicleBlockMigrationTest.php`, `Shipment`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Database\Eloquent\Factories\Factory`, `.withTwoOfEach`, `Illuminate\Http\JsonResponse`, `AppServiceProvider.php`, `UserAdminService.php`, `App\Domain\Identity\Models\Role`, `LocationApiTest`, `DbGrantsTest.php`, `RequestQueueTest`, `RoleAdminPgTest`, `App\Models\User`, `Illuminate\Support\Facades\DB`, `RbacCatalogueTest.php`, `AdminTestCase`, `PlanChangeApplier`, `Illuminate\Support\Facades\Route`, `AdminChangeNotification`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `RoleCutoverRollbackTest.php`, `VehicleBlock`, `.record`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `ErpConnection`, `RetentionPathPgTest.php`, `ErrorCatalogueTest.php`, `.of`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `.userWith`, `Location`, `RequestQueueQaTest`, `ChangePasswordTest`, `RoleChangeRequest`?**
  _High betweenness centrality (0.103) - this node is a cross-community bridge._
- **What connects `Draft`, `Submitted`, `InReview` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `Illuminate\Database\Eloquent\Model` to `PlanBuilderApiTest`, `.message`, `PlanChangeTest.php`, `Illuminate\Validation\Rule`, `DistributionPlan`, `RequestStatus`, `Illuminate\Database\QueryException`, `RequestListQuery.php`, `ErpRequestMapper.php`, `Tests\TestCase`, `LocationsSchemaPgTest`, `User`, `RequestIntakePgTest.php`, `Illuminate\Http\Request`, `.createDraft`, `.row`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Http\JsonResponse`, `RequestQueueTest`, `LocationApiTest`, `RuntimeException`, `App\Models\User`, `Illuminate\Support\Facades\DB`, `DistributionRequestController.php`, `ErpDocument`, `ErpSyncServiceTest`, `RequestIntakeSchemaTest.php`, `.of`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Location`, `RequestQueueQaTest`, `IntakeService`?**
  _High betweenness centrality (0.068) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.06507936507936508 - nodes in this community are weakly interconnected._
- **Why does `Vehicle` connect `Illuminate\Support\Facades\DB` to `PlanChangeTest.php`, `PlanBuilderApiTest`, `.as`, `Illuminate\Database\Eloquent\Model`, `Tests\TestCase`, `.createDraft`, `VehicleBlockMigrationTest.php`, `Shipment`, `Vehicle`, `Illuminate\Database\Eloquent\Relations\HasMany`, `PlanConstraintChecker.php`, `ConstraintEngineTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Illuminate\Http\JsonResponse`, `VehicleController.php`, `VehicleAvailability.php`, `FleetMasterDataTest.php`, `PlanLifecycleTest`, `VehicleFactory.php`, `PlanGherkinGapsTest`, `VehicleBlock`, `App\Domain\Planning\Models\Trip`, `FleetDetailSchemaPgTest.php`, `.of`, `Illuminate\Database\Eloquent\Factories\HasFactory`?**
  _High betweenness centrality (0.054) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1368421052631579 - nodes in this community are weakly interconnected._