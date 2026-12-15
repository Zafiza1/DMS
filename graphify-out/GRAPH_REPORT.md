# Graph Report - dms-t059  (2026-12-15)

## Corpus Check
- 485 files · ~433,939 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 5057 nodes · 13062 edges · 217 communities (124 shown, 93 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 259 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4ecd0030`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- App.jsx
- DistributionPlan
- RequestStatus
- PgTestCase
- AdminUserDetail.jsx
- composer.json
- require-dev
- scripts
- RbacCatalogueTest
- Illuminate\Database\Eloquent\Relations\BelongsTo
- RequestListQuery.php
- config
- .count
- .oxlintrc.json
- psr-4
- require
- ReadinessSchemaTest
- CrewPii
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
- Throwable
- RoleTablesSchemaTest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- Illuminate\Http\JsonResponse
- CodeSequence
- Role
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- RuntimeException
- FieldTablesSchemaTest.php
- VehicleController.php
- User
- Carbon\CarbonImmutable
- FleetMasterDataTest
- Illuminate\Support\Facades\DB
- Illuminate\Routing\Controller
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
- Department
- DistributionRequestController.php
- RoleTablesPgTest.php
- RequestForm.jsx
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
- Shift
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- ConstraintViolation
- Closure
- .buildScenario
- VehicleAttachment
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- MockErpAdapter
- IntakeService
- RoleChangePolicy
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- PlanChangeRequest
- .message
- .as
- StopRole
- PlanChangeTest
- ErrorFormatTest.php
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- RoleChangeService
- ReadinessSchemaPgTest
- RequestIntakePgTest
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- CrewMemberController.php
- ErpRequestMapper.php
- RoleCutoverPgTest.php
- FieldTablesPgTest
- ApiProblem
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- LocationsSchemaTest
- PlanLifecycle.php
- .assertTriggerRefuses
- Vehicle
- RequestIntakePgTest.php
- CrewRoleReportTest.php
- Migration015Rollback
- ErrorCatalogueTest
- CutoverScenario.php
- DowntimePermissionTest
- ErpSchemaTest
- VehicleStatus
- .row
- TripJobStatus
- VehicleBlockMigrationTest.php
- Shipment
- VehicleController
- ErrorCodeScanner
- Reencrypt.php
- VehicleBlockMigrationTest
- Illuminate\Database\Eloquent\Factories\Factory
- AuditLog
- MultiRoleSodTest
- LocationType
- Tests\Support\PgTestCase
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- CrewPiiPgTest
- VehicleResource
- RoleAdminPgTest
- 2026_12_05_220000_022_encrypt_crew_pii.php
- AuditLogger
- ReadinessSchemaPgTest.php
- ErrorFormatTest
- TokenMigrationGuardTest
- FieldEventReview
- ErpDocumentProcessor.php
- VehicleExpiryService
- AdminChangeNotification
- VehicleProblem
- .store
- 0001_01_01_000000_create_users_table.php
- TokenMigrationGuardPgTest
- 2026_12_05_150000_015_request_data_migration.php
- VehicleFactory.php
- PlanChangeSource
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- scripts
- 0001_01_01_000001_create_cache_table.php
- 2026_12_04_100000_create_fleet_tables.php
- ReadinessResourceType
- ErrorCodeScanner.php
- VehicleOwnership
- .rawVehicle
- PendingCredentialsPgTest

## God Nodes (most connected - your core abstractions)
1. `User` - 343 edges
2. `DistributionRequest` - 145 edges
3. `TestCase` - 122 edges
4. `DistributionPlan` - 110 edges
5. `Vehicle` - 92 edges
6. `Trip` - 80 edges
7. `CrewMember` - 63 edges
8. `Role` - 61 edges
9. `RoleChangeRequest` - 57 edges
10. `Icon()` - 55 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `AuditLog`  [EXTRACTED]
  backend/app/Domain/Fleet/Vehicles/Http/Resources/VehicleDetailResource.php → backend/app/Domain/Audit/Models/AuditLog.php
- `{closure#41}()` --calls--> `FieldDevice`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#37}()` --calls--> `FieldUpload`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldUpload.php
- `{closure#38}()` --calls--> `FieldUpload`  [EXTRACTED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldUpload.php
- `{closure#3}()` --references--> `Vehicle`  [EXTRACTED]
  backend/database/factories/VehicleFactory.php → backend/app/Domain/Fleet/Models/Vehicle.php

## Import Cycles
- None detected.

## Communities (217 total, 93 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (47): ConstraintPanel(), CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE (+39 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+1 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.07
Nodes (31): devDependencies, jsdom@^31.3.0, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @testing-library/dom@^10.4.2, @testing-library/react@^16.3.3, @testing-library/user-event@^14.6.15 (+23 more)

### Community 4 - "App.jsx"
Cohesion: 0.10
Nodes (46): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, AdminOnly(), App(), Home() (+38 more)

### Community 5 - "DistributionPlan"
Cohesion: 0.06
Nodes (10): {closure#2}(), PlanController, PlanResource, DistributionPlan, DistributionPlanPolicy, {closure#1}(), {closure#2}(), PlanBuilder (+2 more)

### Community 6 - "RequestStatus"
Cohesion: 0.08
Nodes (23): {closure#8}(), ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+15 more)

### Community 7 - "PgTestCase"
Cohesion: 0.05
Nodes (6): ErpAppRolePgTest, PgHarnessTest, TokenLifetimePgTest, VehicleApiPgTest, PgRequirement, PgTestCase

### Community 8 - "AdminUserDetail.jsx"
Cohesion: 0.11
Nodes (51): isPendingConfirmation(), updateUser(), ApiError(), BANNER, Banner(), Dialog(), EmptyView(), ErrorState() (+43 more)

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
Cohesion: 0.06
Nodes (9): TokenValidity, PermissionCatalogue, AppServiceProvider, {closure#1}(), AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest (+1 more)

### Community 13 - "Illuminate\Database\Eloquent\Relations\BelongsTo"
Cohesion: 0.03
Nodes (25): FieldEventDiscard, FieldUpload, TripAssignmentHistory, CrewLeave, RolePermissionSnapshot, UserRoleSnapshot, ErpSyncCursor, ErpSyncRunItem (+17 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.10
Nodes (3): {closure#15}(), {closure#19}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - ".count"
Cohesion: 0.09
Nodes (10): {closure#2}(), RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), RoleCutoverRollback (+2 more)

### Community 17 - ".oxlintrc.json"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 18 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 19 - "require"
Cohesion: 0.40
Nodes (5): require, laravel/framework, laravel/sanctum, laravel/tinker, php

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (7): PlanChangeController, PlanChangeResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, RequestWarningResource

### Community 37 - ".createDraft"
Cohesion: 0.06
Nodes (4): MassAssignmentRequestTest, RequestAttachmentTest, RequestIntakeTest, RequestValidationSodTest

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.10
Nodes (39): ViolationList(), readableErrors(), toIso(), toLocalInput(), APPROVAL_ACTIONS, CHANGE_STATUS, changeStatus(), LOCATION_ROLES (+31 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.05
Nodes (10): UserStatusSnapshot, {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}() (+2 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.06
Nodes (5): FieldAssistSession, RoleMigrationBatch, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+25 more)

### Community 50 - "Illuminate\Http\JsonResponse"
Cohesion: 0.09
Nodes (7): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService, AuthController

### Community 53 - "Role"
Cohesion: 0.05
Nodes (12): {closure#1}(), PendingCredential, Permission, RetiredRoles, Role, {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.09
Nodes (9): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest, {closure#1}(), {closure#4}() (+1 more)

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 56 - "RuntimeException"
Cohesion: 0.06
Nodes (17): ErpCursor, ErpPage, ErpAdapterResolver, ErpSourceAdapter, ErpAdapterException, ErpSyncInProgress, ErpFailureTracker, {closure#1}() (+9 more)

### Community 57 - "FieldTablesSchemaTest.php"
Cohesion: 0.04
Nodes (3): {closure#37}(), {closure#38}(), {closure#41}()

### Community 60 - "User"
Cohesion: 0.05
Nodes (26): UserAdminPolicy, Location, LocationPolicy, {closure#1}(), CargoCompatibilityRulePolicy, DistributionRequest, DistributionRequestPolicy, User (+18 more)

### Community 61 - "Carbon\CarbonImmutable"
Cohesion: 0.09
Nodes (9): {closure#1}(), ErpLine, ErpPartner, ErpRejectedDocument, {closure#1}(), {closure#2}(), {closure#4}(), ErpPayloadMapper (+1 more)

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.05
Nodes (8): CargoRuleHseGateTest, ErpRunLogTest, ExampleTest, RealLoginTest, RevokeAllTokensTest, IntakeFixtures, LegacyGrants, TestCase

### Community 64 - "Illuminate\Routing\Controller"
Cohesion: 0.14
Nodes (6): LocationMigrationController, CargoCompatibilityRuleController, {closure#1}(), CargoCompatibilityRuleResource, DistributionRequestController, DistributionRequestResource

### Community 66 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.13
Nodes (47): Icon(), ICONS, Alert(), ALERTS, Badge(), Card(), Details(), DOTS (+39 more)

### Community 73 - "backend/package.json"
Cohesion: 0.10
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+12 more)

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.29
Nodes (7): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME

### Community 76 - "api"
Cohesion: 0.18
Nodes (19): buildQuery(), cancelChange(), changePassword(), changeRoles(), confirmChange(), createUser(), getUser(), listRoleChanges() (+11 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 79 - "VehicleBlock"
Cohesion: 0.08
Nodes (13): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, {closure#27}() (+5 more)

### Community 80 - ".record"
Cohesion: 0.20
Nodes (9): {closure#3}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#6}() (+1 more)

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.13
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "ErpDocument"
Cohesion: 0.15
Nodes (3): ErpDocument, ErpOutcome, ErpDocumentProcessor

### Community 90 - "ErpSyncServiceTest"
Cohesion: 0.12
Nodes (4): ErpPriorityTest, ErpSyncServiceTest, ErpConcurrencyPgTest, ErpSyncFixtures

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 93 - "ErpConnection"
Cohesion: 0.19
Nodes (3): {closure#1}(), ErpConnection, ErpConnectionSecretTest

### Community 95 - "Department"
Cohesion: 0.12
Nodes (3): Department, RequestType, DistributionRequestFactory

### Community 96 - "DistributionRequestController.php"
Cohesion: 0.05
Nodes (24): CrewRole, Crew, Driver, Helper, {closure#1}(), {closure#2}(), {closure#2}(), {closure#1}() (+16 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "RequestForm.jsx"
Cohesion: 0.27
Nodes (10): DIRECTIONS, EMPTY, EMPTY_ITEM, emptyLocation(), fieldName(), PRIORITY_HINTS, RequestForm(), Section() (+2 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.13
Nodes (17): RoleMapping, {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#18}(), {closure#2}() (+9 more)

### Community 103 - ".of"
Cohesion: 0.13
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService, PlanChangeStatus, Approved (+4 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 105 - "App\Domain\Identity\Models\Role"
Cohesion: 0.08
Nodes (3): {closure#3}(), {closure#6}(), OperatorIdentity

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - ".userWith"
Cohesion: 0.05
Nodes (10): SetupMode, TokenIssuer, AdminListsTest, AdminTestCase, Apr0012Test, ChangePasswordTest, ConfirmRevalidationTest, RoleAdminTest (+2 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.14
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.05
Nodes (22): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+14 more)

### Community 117 - "ConstraintViolation"
Cohesion: 0.21
Nodes (5): {closure#1}(), ConstraintViolation, RuleSeverity, Error, Warning

### Community 118 - "Closure"
Cohesion: 0.08
Nodes (14): EnforcePasswordChange, PasswordNotContainingEmail, RequireTokenAbility, SelectableLocation, CorrelationId, RejectMalformedJson, {closure#1}(), {closure#2}() (+6 more)

### Community 120 - "VehicleAttachment"
Cohesion: 0.18
Nodes (4): {closure#1}(), VehicleAttachment, {closure#1}(), VehicleDocumentController

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 125 - "IntakeService"
Cohesion: 0.17
Nodes (6): {closure#1}(), {closure#2}(), IntakeService, RequestService, RequestWarnings, {closure#4}()

### Community 127 - ".rotateKeys"
Cohesion: 0.19
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 129 - "PlanChangeRequest"
Cohesion: 0.20
Nodes (4): PlanChangeDecided, PlanChangeRequested, PlanChangeRequest, PlanChangeRequestPolicy

### Community 130 - ".message"
Cohesion: 0.15
Nodes (5): RequestProblem, AttachmentService, {closure#1}(), {closure#3}(), UrgentReason

### Community 131 - ".as"
Cohesion: 0.09
Nodes (6): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest, VehicleTestCase

### Community 132 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 136 - "ReencryptCoverageTest.php"
Cohesion: 0.10
Nodes (3): EncryptedColumns, ReencryptCoverageTest, ReencryptFixtureCast

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "RoleChangeService"
Cohesion: 0.16
Nodes (5): {closure#1}(), ExpireRoleChanges, AdminNotifier, RoleChangeService, {closure#7}()

### Community 144 - "FieldEvent"
Cohesion: 0.11
Nodes (6): FieldEvent, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "CrewMemberController.php"
Cohesion: 0.18
Nodes (4): {closure#4}(), CrewMemberController, CrewMemberRequest, CrewMemberResource

### Community 146 - "ErpRequestMapper.php"
Cohesion: 0.15
Nodes (7): ErpRequestDraft, {closure#1}(), {closure#2}(), {closure#3}(), ErpRequestMapper, RequestItem, RequestLocation

### Community 147 - "RoleCutoverPgTest.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens, RoleCutoverSignoffCommand, RoleCutoverSignoff

### Community 149 - "ApiProblem"
Cohesion: 0.18
Nodes (4): ApiProblem, ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 156 - "PlanLifecycle.php"
Cohesion: 0.16
Nodes (9): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#7}() (+1 more)

### Community 158 - "Vehicle"
Cohesion: 0.04
Nodes (21): CrewMember, {closure#1}(), Vehicle, FleetPolicy, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+13 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.09
Nodes (11): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 160 - "CrewRoleReportTest.php"
Cohesion: 0.20
Nodes (3): {closure#2}(), {closure#5}(), CrewRoleReportTest

### Community 166 - "VehicleStatus"
Cohesion: 0.14
Nodes (10): VehicleStatus, Assigned, Available, Downtime, Maintenance, Retired, {closure#24}(), {closure#26}() (+2 more)

### Community 167 - ".row"
Cohesion: 0.27
Nodes (8): {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}()

### Community 168 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (22): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#5}() (+14 more)

### Community 171 - "VehicleController"
Cohesion: 0.21
Nodes (4): {closure#25}(), VehicleController, VehicleRequest, VehicleDetailResource

### Community 173 - "Reencrypt.php"
Cohesion: 0.12
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (10): FieldDevice, AppSetting, AppSettingFactory, CrewMemberFactory, DataMigrationLogFactory, DistributionPlanFactory, FieldDeviceFactory, FieldEventFactory (+2 more)

### Community 176 - "AuditLog"
Cohesion: 0.10
Nodes (3): AuditLog, CloseSetupMode, {closure#1}()

### Community 178 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 181 - "UserAdminService.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), TokenRevoker, RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 183 - "DbGrantsTest.php"
Cohesion: 0.08
Nodes (3): {closure#5}(), {closure#6}(), DbGrantsTest

### Community 185 - "VehicleResource"
Cohesion: 0.15
Nodes (5): {closure#13}(), VehicleResource, {closure#2}(), {closure#3}(), DocumentStatus

### Community 188 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 189 - "AuditLogger"
Cohesion: 0.15
Nodes (7): AuditLogger, PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded

### Community 193 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 194 - "ErpDocumentProcessor.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), RequestWarning

### Community 199 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 201 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.15
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

### Community 203 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 204 - "TripStatus"
Cohesion: 0.10
Nodes (15): {closure#1}(), {closure#2}(), {closure#7}(), {closure#10}(), TripStatus, Assigned, Cancelled, Closed (+7 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 206 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 209 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 218 - "VehicleOwnership"
Cohesion: 0.40
Nodes (4): VehicleOwnership, Own, Rental, Vendor

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **124 isolated node(s):** `php`, `Driver`, `Helper`, `Crew`, `Vehicle` (+119 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1467 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **93 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanChangeRequest`, `.message`, `PlanBuilderApiTest`, `DistributionPlan`, `RequestStatus`, `ErrorFormatTest.php`, `PgTestCase`, `PlanChangeTest`, `RoleChangeService`, `RbacCatalogueTest`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RequestListQuery.php`, `.count`, `RoleCutoverPgTest.php`, `AdminProblem`, `LocationsSchemaPgTest`, `RoleCutoverRollbackTest`, `PlanLifecycle.php`, `Vehicle`, `RequestIntakePgTest.php`, `CutoverScenario.php`, `.createDraft`, `FleetDetailSchemaTest.php`, `Shipment`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `FleetApiTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `AuditLog`, `ImmutableColumnsTest.php`, `Illuminate\Http\JsonResponse`, `MultiRoleSodTest`, `RequestQueueTest`, `Role`, `UserAdminService.php`, `DbGrantsTest.php`, `FieldTablesSchemaTest.php`, `FieldTablesPgTest.php`, `RoleAdminPgTest`, `AuditLogger`, `ReadinessSchemaPgTest.php`, `Illuminate\Support\Facades\DB`, `PlanLifecycleTest`, `.store`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `VehicleFactory.php`, `PlanGherkinGapsTest`, `VehicleBlock`, `.record`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `Department`, `DistributionRequestController.php`, `RoleTablesPgTest.php`, `RoleCutoverTest.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `.of`, `App\Domain\Identity\Models\Role`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `.userWith`, `Location`, `PlanningRbacMatrixTest`, `RequestQueueQaTest`, `IntakeService`, `RoleChangePolicy`?**
  _High betweenness centrality (0.164) - this node is a cross-community bridge._
- **What connects `php`, `Driver`, `Helper` to the rest of the system?**
  _124 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.10449927431059507 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Support\Facades\DB` to `PlanBuilderApiTest`, `.as`, `PlanChangeTest`, `ErrorFormatTest.php`, `RoleCutoverSignoffTest.php`, `ReencryptCoverageTest.php`, `PgTestCase`, `RbacCatalogueTest`, `AttributionFkTest`, `.count`, `ReadinessSchemaTest`, `RoleCutoverRollbackTest`, `LocationsSchemaTest`, `.assertTriggerRefuses`, `Vehicle`, `CrewRoleReportTest.php`, `ErrorCatalogueTest`, `DowntimePermissionTest`, `ErpSchemaTest`, `.createDraft`, `FleetDetailSchemaTest.php`, `.row`, `VehicleBlockMigrationTest.php`, `Shipment`, `RoleTablesSchemaTest.php`, `ConstraintEngineTest`, `FleetApiTest`, `VehicleBlockMigrationTest`, `ImmutableColumnsTest.php`, `PlanningSchemaTest`, `MultiRoleSodTest`, `RequestQueueTest`, `Role`, `LocationApiTest`, `RuntimeException`, `FieldTablesSchemaTest.php`, `User`, `Carbon\CarbonImmutable`, `FleetMasterDataTest`, `ErrorFormatTest`, `TokenMigrationGuardTest`, `LocationMigrationTest`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `FleetDetailSchemaTest`, `FieldTablesSchemaTest`, `ErpSyncServiceTest`, `RoleTablesSchemaTest`, `RequestIntakeSchemaTest.php`, `ErpConnection`, `CrewPiiMigrationTest`, `RoleCutoverTest.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `.userWith`, `ProtectedRows`, `PlanningRbacMatrixTest`, `.buildScenario`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `MockErpAdapter`, `.rotateKeys`?**
  _High betweenness centrality (0.103) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.06722689075630252 - nodes in this community are weakly interconnected._
- **Why does `DistributionRequest` connect `User` to `PlanBuilderApiTest`, `.message`, `DistributionPlan`, `RequestStatus`, `PgTestCase`, `ErpSchemaPgTest.php`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `RequestListQuery.php`, `ErpRequestMapper.php`, `LocationsSchemaPgTest`, `PlanLifecycle.php`, `Vehicle`, `RequestIntakePgTest.php`, `.createDraft`, `VehicleStatus`, `.row`, `Shipment`, `Illuminate\Database\Eloquent\Relations\HasMany`, `ConstraintEngineTest`, `RequestQueueTest`, `Role`, `LocationApiTest`, `DbGrantsTest.php`, `RuntimeException`, `Illuminate\Support\Facades\DB`, `Illuminate\Routing\Controller`, `ErpDocumentProcessor.php`, `PlanGherkinGapsTest`, `ErpDocument`, `ErpSyncServiceTest`, `RequestIntakeSchemaTest.php`, `Department`, `DistributionRequestController.php`, `.of`, `ErpSchemaTest.php`, `Location`, `RequestQueueQaTest`, `IntakeService`?**
  _High betweenness centrality (0.047) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.0728744939271255 - nodes in this community are weakly interconnected._