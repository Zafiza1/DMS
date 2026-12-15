# Graph Report - dms-t059  (2026-12-15)

## Corpus Check
- 421 files · ~407,064 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 22, .example 1, .xml 1)

## Summary
- 4520 nodes · 11349 edges · 209 communities (108 shown, 101 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 163 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `410d2122`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Support\Facades\Schema
- frontend/package.json
- AdminUserDetail.jsx
- PlanLifecycle.php
- RequestStatus
- PgTestCase
- .buildScenario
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
- CrewMemberRequest.php
- DistributionRequest
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- RoleCutoverRollbackTest.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- .record
- RoleCutoverPgTest.php
- ErrorCodeScanner
- DbGrantsTest.php
- Illuminate\Support\Facades\DB
- LocationsSchemaTest.php
- LocationMigrationTest
- 2026_12_05_220000_022_encrypt_crew_pii.php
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
- VehicleBlockFactory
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
- LocationApiPgTest.php
- CargoRuleHseGateTest
- RoleTablesPgTest.php
- Queue.jsx
- RoleCutoverTest.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanChangeRequest
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RuntimeException
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- FieldEventReview
- 2026_12_05_140000_014_request_intake_columns.php
- .userWith
- ProtectedRows
- LocationController.php
- PlanningRbacMatrixTest
- PasswordNotContainingEmail
- Closure
- FieldDevice
- Role
- RequestQueueQaTest
- CrewPiiMigrationTest.php
- ShipmentStatus
- @tanstack/react-query
- 2026_12_05_150000_015_request_data_migration.php
- .rotateKeys
- 2026_12_05_190000_019_create_role_tables.php
- RoleChangeController
- CrewRoleReportTest
- CrewPiiPgTest
- PlanRequest.php
- .state
- Illuminate\Support\Facades\Schema
- RoleCutoverSignoffTest.php
- ReencryptCoverageTest.php
- 2026_12_05_130000_013_locations_from_request_stops.php
- Location
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- AttributionFkTest
- FieldEvent
- Illuminate\Http\JsonResponse
- DistributionPlan
- FieldAssistSession
- FieldTablesPgTest
- AdminProblem
- VehicleAttachmentKind
- LocationsSchemaPgTest
- RoleCutoverRollbackTest
- 2026_12_05_180000_018b_create_field_tables.php
- TripAssignmentHistory
- backend/vite.config.js
- .assertTriggerRefuses
- User
- RequestIntakePgTest.php
- scripts
- RequestForm.jsx
- DowntimePermissionTest
- ErpSchemaTest
- PlanChangeSource
- ApiProblem
- 0001_01_01_000001_create_cache_table.php
- Illuminate\Database\Eloquent\Factories\Factory
- Shipment
- ConstraintEngineTest.php
- VehicleFactory
- Reencrypt.php
- VehicleBlockMigrationTest
- scripts
- RoleMigrationBatchFactory
- ErrorFormatTest
- ErrorCatalogueTest
- Tests\Support\PgTestCase
- RequestQueueTest
- PlanVersion
- env
- ShiftFactory
- MultiRoleSodTest
- DistributionRequestTest
- RoleAdminPgTest
- DataMigrationLogFactory
- 0001_01_01_000000_create_users_table.php
- TokenMigrationGuardPgTest
- VehicleBlockOrigin
- .rawVehicle
- PendingCredentialsPgTest
- ReadinessResourceType
- VehicleBlockType
- AdminChangeNotification
- UserFactory
- FleetMasterDataTest
- .rcr
- CrewPii
- CodeSequence
- RoleMigrationBatch
- UserStatusSnapshot
- 2026_12_05_270000_027_protect_role_admin_tables.php
- 2026_12_04_100000_create_fleet_tables.php
- .role

## God Nodes (most connected - your core abstractions)
1. `User` - 319 edges
2. `DistributionPlan` - 106 edges
3. `DistributionRequest` - 105 edges
4. `TestCase` - 104 edges
5. `Trip` - 73 edges
6. `CrewMember` - 63 edges
7. `Vehicle` - 61 edges
8. `Role` - 59 edges
9. `RoleChangeRequest` - 57 edges
10. `Icon()` - 55 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverRollback.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#3}()` --calls--> `CutoverRefused`  [INFERRED]
  backend/app/Domain/Identity/Cutover/RoleCutoverSignoff.php → backend/app/Domain/Identity/Cutover/CutoverRefused.php
- `{closure#2}()` --references--> `Shipment`  [EXTRACTED]
  backend/app/Domain/Planning/Changes/PlanChangeApplier.php → backend/app/Domain/Planning/Models/Shipment.php
- `{closure#11}()` --references--> `Shipment`  [EXTRACTED]
  backend/app/Domain/Planning/Changes/PlanChangeApplier.php → backend/app/Domain/Planning/Models/Shipment.php
- `{closure#1}()` --references--> `CargoCompatibilityRule`  [EXTRACTED]
  backend/app/Domain/Planning/Constraints/PlanConstraintChecker.php → backend/app/Domain/Planning/Models/CargoCompatibilityRule.php

## Import Cycles
- None detected.

## Communities (209 total, 101 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (48): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+40 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilderApiTest

### Community 2 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.07
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#1}() (+1 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.10
Nodes (26): devDependencies, jsdom@^31.3.0, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @testing-library/dom@^10.4.2, @testing-library/react@^16.3.3, @testing-library/user-event@^14.6.15 (+18 more)

### Community 4 - "AdminUserDetail.jsx"
Cohesion: 0.10
Nodes (54): isPendingConfirmation(), updateUser(), Harness(), ApiError(), BANNER, Banner(), Dialog(), EmptyView() (+46 more)

### Community 5 - "PlanLifecycle.php"
Cohesion: 0.13
Nodes (11): {closure#1}(), {closure#10}(), {closure#11}(), {closure#13}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#7}() (+3 more)

### Community 6 - "RequestStatus"
Cohesion: 0.09
Nodes (19): ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus, Cancelled (+11 more)

### Community 7 - "PgTestCase"
Cohesion: 0.11
Nodes (4): PgHarnessTest, TokenLifetimePgTest, PgRequirement, PgTestCase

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
Nodes (8): TokenValidity, AppServiceProvider, {closure#1}(), AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest, RbacCatalogueTest

### Community 13 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.03
Nodes (30): FieldEventDiscard, AppSetting, CrewLeave, Shift, TripReadinessWarning, VehicleAttachment, VehicleBlock, Permission (+22 more)

### Community 14 - "RequestListQuery.php"
Cohesion: 0.06
Nodes (13): {closure#1}(), {closure#1}(), {closure#3}(), {closure#4}(), RequestPriority, High, Low, Normal (+5 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "RoleCutover"
Cohesion: 0.11
Nodes (8): RoleCutoverCommand, CutoverRefused, OwnerCheck, {closure#1}(), RoleCutover, {closure#1}(), {closure#3}(), {closure#18}()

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
Cohesion: 0.07
Nodes (10): CargoCompatibilityRuleResource, {closure#1}(), {closure#2}(), DistributionRequestController, DistributionRequestResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource (+2 more)

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (33): ViolationList(), readableErrors(), toIso(), toLocalInput(), Alert(), Card(), StatusBadge(), PlanChangeForm() (+25 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.16
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 44 - "DistributionRequest"
Cohesion: 0.08
Nodes (4): DistributionRequest, {closure#4}(), DistributionRequestFactory, ShipmentFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.07
Nodes (33): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+25 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 54 - "LocationApiTest"
Cohesion: 0.11
Nodes (7): LocationKey, {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - ".record"
Cohesion: 0.08
Nodes (17): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+9 more)

### Community 60 - "RoleCutoverPgTest.php"
Cohesion: 0.12
Nodes (4): RoleCutoverSignoffCommand, RoleCutoverSignoff, report(), up()

### Community 63 - "Illuminate\Support\Facades\DB"
Cohesion: 0.04
Nodes (14): CrewMember, Vehicle, FleetPolicy, Shipment, DmsSeeder, FleetSeeder, ExampleTest, {closure#1}() (+6 more)

### Community 64 - "LocationsSchemaTest.php"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.15
Nodes (8): OperatorIdentity, audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.12
Nodes (51): AdminOnly(), App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout() (+43 more)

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
Cohesion: 0.17
Nodes (20): buildQuery(), cancelChange(), changePassword(), changeRoles(), confirmChange(), createUser(), getUser(), listRoleChanges() (+12 more)

### Community 77 - "postgres"
Cohesion: 0.22
Nodes (9): services, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, env, image, options, ports (+1 more)

### Community 80 - "RoleChangeService"
Cohesion: 0.09
Nodes (13): {closure#1}(), ExpireRoleChanges, RoleChangePolicy, {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+5 more)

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
Cohesion: 0.12
Nodes (8): VehicleAvailability, {closure#1}(), ConstraintViolation, PlanConstraintChecker, RuleSeverity, Error, Warning, GET /api/v1/_t/rules()

### Community 87 - "Illuminate\Http\JsonResponse"
Cohesion: 0.08
Nodes (9): AuditLogger, RoleAdminController, {closure#1}(), UserAdminController, RoleChangeResource, UserAdminResource, AdminNotifier, UserAdminService (+1 more)

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.19
Nodes (8): PlanChangeApplier, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 95 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (38): Details(), Steps(), formatDateTime(), APPROVAL_ACTIONS, CHANGE_STATUS, changeStatus(), DIRECTIONS, LOCATION_ROLES (+30 more)

### Community 99 - "RoleCutoverTest.php"
Cohesion: 0.13
Nodes (16): RoleMapping, {closure#1}(), {closure#10}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#2}(), {closure#20}() (+8 more)

### Community 103 - "PlanChangeRequest"
Cohesion: 0.10
Nodes (16): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+8 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.12
Nodes (11): {closure#1}(), Migration015Rollback, {closure#10}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+3 more)

### Community 110 - "FieldEventReview"
Cohesion: 0.22
Nodes (4): FieldEventReview, FieldEventReviewFactory, {closure#39}(), {closure#40}()

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - ".userWith"
Cohesion: 0.05
Nodes (10): SetupMode, TokenIssuer, AdminListsTest, AdminTestCase, Apr0012Test, ChangePasswordTest, ConfirmRevalidationTest, RoleAdminTest (+2 more)

### Community 113 - "ProtectedRows"
Cohesion: 0.14
Nodes (3): AppendOnlyTriggerTest, AppendOnlyTriggerPgTest, ProtectedRows

### Community 114 - "LocationController.php"
Cohesion: 0.09
Nodes (8): {closure#4}(), {closure#5}(), LocationController, LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest, LocationResource

### Community 117 - "PasswordNotContainingEmail"
Cohesion: 0.24
Nodes (4): PasswordNotContainingEmail, SelectableLocation, POST /api/v1/_t/validate(), {closure#2}()

### Community 118 - "Closure"
Cohesion: 0.15
Nodes (7): {closure#1}(), {closure#2}(), CrewMemberRequest, EnforcePasswordChange, RequireTokenAbility, CorrelationId, RejectMalformedJson

### Community 119 - "FieldDevice"
Cohesion: 0.18
Nodes (3): FieldDevice, FieldDeviceFactory, {closure#41}()

### Community 120 - "Role"
Cohesion: 0.04
Nodes (14): AuditLog, {closure#1}(), Department, PendingCredential, RetiredRoles, Role, PermissionCatalogue, {closure#1}() (+6 more)

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.13
Nodes (4): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}()

### Community 123 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

### Community 124 - "@tanstack/react-query"
Cohesion: 0.13
Nodes (9): dependencies, react@^19.3.1, react-dom@^19.3.1, react-router-dom@^7.18.7, @tanstack/react-query@^5.108.4, queryClient, auth, react-dom (+1 more)

### Community 126 - "2026_12_05_150000_015_request_data_migration.php"
Cohesion: 0.20
Nodes (7): applyChunk(), candidates(), {closure#4}(), expect(), migrate(), up(), writeLog()

### Community 127 - ".rotateKeys"
Cohesion: 0.19
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 132 - "PlanRequest.php"
Cohesion: 0.06
Nodes (16): CrewRole, Crew, Driver, Helper, StorePlanChangeRequest, StopRole, Delivery, Depot (+8 more)

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 135 - "RoleCutoverSignoffTest.php"
Cohesion: 0.18
Nodes (8): SignedList, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), RoleCutoverSignoffTest

### Community 136 - "ReencryptCoverageTest.php"
Cohesion: 0.10
Nodes (3): EncryptedColumns, ReencryptCoverageTest, ReencryptFixtureCast

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - "Location"
Cohesion: 0.07
Nodes (13): LocationSource, Master, Migration, RequestForm, LocationProblem, Location, {closure#1}(), {closure#1}() (+5 more)

### Community 141 - "TripStatus"
Cohesion: 0.08
Nodes (19): {closure#1}(), {closure#2}(), PlanStatus, Active, Cancelled, Draft, PendingApproval, Superseded (+11 more)

### Community 144 - "FieldEvent"
Cohesion: 0.08
Nodes (7): FieldEvent, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}(), {closure#36}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.07
Nodes (11): {closure#3}(), {closure#4}(), CrewMemberController, CrewMemberResource, LocationMigrationController, RequestLocationController, PlanChangeController, PlanChangeResource (+3 more)

### Community 146 - "DistributionPlan"
Cohesion: 0.07
Nodes (8): {closure#2}(), PlanController, PlanResource, DistributionPlan, DistributionPlanPolicy, {closure#1}(), {closure#2}(), PlanBuilder

### Community 147 - "FieldAssistSession"
Cohesion: 0.18
Nodes (3): FieldAssistSession, FieldAssistSessionFactory, {closure#42}()

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "TripAssignmentHistory"
Cohesion: 0.17
Nodes (3): TripAssignmentHistory, TripAssignmentHistoryFactory, {closure#43}()

### Community 158 - "User"
Cohesion: 0.06
Nodes (26): CloseSetupMode, {closure#1}(), UserAdminPolicy, LocationPolicy, CargoCompatibilityRulePolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User (+18 more)

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - "RequestForm.jsx"
Cohesion: 0.31
Nodes (9): EMPTY, EMPTY_ITEM, emptyLocation(), fieldName(), PRIORITY_HINTS, RequestForm(), Section(), toForm() (+1 more)

### Community 166 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 167 - "ApiProblem"
Cohesion: 0.18
Nodes (4): ApiProblem, ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.06
Nodes (7): AppSettingFactory, CrewLeaveFactory, CrewMemberFactory, DistributionPlanFactory, FieldEventDiscardFactory, TripFactory, TripReadinessWarningFactory

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (24): {closure#8}(), {closure#9}(), {closure#7}(), {closure#11}(), {closure#2}(), {closure#7}(), {closure#8}(), {closure#1}() (+16 more)

### Community 171 - "ConstraintEngineTest.php"
Cohesion: 0.07
Nodes (13): {closure#10}(), {closure#4}(), ViolationCode, {closure#9}(), CargoCompatibilityRule, {closure#1}(), TripJob, CargoClass (+5 more)

### Community 173 - "Reencrypt.php"
Cohesion: 0.13
Nodes (4): {closure#1}(), {closure#2}(), Reencrypt, ReencryptRefused

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

### Community 189 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 191 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 192 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 194 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 195 - "VehicleBlockType"
Cohesion: 0.50
Nodes (3): VehicleBlockType, Downtime, Maintenance

### Community 199 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 205 - "2026_12_05_270000_027_protect_role_admin_tables.php"
Cohesion: 0.48
Nodes (6): createPostgresTriggers(), createSqliteTriggers(), down(), sqliteTrigger(), triggers(), up()

## Knowledge Gaps
- **123 isolated node(s):** `php`, `Driver`, `Helper`, `Crew`, `Vehicle` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1388 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **101 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `PlanRequest.php`, `PlanLifecycle.php`, `RequestStatus`, `Location`, `RbacCatalogueTest`, `Illuminate\Database\Eloquent\Model`, `RequestListQuery.php`, `TripStatus`, `FieldEvent`, `DistributionPlan`, `FieldAssistSession`, `Illuminate\Support\Str`, `FieldUpload`, `AdminProblem`, `RoleCutoverRollbackTest`, `TripAssignmentHistory`, `RequestIntakePgTest.php`, `ReadinessSchemaPgTest.php`, `CutoverScenario.php`, `Illuminate\Http\Request`, `DistributionValidationTest`, `FleetDetailSchemaTest.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `Shipment`, `ConstraintEngineTest.php`, `DistributionRequest`, `RoleTablesSchemaTest.php`, `FleetApiTest`, `RoleMigrationBatchFactory`, `ImmutableColumnsTest.php`, `PlanChangeTest`, `RequestQueueTest`, `RoleCutoverRollbackTest.php`, `PlanVersion`, `LocationApiTest`, `MultiRoleSodTest`, `DistributionRequestTest`, `FieldTablesSchemaTest.php`, `FieldTablesPgTest.php`, `RoleAdminPgTest`, `RoleCutoverPgTest.php`, `DbGrantsTest.php`, `Illuminate\Support\Facades\DB`, `AdminChangeNotification`, `PlanLifecycleTest`, `RoleChangeRequestFactory.php`, `PlanChangeQaTest`, `RoleMigrationBatch`, `PlanGherkinGapsTest`, `RoleChangeService`, `Illuminate\Http\JsonResponse`, `FleetDetailSchemaPgTest.php`, `RequestIntakeSchemaTest.php`, `LocationApiPgTest.php`, `CargoRuleHseGateTest`, `RoleTablesPgTest.php`, `RoleCutoverTest.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `PlanChangeRequest`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `.userWith`, `PlanningRbacMatrixTest`, `Closure`, `FieldDevice`, `Role`, `RequestQueueQaTest`?**
  _High betweenness centrality (0.207) - this node is a cross-community bridge._
- **What connects `php`, `Driver`, `Helper` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.10482180293501048 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Support\Facades\DB` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `RoleCutoverSignoffTest.php`, `ReencryptCoverageTest.php`, `.buildScenario`, `PgTestCase`, `Location`, `RbacCatalogueTest`, `AttributionFkTest`, `ReadinessSchemaTest`, `RoleCutoverRollbackTest`, `.assertTriggerRefuses`, `User`, `DowntimePermissionTest`, `DistributionValidationTest`, `ErpSchemaTest`, `FleetDetailSchemaTest.php`, `ConstraintEngineTest.php`, `RoleTablesSchemaTest.php`, `ConstraintEngineTest`, `FleetApiTest`, `VehicleBlockMigrationTest`, `ImmutableColumnsTest.php`, `PlanningSchemaTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `PlanChangeTest`, `RequestQueueTest`, `LocationApiTest`, `RoleCutoverRollbackTest.php`, `MultiRoleSodTest`, `DistributionRequestTest`, `FieldTablesSchemaTest.php`, `LocationMigrationTest`, `PlanLifecycleTest`, `FleetMasterDataTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `FleetDetailSchemaTest`, `FieldTablesSchemaTest`, `LocationsSchemaTest`, `RoleTablesSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `CargoRuleHseGateTest`, `RoleCutoverTest.php`, `PlanningAuthorizationTest`, `ReadinessSchemaTest.php`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `ErpSchemaTest.php`, `.userWith`, `ProtectedRows`, `PlanningRbacMatrixTest`, `Role`, `RequestQueueQaTest`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`, `.rotateKeys`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\Schema` be split into smaller, more focused modules?**
  _Cohesion score 0.06722689075630252 - nodes in this community are weakly interconnected._
- **Why does `PgTestCase` connect `PgTestCase` to `CrewPiiPgTest`, `.state`, `Illuminate\Support\Facades\Schema`, `ReadinessSchemaPgTest`, `ErpSchemaPgTest`, `FieldTablesPgTest`, `Illuminate\Support\Str`, `LocationsSchemaPgTest`, `RequestIntakePgTest.php`, `ReadinessSchemaPgTest.php`, `Reencrypt.php`, `Tests\Support\PgTestCase`, `DbGrantsTest.php`, `FieldTablesPgTest.php`, `RoleAdminPgTest`, `RoleCutoverPgTest.php`, `DbGrantsTest.php`, `Illuminate\Support\Facades\DB`, `TokenMigrationGuardPgTest`, `PendingCredentialsPgTest`, `FleetDetailSchemaPgTest.php`, `LocationApiPgTest.php`, `RoleTablesPgTest.php`, `TokenUuidMorphTest.php`, `ProtectedRows`, `.rotateKeys`?**
  _High betweenness centrality (0.039) - this node is a cross-community bridge._
- **Should `frontend/package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.10256410256410256 - nodes in this community are weakly interconnected._