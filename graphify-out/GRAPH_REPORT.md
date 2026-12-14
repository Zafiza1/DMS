# Graph Report - dms-t048  (2026-12-14)

## Corpus Check
- 355 files · ~354,939 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 24 file(s) not represented in the graph (top: (none) 21, .example 1, .xml 1)

## Summary
- 3916 nodes · 9203 edges · 180 communities (99 shown, 81 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 121 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e8b60f0b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- PlanBuilder.jsx
- PlanBuilderApiTest
- Illuminate\Database\Migrations\Migration
- frontend/package.json
- api
- App\Models\User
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
- VehicleController.php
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
- Illuminate\Http\Resources\Json\JsonResource
- DistributionValidationTest
- PlanDetail.jsx
- with
- LocationFactory.php
- CrewMemberRequest.php
- RoleMigrationBatch
- ConstraintEngineTest
- FleetApiTest
- Illuminate\Database\Schema\Blueprint
- PlanningSchemaTest
- PlanChangeTest
- TripJobStatus
- AppServiceProvider.php
- 2026_12_05_220000_022_encrypt_crew_pii.php
- LocationApiTest
- 2026_12_05_170000_017_create_readiness_tables.php
- DbGrantsTest.php
- FieldTablesSchemaTest.php
- DistributionPlan
- ErrorCodeScanner
- .rotateKeys
- Illuminate\Foundation\Testing\RefreshDatabase
- LocationType
- LocationMigrationTest
- Illuminate\Support\Str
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
- LocationApiPgTest.php
- backend-pgsql
- secrets
- 2026_12_05_110000_011_add_vehicle_detail_and_blocks.php
- App\Domain\Planning\Models\Trip
- FleetDetailSchemaTest
- FieldTablesSchemaTest
- LocationFormRequest
- FleetDetailSchemaPgTest.php
- PlanChangeApplier
- LocationsSchemaTest
- RoleTablesSchemaTest
- RequestIntakeSchemaTest.php
- TokenMigrationGuardTest
- CrewPiiMigrationTest
- DbGrantsTest
- FieldEvent
- RoleTablesPgTest.php
- Queue.jsx
- PlanBuilder.php
- PlanningAuthorizationTest
- ErrorCatalogueTest.php
- PlanLifecycle.php
- 2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php
- RetentionPathPgTest
- TokenUuidMorphTest.php
- RequestDataMigrationTest
- PlanStateTransitionMatrixTest
- ErpSchemaTest.php
- Illuminate\Database\Eloquent\Factories\Factory
- 2026_12_05_140000_014_request_intake_columns.php
- Reencrypt.php
- ProtectedRows
- Location
- PlanningRbacMatrixTest
- PlanChangeApplier
- ErpSchemaPgTest.php
- .assertTriggerRefuses
- CrewPiiMigrationTest.php
- RuntimeException
- VehicleBlockMigrationTest.php
- Queue.jsx
- ReencryptCoverageTest
- 2026_12_05_190000_019_create_role_tables.php
- .protectedRow
- CrewRoleReportTest
- Role
- PlanRequest.php
- Illuminate\Support\Facades\Schema
- AttributionFkTest
- 2026_12_05_130000_013_locations_from_request_stops.php
- CrewPiiPgTest
- .rcr
- ReadinessSchemaPgTest
- TripStatus
- ErpSchemaPgTest
- Illuminate\Support\Facades\DB
- 2026_12_03_050200_create_audit_outbox_tables.php
- Illuminate\Http\JsonResponse
- PlanLifecycle
- FieldTablesPgTest
- VehicleFactory
- VehicleAttachmentKind
- LocationsSchemaPgTest
- MultiRoleSodTest
- 2026_12_05_180000_018b_create_field_tables.php
- Trip
- backend/vite.config.js
- User
- RequestIntakePgTest.php
- Illuminate\Foundation\Testing\DatabaseTransactions
- scripts
- .rawVehicle
- CodeSequence
- DowntimePermissionTest
- ErpSchemaTest
- VehicleBlockOrigin
- ApiProblem
- ReadinessResourceType
- Shipment
- PlanChangeSource
- Tests\TestCase
- .role
- scripts
- VehicleBlockType
- ErrorFormatTest
- ErrorCatalogueTest
- env
- RbacLists.php

## God Nodes (most connected - your core abstractions)
1. `User` - 194 edges
2. `DistributionPlan` - 101 edges
3. `DistributionRequest` - 98 edges
4. `Trip` - 68 edges
5. `TestCase` - 64 edges
6. `Vehicle` - 54 edges
7. `CrewMember` - 53 edges
8. `Icon()` - 51 edges
9. `CrewPiiMigrationTest` - 46 edges
10. `Location` - 42 edges

## Surprising Connections (you probably didn't know these)
- `{closure#41}()` --calls--> `FieldDevice`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldDevice.php
- `{closure#39}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#40}()` --calls--> `FieldEventReview`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/FieldEventReview.php
- `{closure#43}()` --calls--> `TripAssignmentHistory`  [INFERRED]
  backend/tests/Feature/FieldTablesSchemaTest.php → backend/app/Domain/Field/Models/TripAssignmentHistory.php
- `{closure#11}()` --references--> `Shipment`  [EXTRACTED]
  backend/app/Domain/Planning/Changes/PlanChangeApplier.php → backend/app/Domain/Planning/Models/Shipment.php

## Import Cycles
- None detected.

## Communities (180 total, 81 thin omitted)

### Community 0 - "PlanBuilder.jsx"
Cohesion: 0.10
Nodes (50): CARGO_LABELS, fmt(), LoadBoard(), assignShipment(), dateInPlanZone(), DEPOT_LABEL, DRAG_TYPE, emptyTrip() (+42 more)

### Community 1 - "PlanBuilderApiTest"
Cohesion: 0.10
Nodes (6): {closure#1}(), {closure#2}(), PlanBuilderApiTest, {closure#1}(), RequestQueueQaTest, RequestQueueTest

### Community 2 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.07
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+4 more)

### Community 3 - "frontend/package.json"
Cohesion: 0.14
Nodes (19): devDependencies, oxlint@^1.94.0, tailwindcss@^4.3.5, @tailwindcss/vite@^4.3.5, @types/react@^19.3.0, @types/react-dom@^19.3.0, vite@^8.4.0, vitest@^5.1.2 (+11 more)

### Community 4 - "api"
Cohesion: 0.15
Nodes (22): CARGO_CLASSES, vehicleStatus(), CREW_ROLES, fieldErrors(), FLEET_MAINTAINERS, FLEET_READERS, formatNumber(), numberOrNull() (+14 more)

### Community 5 - "App\Models\User"
Cohesion: 0.12
Nodes (18): {closure#1}(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#15}(), {closure#16}() (+10 more)

### Community 6 - "RequestStatus"
Cohesion: 0.07
Nodes (24): AuditLogger, ApprovalAction, Approve, EmergencyApprove, Reject, Revision, Validate, RequestStatus (+16 more)

### Community 7 - "PgHarnessTest.php"
Cohesion: 0.13
Nodes (3): PgHarnessTest, PgRequirement, PgTestCase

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
Cohesion: 0.15
Nodes (5): TokenRevoker, AccessTokenIdleTest, AuthTokenTestCase, TokenLifetimeTest, PrivilegedRolesConfigTest

### Community 13 - "bootstrap/app.php"
Cohesion: 0.14
Nodes (5): ErrorRenderer, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 14 - "RequestListQuery.php"
Cohesion: 0.07
Nodes (9): RequestPriority, High, Low, Normal, Urgent, {closure#15}(), {closure#19}(), {closure#20}() (+1 more)

### Community 15 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 16 - "VehicleController.php"
Cohesion: 0.07
Nodes (16): VehicleOwnership, Own, Rental, Vendor, VehicleStatus, Assigned, Available, Downtime (+8 more)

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
Cohesion: 0.03
Nodes (26): Department, Permission, RolePermissionSnapshot, UserRoleSnapshot, UserStatusSnapshot, ErpConnection, ErpSyncCursor, ErpSyncFailure (+18 more)

### Community 25 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 26 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 36 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.07
Nodes (8): VehicleResource, PlanChangeResource, CargoCompatibilityRuleResource, RequestApprovalResource, RequestAttachmentResource, RequestItemResource, RequestLocationResource, GET /request-types()

### Community 38 - "PlanDetail.jsx"
Cohesion: 0.15
Nodes (32): ConstraintPanel(), ViolationList(), PLAN_TIME_ZONE, Badge(), Card(), StatusBadge(), changeStatus(), titleCase() (+24 more)

### Community 40 - "with"
Cohesion: 0.18
Nodes (17): steps, steps, steps, steps, if, name, run, uses (+9 more)

### Community 42 - "CrewMemberRequest.php"
Cohesion: 0.13
Nodes (8): {closure#1}(), {closure#2}(), CrewMemberRequest, SelectableLocation, CorrelationId, RejectMalformedJson, POST /api/v1/_t/validate(), {closure#2}()

### Community 44 - "RoleMigrationBatch"
Cohesion: 0.08
Nodes (4): RoleChangeRequest, RoleMigrationBatch, RoleChangeRequestFactory, RoleMigrationBatchFactory

### Community 47 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.08
Nodes (30): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+22 more)

### Community 51 - "TripJobStatus"
Cohesion: 0.18
Nodes (10): TripJobStatus, Cancelled, Deferred, Delivered, Escalated, Failed, InProgress, Partial (+2 more)

### Community 53 - "2026_12_05_220000_022_encrypt_crew_pii.php"
Cohesion: 0.24
Nodes (7): audit(), {closure#2}(), migrate(), up(), widenLicenseColumn(), writeLog(), writeRow()

### Community 54 - "LocationApiTest"
Cohesion: 0.12
Nodes (6): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), {closure#7}(), LocationApiTest

### Community 55 - "2026_12_05_170000_017_create_readiness_tables.php"
Cohesion: 0.07
Nodes (35): SqliteTableRebuilder, addWarningForeignKey(), createConnections(), createCursors(), createFailures(), createRunItems(), createRuns(), down() (+27 more)

### Community 59 - "DistributionPlan"
Cohesion: 0.09
Nodes (5): {closure#2}(), PlanController, PlanResource, DistributionPlan, DistributionPlanPolicy

### Community 62 - ".rotateKeys"
Cohesion: 0.21
Nodes (3): ReencryptPgTest, ReencryptCommandTest, ReencryptRotatesKeys

### Community 63 - "Illuminate\Foundation\Testing\RefreshDatabase"
Cohesion: 0.04
Nodes (21): AuditLog, CrewMember, Vehicle, ViolationCode, Shipment, CargoClass, Fragile, General (+13 more)

### Community 64 - "LocationType"
Cohesion: 0.15
Nodes (8): LocationType, Customer, Other, ProjectSite, Supplier, Vendor, Warehouse, {closure#1}()

### Community 66 - "Illuminate\Support\Str"
Cohesion: 0.06
Nodes (6): FieldDevice, FieldUpload, FieldDeviceFactory, FieldUploadFactory, {closure#37}(), {closure#38}()

### Community 67 - "pg.sh"
Cohesion: 0.14
Nodes (15): CI_REQUIRE_PG, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_URL, DB_USERNAME (+7 more)

### Community 68 - "Icon"
Cohesion: 0.25
Nodes (27): App(), Home(), Protected(), useAuth(), Icon(), ICONS, Layout(), Alert() (+19 more)

### Community 70 - "ShipmentStatus"
Cohesion: 0.18
Nodes (10): ShipmentStatus, Cancelled, Closed, Delivered, InTransit, Loaded, Pending, PickedUp (+2 more)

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
Cohesion: 0.09
Nodes (4): {closure#1}(), VehicleBlock, ErpSyncRun, VehicleBlockFactory

### Community 80 - "LocationApiPgTest.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#4}(), LocationApiPgTest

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

### Community 87 - "LocationFormRequest"
Cohesion: 0.13
Nodes (4): LocationFormRequest, StoreLocationRequest, StoreRequestLocationRequest, UpdateLocationRequest

### Community 88 - "FleetDetailSchemaPgTest.php"
Cohesion: 0.09
Nodes (5): {closure#3}(), {closure#6}(), {closure#8}(), {closure#9}(), FleetDetailSchemaPgTest

### Community 89 - "PlanChangeApplier"
Cohesion: 0.09
Nodes (14): StorePlanChangeRequest, PlanChangeKind, Crew, Other, Qty, Schedule, Split, Vehicle (+6 more)

### Community 92 - "RequestIntakeSchemaTest.php"
Cohesion: 0.10
Nodes (7): {closure#1}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#6}(), RequestIntakeSchemaTest

### Community 94 - "CrewPiiMigrationTest"
Cohesion: 0.11
Nodes (3): {closure#3}(), CrewPii, CrewPiiMigrationTest

### Community 96 - "FieldEvent"
Cohesion: 0.06
Nodes (10): FieldAssistSession, FieldEvent, FieldAssistSessionFactory, FieldEventFactory, {closure#32}(), {closure#33}(), {closure#34}(), {closure#35}() (+2 more)

### Community 97 - "RoleTablesPgTest.php"
Cohesion: 0.12
Nodes (9): {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 98 - "Queue.jsx"
Cohesion: 0.09
Nodes (35): ALERTS, Details(), DOTS, KINDS, Steps(), TONES, formatDateTime(), APPROVAL_ACTIONS (+27 more)

### Community 99 - "PlanBuilder.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#2}(), PlanBuilder

### Community 103 - "PlanLifecycle.php"
Cohesion: 0.07
Nodes (27): PlanChangeDecided, PlanChangeRequested, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), PlanChangeService (+19 more)

### Community 104 - "2026_12_05_000000_018a_fix_token_and_session_uuid_owner.php"
Cohesion: 0.25
Nodes (10): assertEmpty(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), down() (+2 more)

### Community 106 - "TokenUuidMorphTest.php"
Cohesion: 0.14
Nodes (5): TokenIssuer, {closure#1}(), {closure#4}(), {closure#5}(), TokenUuidMorphTest

### Community 107 - "RequestDataMigrationTest"
Cohesion: 0.08
Nodes (19): {closure#1}(), Migration015Rollback, OperatorIdentity, applyChunk(), candidates(), {closure#4}(), expect(), migrate() (+11 more)

### Community 110 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.03
Nodes (19): FieldEventReview, AppSetting, CrewLeave, Shift, TripReadinessWarning, VehicleAttachment, DataMigrationLog, AppSettingFactory (+11 more)

### Community 111 - "2026_12_05_140000_014_request_intake_columns.php"
Cohesion: 0.15
Nodes (17): addCheck(), {closure#10}(), {closure#11}(), {closure#12}(), {closure#13}(), {closure#2}(), {closure#3}(), {closure#4}() (+9 more)

### Community 112 - "Reencrypt.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), {closure#2}(), Reencrypt

### Community 114 - "Location"
Cohesion: 0.06
Nodes (17): LocationSource, Master, Migration, RequestForm, LocationProblem, {closure#4}(), {closure#5}(), RequestLocationController (+9 more)

### Community 122 - "CrewPiiMigrationTest.php"
Cohesion: 0.11
Nodes (3): {closure#5}(), {closure#6}(), {closure#1}()

### Community 126 - "Queue.jsx"
Cohesion: 0.27
Nodes (12): planStatus(), Queue(), STATUS_OPTIONS, age(), DEFAULTS, endOfLocalDay(), FILTER_KEYS, FINISHED (+4 more)

### Community 128 - "2026_12_05_190000_019_create_role_tables.php"
Cohesion: 0.16
Nodes (12): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}(), createRoleChangeRequests() (+4 more)

### Community 131 - "Role"
Cohesion: 0.07
Nodes (9): RetiredRoles, Role, {closure#1}(), {closure#2}(), {closure#3}(), UserFactory, DatabaseSeeder, FleetSeeder (+1 more)

### Community 132 - "PlanRequest.php"
Cohesion: 0.16
Nodes (8): CrewRole, Crew, Driver, Helper, {closure#1}(), {closure#2}(), {closure#4}(), PlanRequest

### Community 134 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.17
Nodes (4): {closure#1}(), {closure#4}(), Migration013Rollback, RevokeAllTokens

### Community 137 - "2026_12_05_130000_013_locations_from_request_stops.php"
Cohesion: 0.18
Nodes (8): {closure#1}(), {closure#3}(), {closure#5}(), {closure#6}(), linkStops(), logStops(), nextCode(), up()

### Community 139 - ".rcr"
Cohesion: 0.22
Nodes (8): {closure#2}(), {closure#29}(), {closure#3}(), {closure#30}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 141 - "TripStatus"
Cohesion: 0.05
Nodes (26): {closure#1}(), {closure#2}(), {closure#7}(), {closure#1}(), {closure#10}(), {closure#2}(), {closure#3}(), {closure#4}() (+18 more)

### Community 143 - "Illuminate\Support\Facades\DB"
Cohesion: 0.10
Nodes (4): {closure#1}(), {closure#2}(), report(), up()

### Community 144 - "2026_12_03_050200_create_audit_outbox_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 145 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (11): {closure#3}(), {closure#4}(), CrewMemberController, VehicleController, CrewMemberResource, AuthController, LocationController, LocationMigrationController (+3 more)

### Community 146 - "PlanLifecycle"
Cohesion: 0.18
Nodes (3): {closure#2}(), PlanLifecycle, PlanSnapshot

### Community 151 - "VehicleAttachmentKind"
Cohesion: 0.25
Nodes (7): VehicleAttachmentKind, Contract, Insurance, Kir, Other, Photo, Stnk

### Community 154 - "2026_12_05_180000_018b_create_field_tables.php"
Cohesion: 0.44
Nodes (9): createAssignmentHistory(), createAssistSessions(), createDevices(), createDiscards(), createEvents(), createReviews(), createUploads(), types() (+1 more)

### Community 155 - "Trip"
Cohesion: 0.07
Nodes (7): FieldEventDiscard, TripAssignmentHistory, Trip, FieldEventDiscardFactory, TripAssignmentHistoryFactory, TripFactory, {closure#43}()

### Community 156 - "backend/vite.config.js"
Cohesion: 0.29
Nodes (4): laravel-vite-plugin@^3.1, @vitejs/plugin-react@^6.3.0, laravel-vite-plugin, @vitejs/plugin-react

### Community 158 - "User"
Cohesion: 0.09
Nodes (7): FleetPolicy, LocationPolicy, CargoCompatibilityRule, CargoCompatibilityRulePolicy, PlanChangeRequestPolicy, DistributionRequestPolicy, User

### Community 159 - "RequestIntakePgTest.php"
Cohesion: 0.08
Nodes (12): {closure#1}(), {closure#12}(), {closure#13}(), {closure#14}(), {closure#16}(), {closure#2}(), {closure#3}(), {closure#4}() (+4 more)

### Community 161 - "scripts"
Cohesion: 0.33
Nodes (6): scripts, build, dev, lint, preview, test

### Community 162 - ".rawVehicle"
Cohesion: 0.40
Nodes (4): {closure#3}(), {closure#4}(), {closure#8}(), {closure#9}()

### Community 163 - "CodeSequence"
Cohesion: 0.21
Nodes (3): {closure#1}(), LocationMigrationTool, CodeSequence

### Community 166 - "VehicleBlockOrigin"
Cohesion: 0.40
Nodes (4): VehicleBlockOrigin, Checklist, Manual, Migration

### Community 167 - "ApiProblem"
Cohesion: 0.21
Nodes (3): ErrorCatalogue, {closure#13}(), {closure#14}()

### Community 169 - "ReadinessResourceType"
Cohesion: 0.50
Nodes (3): ReadinessResourceType, Crew, Vehicle

### Community 170 - "Shipment"
Cohesion: 0.04
Nodes (19): {closure#10}(), {closure#11}(), {closure#2}(), {closure#4}(), {closure#7}(), {closure#8}(), {closure#7}(), {closure#10}() (+11 more)

### Community 171 - "PlanChangeSource"
Cohesion: 0.40
Nodes (4): PlanChangeSource, DriverException, Planner, WarehouseDeviation

### Community 175 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

### Community 176 - "VehicleBlockType"
Cohesion: 0.50
Nodes (3): VehicleBlockType, Downtime, Maintenance

### Community 182 - "env"
Cohesion: 0.50
Nodes (4): GITHUB_TOKEN, PG_SUPER_PASSWORD, PG_SUPER_USER, env

## Knowledge Gaps
- **123 isolated node(s):** `Approved`, `Cancelled`, `Pending`, `Rejected`, `Master` (+118 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 1295 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **81 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PlanBuilderApiTest`, `Role`, `RequestStatus`, `.userWithRole`, `RequestListQuery.php`, `Illuminate\Http\JsonResponse`, `PlanLifecycle`, `VehicleFactory`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `LocationsSchemaPgTest`, `MultiRoleSodTest`, `Trip`, `RequestIntakePgTest.php`, `Illuminate\Foundation\Testing\DatabaseTransactions`, `DistributionValidationTest`, `CrewMemberRequest.php`, `Shipment`, `RoleMigrationBatch`, `FleetApiTest`, `PlanChangeTest`, `LocationApiTest`, `DistributionPlan`, `Illuminate\Foundation\Testing\RefreshDatabase`, `Illuminate\Support\Str`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `VehicleBlock`, `LocationApiPgTest.php`, `FleetDetailSchemaPgTest.php`, `PlanChangeApplier`, `RequestIntakeSchemaTest.php`, `FieldEvent`, `PlanBuilder.php`, `ErrorCatalogueTest.php`, `PlanLifecycle.php`, `TokenUuidMorphTest.php`, `PlanStateTransitionMatrixTest`, `Illuminate\Database\Eloquent\Factories\Factory`, `Location`, `ErrorFormatTest.php`?**
  _High betweenness centrality (0.104) - this node is a cross-community bridge._
- **What connects `Approved`, `Cancelled`, `Pending` to the rest of the system?**
  _123 weakly-connected nodes found - possible missing edges._
- **Should `PlanBuilder.jsx` be split into smaller, more focused modules?**
  _Cohesion score 0.1038961038961039 - nodes in this community are weakly interconnected._
- **Why does `TestCase` connect `Illuminate\Foundation\Testing\RefreshDatabase` to `PlanBuilderApiTest`, `CrewRoleReportTest`, `PgHarnessTest.php`, `Illuminate\Support\Facades\DB`, `MultiRoleSodTest`, `DowntimePermissionTest`, `DistributionValidationTest`, `ConstraintEngineTest`, `FleetApiTest`, `PlanningSchemaTest`, `PlanChangeTest`, `ErrorCatalogueTest`, `ErrorFormatTest`, `LocationApiTest`, `LocationMigrationTest`, `PlanChangeQaTest`, `PlanGherkinGapsTest`, `LocationsSchemaTest`, `RequestIntakeSchemaTest.php`, `TokenMigrationGuardTest`, `CrewPiiMigrationTest`, `ErrorCatalogueTest.php`, `RequestDataMigrationTest`, `PlanStateTransitionMatrixTest`, `Location`, `ErrorFormatTest.php`, `CrewPiiMigrationTest.php`, `VehicleBlockMigrationTest.php`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **Should `PlanBuilderApiTest` be split into smaller, more focused modules?**
  _Cohesion score 0.10372340425531915 - nodes in this community are weakly interconnected._
- **Why does `DistributionPlan` connect `DistributionPlan` to `PlanRequest.php`, `App\Models\User`, `TripStatus`, `Illuminate\Http\JsonResponse`, `PlanLifecycle`, `Illuminate\Database\Eloquent\Relations\BelongsTo`, `Trip`, `User`, `Shipment`, `ConstraintEngineTest`, `PlanningSchemaTest`, `PlanChangeTest`, `Illuminate\Foundation\Testing\RefreshDatabase`, `PlanChangeQaTest`, `App\Domain\Planning\Models\Trip`, `PlanChangeApplier`, `PlanBuilder.php`, `PlanLifecycle.php`, `Illuminate\Database\Eloquent\Factories\Factory`, `PlanChangeApplier`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Migrations\Migration` be split into smaller, more focused modules?**
  _Cohesion score 0.07258064516129033 - nodes in this community are weakly interconnected._