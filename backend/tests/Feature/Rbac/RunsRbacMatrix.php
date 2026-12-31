<?php

namespace Tests\Feature\Rbac;

use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleAttachment;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Locations\Models\Location;
use App\Domain\MasterData\Models\Customer;
use App\Domain\MasterData\Models\Employee;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestAttachment;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\LegacyGrants;

/**
 * T-050 engine shared by RouteRbacMatrixTest and PlanningRbacMatrixTest (use with RefreshDatabase).
 *
 * Principals: the six active roles, the seven retired roles, three deactivated users and an anonymous caller.
 * Every call carries a REAL Bearer web token (TokenIssuer::issueWeb) through the real Sanctum guard, never actingAs.
 * Each call runs in a savepoint that is rolled back, so one fixture serves every principal.
 */
trait RunsRbacMatrix
{
    private const ACTIVE_ROLES = [
        Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN, Role::DRIVER, Role::HELPER,
    ];

    private const RETIRED_ROLES = [
        RetiredRoles::REQUESTER, RetiredRoles::APPROVER, RetiredRoles::PLANNER, RetiredRoles::FLEET_COORDINATOR,
        RetiredRoles::WAREHOUSE, RetiredRoles::ADMIN, RetiredRoles::AUDITOR,
    ];

    /** @var array<string, User|null> principal name => user (null: anonymous) */
    private array $principals = [];

    /** @var array<string, string> principal name => plain-text web token */
    private array $tokens = [];

    protected function setUpPrincipals(): void
    {
        $this->seed(DmsSeeder::class);

        foreach ([...self::ACTIVE_ROLES, ...self::RETIRED_ROLES] as $role) {
            $this->principals[$role] = $this->userWithRole($role);
        }
        foreach ([Role::MANAGER, Role::SUPERVISOR, Role::SUPER_ADMIN] as $role) {
            $this->principals["inactive_{$role}"] = $this->userWithRole($role, false);
        }
        $this->principals['anonymous'] = null;

        foreach ($this->principals as $name => $user) {
            if ($user !== null) {
                $this->tokens[$name] = TokenIssuer::issueWeb($user, 'matrix')->plainTextToken;
            }
        }
    }

    private function userWithRole(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        LegacyGrants::attach($user, Role::where('code', $role)->firstOrFail());

        return $user;
    }

    /** One real HTTP call as a principal ($name 'anonymous' sends no Authorization header). */
    private function callAs(string $name, string $method, string $uri, array $payload = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        Cache::flush(); // the throttle buckets are per user, not per route: one bucket would run dry across a matrix
        $this->flushHeaders();
        if ($name !== 'anonymous') {
            $this->withToken($this->tokens[$name]);
        }

        if (array_filter($payload, fn ($v) => $v instanceof UploadedFile) !== []) {
            $files = $this->extractFilesFromDataArray($payload);

            return $this->call($method, '/api/v1'.$uri, $payload, [], $files, $this->transformHeadersToServerVars(['Accept' => 'application/json']));
        }

        return $this->json($method, '/api/v1'.$uri, $payload);
    }

    /**
     * Run one matrix case against every principal and return the mismatches (empty = the matrix holds).
     *
     * @param  array<string, mixed>  $case
     * @return list<string>
     */
    private function runCase(string $routeKey, string $kind, array $case): array
    {
        [$method, $path] = explode(' ', $routeKey, 2);
        $fixture = $this->build($case['with'], $path, $case['payload']);
        $uri = $this->fill($path, $fixture);
        $payload = $this->payload($case['payload'], $fixture);
        $allowed = $case['roles'] === [RbacMatrix::ACTIVE] ? [...self::ACTIVE_ROLES, ...self::RETIRED_ROLES] : $case['roles'];
        $mismatches = [];

        foreach ($this->principals as $name => $user) {
            $isInactive = str_starts_with($name, 'inactive_');
            [$expected, $label] = match (true) {
                $name === 'anonymous' => [$kind === 'public' ? 'not401' : 401, 'anonymous'],
                $kind === 'erp_key' => [401, 'a user, not the ERP'],
                $kind === 'public' => [null, null], // login is called by anonymous only
                $isInactive => ['401or403', 'deactivated'],
                in_array($name, $allowed, true) => [$case['ok'] ?? 'reaches', 'allowed'],
                default => [$case['denied'], 'denied'],
            };
            if ($expected === null) {
                continue;
            }

            DB::beginTransaction();
            try {
                $response = $this->callAs($name, $method, $uri, $payload);
                $status = $response->getStatusCode();
                $body = $response->baseResponse instanceof StreamedResponse ? '' : substr((string) $response->getContent(), 0, 420);
            } finally {
                DB::rollBack();
            }

            $ok = match (true) {
                $expected === 'reaches' => ! in_array($status, [401, 403, 405], true) && $status < 500,
                $expected === 'not401' => $status !== 401 && $status < 500,
                $expected === '401or403' => in_array($status, [401, 403], true),
                default => $status === $expected,
            };
            if (! $ok) {
                $mismatches[] = sprintf('%s %s as %s (%s): expected %s, got %d %s', $method, $uri, $name, $label, $expected, $status, $status >= 500 ? $body : '');
            }
        }

        return $mismatches;
    }

    /** Fail on a new mismatch; report a known gap as incomplete; fail when a known gap no longer exists. */
    private function assertMatrixCase(array $mismatches, ?string $gap): void
    {
        if ($gap === null) {
            $this->assertSame([], $mismatches, "RBAC matrix drift:\n".implode("\n", $mismatches));

            return;
        }
        if ($mismatches === []) {
            $this->fail("Known gap {$gap} no longer differs from the plan: remove 'gap' => '{$gap}' from the matrix row (and the entry in RbacMatrix::GAPS).");
        }
        $this->markTestIncomplete("{$gap}: ".RbacMatrix::GAPS[$gap]."\nObserved:\n".implode("\n", array_slice($mismatches, 0, 8)));
    }

    /** @return array<string, string> route parameter name => value */
    private function build(array $with, string $path, string $payloadKey = 'none'): array
    {
        $this->planFixture = [];
        $this->planBuilder = Role::SUPERVISOR;
        if (($with['plan_builder'] ?? null) === 'other') {
            // SOD-05: build the plan as a Supervisor who is not the principal under test, so the principal can reach the loading check.
            $this->tokens['plan_builder'] = TokenIssuer::issueWeb($this->userWithRole(Role::SUPERVISOR), 'matrix')->plainTextToken;
            $this->planBuilder = 'plan_builder';
        }
        preg_match_all('/\{(\w+)\}/', $path, $m);
        $need = array_flip($m[1]);
        $p = [];
        $sv = $this->principals[Role::SUPERVISOR];
        $other = User::factory()->create();

        if (isset($need['distributionRequest']) || isset($need['attachment'])) {
            $spec = ($with['request'] ?? []) + ['status' => 'validated', 'owner' => null, 'emergency' => false];
            $owner = $spec['owner'] !== null ? $this->principals[$spec['owner']] : $other;
            $request = DistributionRequest::factory()->create([
                'status' => $spec['status'], 'requester_user_id' => $owner->id, 'entered_by' => $owner->id, 'is_emergency' => $spec['emergency'],
            ]);
            $p['distributionRequest'] = $request->id;
            if (isset($need['attachment'])) {
                Storage::fake('local');
                Storage::disk('local')->put('rbac-matrix/doc.pdf', 'synthetic');
                $p['attachment'] = RequestAttachment::create([
                    'distribution_request_id' => $request->id, 'file_path' => 'rbac-matrix/doc.pdf', 'mime' => 'application/pdf',
                    'size_bytes' => 9, 'original_name' => 'doc.pdf', 'uploaded_by' => $owner->id, 'purpose' => 'other',
                ])->id;
            }
        }
        if (isset($need['location'])) {
            $p['location'] = Location::factory()->create()->id;
        }
        if (isset($need['customer'])) {
            $p['customer'] = Customer::factory()->create()->id;
        }
        if (isset($need['employee'])) {
            $p['employee'] = Employee::factory()->create()->id;
        }
        if (isset($need['vehicle'])) {
            $p['vehicle'] = Vehicle::factory()->create(['capacity_weight_kg' => 2000])->id;
        }
        if (isset($need['attachmentId'])) {
            Storage::fake(VehicleAttachment::DISK);
            Storage::disk(VehicleAttachment::DISK)->put('rbac-matrix/vehicle-doc.pdf', 'synthetic');
            $p['attachmentId'] = VehicleAttachment::create([
                'vehicle_id' => $p['vehicle'], 'kind' => 'stnk', 'file_path' => 'rbac-matrix/vehicle-doc.pdf', 'mime' => 'application/pdf',
                'size_bytes' => 9, 'original_name' => 'stnk.pdf', 'uploaded_by' => $sv->id,
            ])->id;
        }
        if (isset($need['crewMember'])) {
            $p['crewMember'] = CrewMember::factory()->create(['license_class' => 'B1'])->id;
        }
        if (isset($need['leave'])) {
            $p['leave'] = CrewLeave::factory()->create(['crew_member_id' => $p['crewMember']])->id;
        }
        if (isset($need['rule'])) {
            $p['rule'] = CargoCompatibilityRule::query()->orderBy('id')->firstOrFail()->id;
        }
        if (isset($need['user'])) {
            $p['user'] = User::factory()->create()->id;
        }
        if (isset($need['change'])) {
            $by = ($with['role_change']['by'] ?? 'other') === 'other' ? $other : $this->principals[$with['role_change']['by']];
            $p['change'] = RoleChangeRequest::factory()->create(['requested_by' => $by->id, 'target_user_id' => User::factory()->create()->id])->id;
        }
        if (isset($need['fieldDevice'])) {
            $p['fieldDevice'] = FieldDevice::factory()->create()->id;
        }
        if (isset($need['trip'])) {
            $built = $this->buildPlan($with['plan'] ?? 'draft', false, $with['trips'] ?? 1);
            $p['trip'] = $built['plan']->trips()->orderBy('created_at')->orderBy('id')->firstOrFail()->id;
            $this->planFixture = $built;
        }
        if (isset($need['warning'])) {
            // T-067: the checklist not_ready flag the Supervisor clears (a real row, so denied roles get 403, not 404).
            $built = $this->buildPlan($with['plan'] ?? 'draft', false);
            $trip = $built['plan']->trips()->orderBy('created_at')->orderBy('id')->firstOrFail();
            $p['warning'] = TripReadinessWarning::query()->create([
                'trip_id' => $trip->id, 'resource_type' => 'vehicle', 'resource_id' => $trip->vehicle_id ?? Vehicle::factory()->create()->id,
                'code' => 'CHECKLIST_NONCRITICAL_FAILED', 'document' => 'checklist', 'raised_at' => now(),
            ])->id;
            $this->planFixture = $built;
        }
        if (isset($need['templateChange'])) {
            $p['templateChange'] = ChecklistItemChange::query()->forceCreate([
                'item_id' => ChecklistItem::query()->where('item_key', 'p3k')->value('id'), 'kind' => 'update', 'proposed' => ['critical' => true],
                'status' => 'pending', 'requested_by' => $other->id, 'requested_at' => now(),
            ])->id;
        }
        if (isset($need['plan']) || isset($need['planChange']) || in_array($payloadKey, ['plan_create', 'plan_patch', 'change_create', 'approve'], true)) {
            $built = $this->buildPlan($with['plan'] ?? 'draft', isset($need['planChange']) || ($with['change'] ?? false));
            $p['plan'] = $built['plan']->id;
            $p['planChange'] = $built['change']?->id ?? (string) Str::uuid();
            $this->planFixture = $built;
        }

        return $p;
    }

    /** @var array<string, mixed> */
    private array $planFixture = [];

    /** Token name that builds fixture plans (the Supervisor principal unless a case says otherwise). */
    private string $planBuilder = Role::SUPERVISOR;

    /** @param  array<string, string>  $params */
    private function fill(string $path, array $params): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => $params[$m[1]] ?? (string) Str::uuid(), $path);
    }

    /**
     * Plan in the requested state, built through the API by the supervisor principal (so the manager approves and
     * the supervisor is the requester of the change).
     *
     * @return array{plan: DistributionPlan, vehicle: Vehicle, change: ?PlanChangeRequest, request: DistributionRequest, spare: DistributionRequest, replacement: Vehicle}
     */
    private function buildPlan(string $state, bool $withChange, int $tripCount = 1): array
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $spare = DistributionRequest::factory()->withCargo(10, 'general', 50)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $replacement = Vehicle::factory()->create(['capacity_weight_kg' => 3000]);

        $shipments = [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]];
        $trips = [[
            'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
            'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
            'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
        ]];
        if ($tripCount > 1) { // a second live trip, so cancelling one trip of an active plan does not end the plan (T-063)
            $shipments[] = ['key' => 's2', 'distribution_request_id' => $spare->id, 'planned_qty' => [['request_item_id' => $spare->items->first()->id, 'qty' => 10]]];
            $trips[] = [
                'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 2000])->id, 'trip_date' => '2026-12-10', 'shift' => 'siang', 'scheduled_depart_at' => '2026-12-10 13:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s2'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ];
        }

        $id = $this->callAs($this->planBuilder, 'POST', '/plans', ['shipments' => $shipments, 'trips' => $trips])->assertCreated()->json('data.id');

        if ($state !== 'draft') {
            $this->callAs($this->planBuilder, 'POST', "/plans/{$id}/submit")->assertOk();
        }
        if ($state === 'active') {
            $this->callAs(Role::MANAGER, 'POST', "/plans/{$id}/approve", [
                'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
            ])->assertOk();
        }

        $plan = DistributionPlan::findOrFail($id);
        $change = null;
        if ($withChange) {
            $changeId = $this->callAs(Role::SUPERVISOR, 'POST', "/plans/{$id}/changes", [
                'kind' => 'vehicle', 'reason' => 'Truk utama masuk bengkel', 'base_version' => $plan->version,
                'trips' => [['trip_id' => $plan->trips()->firstOrFail()->id, 'vehicle_id' => $replacement->id]],
            ])->assertCreated()->json('data.id');
            $change = PlanChangeRequest::findOrFail($changeId);
        }

        return ['plan' => $plan, 'vehicle' => $vehicle, 'change' => $change, 'request' => $request, 'spare' => $spare, 'replacement' => $replacement];
    }

    /** @param  array<string, string>  $fixture */
    private function payload(string $key, array $fixture): array
    {
        $b = $this->planFixture;

        return match ($key) {
            'none' => [],
            'note' => ['note' => 'Catatan uji matriks RBAC'],
            'approve' => ['expected_updated_at' => $b['plan']->updated_at->toIso8601String()],
            'availability' => ['date' => '2026-12-10'],
            'schedule-board' => ['from' => '2026-12-14', 'to' => '2026-12-20'],
            'request_patch' => ['expected_updated_at' => DistributionRequest::findOrFail($fixture['distributionRequest'])->updated_at->toIso8601String(), 'description' => 'Catatan uji matriks RBAC'],
            'upload' => ['file' => UploadedFile::fake()->createWithContent('bukti.pdf', '%PDF-1.4
1 0 obj<<>>endobj
trailer<<>>
%%EOF
'), 'purpose' => 'evidence'],
            'request_cancel' => ['note' => 'Pembatalan uji matriks RBAC'],
            'trip_assign' => ['expected_updated_at' => $b['plan']->updated_at->toIso8601String()],
            'work_order_crew' => ['expected_updated_at' => $b['plan']->trips()->firstOrFail()->updated_at->toIso8601String(), 'crew' => $b['plan']->trips()->firstOrFail()->crew()->get(['crew_member_id', 'role'])->toArray()],
            'attendance' => ['present' => true],
            'plan_allocate' => ['expected_updated_at' => $b['plan']->updated_at->toIso8601String()],
            'trip_cancel' => ['note' => 'Pembatalan uji matriks RBAC'],
            'vehicle_create' => ['plate_no' => 'B 9999 RBAC', 'type' => 'box_truck', 'ownership' => 'own', 'capacity_weight_kg' => 2000, 'eligible_cargo' => ['general']],
            'vehicle_patch' => ['capacity_weight_kg' => 2500],
            'vehicle_status' => ['status' => 'maintenance'],
            'vehicle_downtime' => ['status' => 'downtime', 'reason' => 'Mesin rusak', 'expected_back_at' => '2026-12-20'],
            'crew_create' => ['name' => 'Matriks Helper', 'role' => 'helper'],
            'crew_patch' => ['phone' => '0812000111'],
            'crew_reveal' => ['field' => 'license_no'],
            'loading_check' => ['trip_id' => $b['plan']->trips()->firstOrFail()->id, 'result' => 'ok'],
            'check_in' => ['crew_member_id' => TripCrew::query()->where('trip_id', $fixture['trip'])->firstOrFail()->crew_member_id],
            'template_edit' => ['items' => [['key' => 'p3k', 'label' => 'P3K lengkap']]],
            'crew_leave' => ['from' => '2026-12-20', 'to' => '2026-12-22', 'reason' => 'Cuti uji matriks'],
            'rule_patch' => ['note' => 'Catatan uji matriks RBAC'],
            'location_create' => ['name' => 'Gudang Matriks', 'address' => 'Jl. Uji 1', 'city' => 'Jakarta'],
            'location_patch' => ['name' => 'Gudang Matriks 2'],
            'plan_create' => [
                'shipments' => [['key' => 's1', 'distribution_request_id' => $b['spare']->id, 'planned_qty' => [['request_item_id' => $b['spare']->items->first()->id, 'qty' => 10]]]],
                'trips' => [],
            ],
            'plan_patch' => [
                'expected_updated_at' => $b['plan']->updated_at->toIso8601String(),
                'shipments' => [['key' => 's1', 'distribution_request_id' => $b['request']->id, 'planned_qty' => [['request_item_id' => $b['request']->items->first()->id, 'qty' => 100]]]],
                'trips' => [],
            ],
            'change_create' => [
                'kind' => 'vehicle', 'reason' => 'Truk utama masuk bengkel', 'base_version' => $b['plan']->version,
                'trips' => [['trip_id' => $b['plan']->trips()->firstOrFail()->id, 'vehicle_id' => $b['replacement']->id]],
            ],
        };
    }

    /** Route keys ("METHOD uri", /api/v1 removed) of every registered route, HEAD and OPTIONS dropped. */
    private function registeredRouteKeys(): array
    {
        $keys = [];
        foreach (Route::getRoutes() as $route) {
            $uri = '/'.(str_starts_with($route->uri(), 'api/v1') ? ltrim(substr($route->uri(), 6), '/') : ltrim($route->uri(), '/'));
            foreach ($route->methods() as $method) {
                if (! in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    $keys[$method.' '.$uri] = $route;
                }
            }
        }

        return $keys;
    }
}
