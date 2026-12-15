# Graph Report - dms-t059  (2026-12-15)

## Corpus Check
- 436 files · ~412,827 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4681 nodes · 11780 edges · 210 communities (117 shown, 93 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 172 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a099fc69`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- AdminUserDetail.jsx
- PlanChangeTest
- RequestStatus
- Illuminate\Database\QueryException
- RoleChangeService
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
- RoleCutoverRollbackTest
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
- Throwable
- RoleTablesSchemaTest.php
- Illuminate\Database\Eloquent\Relations\HasMany
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- VehicleDocumentController
- CodeSequence
- Queue.jsx
- LocationType
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest
- FieldTablesSchemaTest.php
- Vehicle
- FleetMasterDataTest
- ErrorCodeScanner
- CrewRole
- Illuminate\Support\Facades\DB
- User.php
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
- RoleChangeController
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- PlanChangeApplier.php
- @tanstack/react-query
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
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- Location
- TripJobStatus
- PasswordNotContainingEmail
- Closure
- bootstrap/app.php
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- ChangePasswordTest
- PlanningSchemaTest.php
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- .erpConnection
- CrewRoleReportTest
- .as
- PlanRequest.php
- RoleCutoverPgTest.php
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Illuminate\Routing\Controller
- ReadinessSchemaPgTest
- Trip
- ErpSchemaPgTest
- AttributionFkTest
- Illuminate\Support\Str
- Illuminate\Foundation\Http\FormRequest
- DistributionPlan
- LocationFormRequest
- FieldTablesPgTest
- Illuminate\Foundation\Testing\DatabaseTransactions
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- .buildScenario
- 2026_12_05_180000_018b_create_field_tables.php
- CrewMember
- MultiRoleSodTest
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- ConfirmRevalidationTest
- VehicleAvailability.php
- .as
- CutoverScenario.php
- DowntimePermissionTest
- ErpSchemaTest
- StopRole
- ApiProblem
- 0001_01_01_000001_create_cache_table.php
- ReadinessResourceType
- PlanResource.php
- Shipment
- Reencrypt.php
- VehicleBlockMigrationTest
- RequestPriority
- .withTwoOfEach
- ErrorFormatTest
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- UserAdminService.php
- env
- DbGrantsTest.php
- TokenMigrationGuardPgTest
- DistributionRequestTest
- RoleAdminPgTest
- backend/vite.config.js
- ReadinessSchemaPgTest.php
- scripts
- ReencryptCoverageTest
- AdminTestCase
- 2026_12_05_120000_012_crew_role_report.php
- EncryptedColumns
- AdminChangeNotification
- LocationApiPgTest.php
- scripts
- CrewPii.php
- 2026_12_05_150000_015_request_data_migration.php
- VehicleFactory.php
- TripStatus
- 2026_12_05_270000_027_protect_role_admin_tables.php
- 2026_12_04_100000_create_fleet_tables.php
- 0001_01_01_000000_create_users_table.php
- VehicleRequest.php
- .rawVehicle
- PendingCredentialsPgTest

## God Nodes (most connected - your core abstractions)
1. `User` - 328 edges
2. `DistributionPlan` - 110 edges
3. `TestCase` - 106 edges
4. `DistributionRequest` - 105 edges
5. `Vehicle` - 92 edges
6. `Trip` - 80 edges
7. `CrewMember` - 63 edges
8. `Role` - 60 edges
9. `RoleChangeRequest` - 57 edges
10. `Icon()` - 55 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#3}()` --references--> `AuditLog`  [EXTRACTED]
  backend/app/Domain/Fleet/Vehicles/Http/Resources/VehicleDetailResource.php → backend/app/Domain/Audit/Models/AuditLog.php
- `{closure#3}()` --references--> `Vehicle`  [EXTRACTED]
  backend/database/factories/VehicleFactory.php → backend/app/Domain/Fleet/Models/Vehicle.php
- `{closure#2}()` --references--> `TripStatus`  [EXTRACTED]
  backend/app/Domain/Fleet/Services/VehicleAvailability.php → backend/app/Domain/Planning/Enums/TripStatus.php
- `{closure#7}()` --references--> `Trip`  [EXTRACTED]
  backend/app/Domain/Fleet/Services/VehicleAvailability.php → backend/app/Domain/Planning/Models/Trip.php

## Import Cycles
- None detected.

## Communities (210 total, 93 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.11
Nodes (46): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+38 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+1 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.11
Nodes (25): devDependencies, jsdom@^31.3.0, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @testing-library/dom@^10.4.2, @testing-library/react@^16.3.3, @testing-library/user-event@^14.6.15 (+17 more)

### Community 4 - "AdminUserDetail.jsx"
Cohesion: 0.10
Nodes (53): react@^19.3.1, isPendingConfirmation(), updateUser(), Harness(), ApiError(), BANNER, Banner(), Dialog() (+45 more)

### Community 6 - "RequestStatus"
Cohesion: 0.13
Nodes (12): RequestStatus, Cancelled, Closed, InProgress, InReview, Planned, Reconciliation, Rejected (+4 more)

### Community 7 - "Illuminate\Database\QueryException"
Cohesion: 0.10
Nodes (4): PgHarnessTest, VehicleApiPgTest, PgRequirement, PgTestCase

### Community 8 - "RoleChangeService"
Cohesion: 0.18
Nodes (3): AdminNotifier, RoleChangeService, {closure#7}()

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
Nodes (6): TokenValidity, AppServiceProvider, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (29): Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpSyncCursor, ErpSyncFailure, ErpSyncRunItem, {closure#10}() (+21 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.10
Nodes (3): {closure#15}(), {closure#19}(), {closure#20}()

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.09
Nodes (8): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), RoleCutoverRollback, {closure#18}()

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
Cohesion: 0.04
Nodes (19): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, EnforcePasswordChange, AuthController, LocationMigrationController, PlanChangeController (+11 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.14
Nodes (34): ConstraintPanel(), ViolationList(), readableErrors(), toIso(), toLocalInput(), Badge(), StatusBadge(), changeStatus() (+26 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 43 - "RoleTablesSchemaTest.php"
Cohesion: 0.06
Nodes (9): {closure#2}(), {closure#26}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}() (+1 more)

### Community 44 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.05
Nodes (8): FieldAssistSession, {closure#1}(), RoleMigrationBatch, ErpConnection, ErpSyncRun, FieldAssistSessionFactory, RoleMigrationBatchFactory, {closure#42}()

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+25 more)

### Community 51 - "CodeSequence"
Cohesion: 0.10
Nodes (10): LocationMigrationTool, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, {closure#1}() (+2 more)

### Community 52 - "Queue.jsx"
Cohesion: 0.22
Nodes (13): formatDateTime(), planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS (+5 more)

### Community 53 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 57 - "FieldTablesSchemaTest.php"
Cohesion: 0.03
Nodes (11): FieldEvent, FieldEventReview, FieldEventFactory, FieldEventReviewFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}() (+3 more)

### Community 59 - "Vehicle"
Cohesion: 0.03
Nodes (36): VehicleBlockOrigin, Checklist, Manual, Migration, VehicleBlockType, Downtime, Maintenance, VehicleStatus (+28 more)

### Community 62 - "CrewRole"
Cohesion: 0.17
Nodes (5): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.04
Nodes (17): AuditLog, {closure#1}(), RetiredRoles, Role, PermissionCatalogue, {closure#1}(), DatabaseSeeder, DmsSeeder (+9 more)

### Community 64 - "User.php"
Cohesion: 0.07
Nodes (7): Department, PendingCredential, {closure#2}(), {closure#2}(), {closure#3}(), {closure#4}(), UserFactory

### Community 66 - "PlanChangeKind"
Cohesion: 0.25
Nodes (7): PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.12
Nodes (57): AdminOnly(), App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout() (+49 more)

### Community 73 - "backend/package.json"
Cohesion: 0.15
Nodes (17): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, tailwindcss, @tailwindcss/vite (+9 more)

### Community 74 - "ci.yml"
Cohesion: 0.22
Nodes (8): concurrency, cancel-in-progress, group, name, on, pull_request, push, branches

### Community 75 - "env"
Cohesion: 0.29
Nodes (7): env, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_USERNAME

### Community 76 - "api"
Cohesion: 0.15
Nodes (22): vitest@^5.1.2, buildQuery(), cancelChange(), changePassword(), changeRoles(), confirmChange(), createUser(), getUser() (+14 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 78 - "PlanGherkinGapsTest"
Cohesion: 0.16
Nodes (5): {closure#1}(), {closure#5}(), {closure#6}(), {closure#7}(), PlanGherkinGapsTest

### Community 80 - "RoleChangeService"
Cohesion: 0.19
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}(), RoleChangeRequest

### Community 81 - "backend-pgsql"
Cohesion: 0.15
Nodes (15): defaults, defaults, runs-on, timeout-minutes, runs-on, timeout-minutes, run, defaults (+7 more)

### Community 82 - "secrets"
Cohesion: 0.29
Nodes (7): secrets, permissions, contents, pull-requests, permissions, runs-on, timeout-minutes

### Community 83 - "2026_12_05_110000_011_add_vehicle_detail_and_blocks.php"
Cohesion: 0.13
Nodes (21): addCheck(), backfillBlocks(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#3}() (+13 more)

### Community 84 - "Illuminate\Support\Collection"
Cohesion: 0.05
Nodes (26): AuditLogger, {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+18 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.07
Nodes (11): {closure#3}(), CrewPii, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog() (+3 more)

### Community 95 - "PlanChangeApplier.php"
Cohesion: 0.17
Nodes (4): {closure#11}(), {closure#2}(), {closure#7}(), {closure#8}()

### Community 96 - "@tanstack/react-query"
Cohesion: 0.17
Nodes (7): dependencies, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, auth, react-dom, @tanstack/react-query

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.10
Nodes (31): Details(), Steps(), CARGO_CLASSES, APPROVAL_ACTIONS, CHANGE_STATUS, DIRECTIONS, LOCATION_ROLES, pick() (+23 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.11
Nodes (16): RoleMapping, {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#20}() (+8 more)

### Community 100 - "PlanningAuthorizationTest"
Cohesion: 0.05
Nodes (4): {closure#1}(), PlanningAuthorizationTest, PlanningRbacMatrixTest, RbacCatalogueTest

### Community 103 - ".of"
Cohesion: 0.11
Nodes (12): PlanChangeDecided, PlanChangeRequested, PlanChangeSource, DriverException, Planner, WarehouseDeviation, PlanChangeStatus, Approved (+4 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.11
Nodes (11): {closure#1}(), Migration015Rollback, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.04
Nodes (13): AppSetting, CrewLeave, Shift, {closure#1}(), VehicleAttachment, DataMigrationLog, AppSettingFactory, CrewLeaveFactory (+5 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.14
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "Location"
Cohesion: 0.05
Nodes (22): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), LocationController (+14 more)

### Community 115 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 117 - "PasswordNotContainingEmail"
Cohesion: 0.24
Nodes (4): PasswordNotContainingEmail, SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "Closure"
Cohesion: 0.27
Nodes (3): RequireTokenAbility, CorrelationId, RejectMalformedJson

### Community 119 - "bootstrap/app.php"
Cohesion: 0.24
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "ChangePasswordTest"
Cohesion: 0.15
Nodes (3): TokenIssuer, ChangePasswordTest, RoleRemovedTokenTest

### Community 126 - "PlanningSchemaTest.php"
Cohesion: 0.10
Nodes (6): {closure#8}(), PlanVersion, TripCrew, {closure#1}(), {closure#2}(), {closure#3}()

### Community 127 - ".rotateKeys"
Cohesion: 0.19
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 131 - ".as"
Cohesion: 0.08
Nodes (6): AvailabilityRedactionTest, DowntimeTest, ExpiryEditAuditTest, VehicleApiTest, VehicleAttachmentTest, VehicleTestCase

### Community 132 - "PlanRequest.php"
Cohesion: 0.25
Nodes (4): {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 134 - "RoleCutoverPgTest.php"
Cohesion: 0.08
Nodes (8): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens, RoleCutoverSignoffCommand, {closure#1}(), ExpireRoleChanges, RoleCutoverSignoff

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.29
Nodes (7): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "Illuminate\Routing\Controller"
Cohesion: 0.12
Nodes (6): RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, UserAdminService

### Community 141 - "Trip"
Cohesion: 0.10
Nodes (6): TripReadinessWarning, {closure#2}(), Trip, {closure#3}(), TripFactory, TripReadinessWarningFactory

### Community 144 - "Illuminate\Support\Str"
Cohesion: 0.06
Nodes (5): FieldDevice, FieldEventDiscard, FieldDeviceFactory, FieldEventDiscardFactory, {closure#41}()

### Community 145 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), CrewMemberRequest

### Community 146 - "DistributionPlan"
Cohesion: 0.09
Nodes (7): {closure#2}(), PlanController, PlanResource, DistributionPlan, {closure#1}(), {closure#2}(), PlanBuilder

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 153 - ".buildScenario"
Cohesion: 0.13
Nodes (3): RoleCutoverPgTest, RoleCutoverTest, CutoverScenario

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "CrewMember"
Cohesion: 0.08
Nodes (6): TripAssignmentHistory, CrewMember, CrewMemberFactory, TripAssignmentHistoryFactory, {closure#1}(), {closure#43}()

### Community 158 - "User"
Cohesion: 0.05
Nodes (26): FleetPolicy, RoleChangePolicy, UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, DistributionPlanPolicy, PlanChangeRequestPolicy, DistributionRequestPolicy (+18 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "VehicleAvailability.php"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), {closure#7}(), PlanStatus, Active, Cancelled, Draft, PendingApproval (+1 more)

### Community 165 - "ErpSchemaTest"
Cohesion: 0.17
Nodes (3): {closure#18}(), {closure#25}(), ErpSchemaTest

### Community 166 - "StopRole"
Cohesion: 0.29
Nodes (6): StopRole, Delivery, Depot, Pickup, Return, ServicePoint

### Community 167 - "ApiProblem"
Cohesion: 0.17
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 170 - "PlanResource.php"
Cohesion: 0.07
Nodes (8): FieldUpload, {closure#10}(), {closure#5}(), {closure#7}(), TripStop, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 172 - "Shipment"
Cohesion: 0.05
Nodes (17): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), {closure#7}(), ViolationCode, CargoCompatibilityRuleController (+9 more)

### Community 173 - "Reencrypt.php"
Cohesion: 0.18
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "RequestPriority"
Cohesion: 0.33
Nodes (5): RequestPriority, High, Low, Normal, Urgent

### Community 176 - ".withTwoOfEach"
Cohesion: 0.17
Nodes (4): CloseSetupMode, {closure#1}(), SetupMode, SetupModeTest

### Community 181 - "UserAdminService.php"
Cohesion: 0.14
Nodes (7): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), {closure#6}(), TokenRevoker, RequestListQuery

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 191 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 197 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 198 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 200 - "CrewPii.php"
Cohesion: 0.10
Nodes (3): {closure#1}(), {closure#3}(), OperatorIdentity

### Community 201 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 202 - "VehicleFactory.php"
Cohesion: 0.19
Nodes (3): {closure#3}(), {closure#5}(), VehicleFactory

### Community 204 - "TripStatus"
Cohesion: 0.15
Nodes (12): {closure#10}(), TripStatus, Assigned, Cancelled, Closed, Completed, Draft, InTransit (+4 more)

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

### Community 216 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 218 - "VehicleRequest.php"
Cohesion: 0.15
Nodes (6): VehicleOwnership, Own, Rental, Vendor, {closure#2}(), VehicleRequest

### Community 220 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

## Knowledge Gaps
- **123 isolated node(s):** `php`, `Driver`, `Helper`, `Crew`, `Vehicle` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1430 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **93 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `PlanChangeTest`, `RoleCutoverPgTest.php`, `RoleChangeService`, `Illuminate\Routing\Controller`, `.userWithRole`, `Illuminate\Database\Eloquent\Model`, `Trip`, `RequestListQuery.php`, `Illuminate\Support\Str`, `Illuminate\Foundation\Http\FormRequest`, `RoleCutover`, `DistributionPlan`, `AttributionFkTest`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `AdminProblem`, `RoleCutoverRollbackTest`, `LocationsSchemaPgTest`, `CrewMember`, `MultiRoleSodTest`, `RequestIntakePgTest.php`, `ConfirmRevalidationTest`, `VehicleAvailability.php`, `.as`, `CutoverScenario.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `FleetDetailSchemaTest.php`, `PlanResource.php`, `RoleTablesSchemaTest.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `Shipment`, `FleetApiTest`, `.withTwoOfEach`, `ImmutableColumnsTest.php`, `CodeSequence`, `RequestQueueTest`, `UserAdminService.php`, `LocationApiTest`, `DbGrantsTest.php`, `FieldTablesSchemaTest.php`, `DistributionRequestTest`, `Vehicle`, `FieldTablesPgTest.php`, `RoleAdminPgTest`, `ReadinessSchemaPgTest.php`, `Illuminate\Support\Facades\DB`, `User.php`, `AdminTestCase`, `AdminChangeNotification`, `LocationApiPgTest.php`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `CrewPii.php`, `PlanLifecycleTest`, `PlanGherkinGapsTest`, `RoleChangeService`, `Illuminate\Support\Collection`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `RoleTablesPgTest.php`, `RoleCutoverTest.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `.of`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `.userWith`, `Location`, `RequestQueueQaTest`, `ChangePasswordTest`, `PlanningSchemaTest.php`?**
  _High betweenness centrality (0.222) - this node is a cross-community bridge._
- **What connects `php`, `Driver`, `Helper` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.11137254901960784 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Support\Facades\DB` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `.as`, `PlanChangeTest`, `RoleCutoverSignoffTest.php`, `ReencryptCoverageTest.php`, `Illuminate\Database\QueryException`, `.userWithRole`, `AttributionFkTest`, `RoleCutover`, `ReadinessSchemaTest`, `RoleCutoverRollbackTest`, `.buildScenario`, `MultiRoleSodTest`, `.assertTriggerRefuses`, `User`, `DowntimePermissionTest`, `DistributionValidationTest`, `ErpSchemaTest`, `FleetDetailSchemaTest.php`, `CrewRoleReportTest.php`, `Shipment`, `ConstraintEngineTest`, `FleetApiTest`, `RoleTablesSchemaTest.php`, `ImmutableColumnsTest.php`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `RequestQueueTest`, `VehicleBlockMigrationTest`, `LocationApiTest`, `DistributionRequestTest`, `FieldTablesSchemaTest.php`, `FleetMasterDataTest`, `User.php`, `AdminTestCase`, `LocationMigrationTest`, `ReencryptCoverageTest`, `PlanLifecycleTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `Illuminate\Support\Collection`, `FleetDetailSchemaTest`, `FieldTablesSchemaTest`, `LocationsSchemaTest`, `RoleTablesSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `RoleCutoverTest.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `ProtectedRows`, `Location`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `Illuminate\Support\Str`, `PlanningSchemaTest.php`, `.rotateKeys`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.06722689075630252 - nodes in this community are weakly interconnected._
- **Why does `PgTestCase` connect `Illuminate\Database\QueryException` to `RoleCutoverPgTest.php`, `Illuminate\Support\Facades\Schema`, `ReadinessSchemaPgTest`, `ErpSchemaPgTest`, `Illuminate\Support\Str`, `FieldTablesPgTest`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `LocationsSchemaPgTest`, `.buildScenario`, `RequestIntakePgTest.php`, `Tests\Support\PgTestCase`, `DbGrantsTest.php`, `DbGrantsTest`, `TokenMigrationGuardPgTest`, `FieldTablesPgTest.php`, `RoleAdminPgTest`, `ReadinessSchemaPgTest.php`, `Illuminate\Support\Facades\DB`, `LocationApiPgTest.php`, `FleetDetailSchemaPgTest.php`, `PendingCredentialsPgTest`, `CrewPiiMigrationTest`, `RoleTablesPgTest.php`, `TokenUuidMorphTest.php`, `ProtectedRows`, `ReencryptPgTest.php`, `.rotateKeys`?**
  _High betweenness centrality (0.041) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1076923076923077 - nodes in this community are weakly interconnected._