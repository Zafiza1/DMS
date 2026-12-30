<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Services\PlanLifecycle;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-034: plan state machine matrix (APR-0005 D-01/D-04; backlog §7a T-027/T-028).
 * draft -> pending_approval -> active -> cancelled, with superseded reserved (no flow sets it yet).
 * Every state x action pair: HTTP outcome (policy 403 / validation 422 / success), the plan's status
 * afterwards and the side effect on the request (validated <-> planned). A second matrix drives the
 * lifecycle service with a stale model to prove the locked re-check answers 409, never 500.
 */
class PlanStateTransitionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
    }

    /**
     * Builds a clean plan and walks it into $state through the API (superseded is set directly: nothing produces it yet).
     *
     * @return array{plan: DistributionPlan, request: DistributionRequest, vehicle: Vehicle}
     */
    private function planIn(string $state): array
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);

        $id = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        if ($state !== 'draft') {
            $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        }
        if (in_array($state, ['active', 'superseded'], true)) {
            $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();
        }
        if ($state === 'superseded') {
            DistributionPlan::whereKey($id)->update(['status' => 'superseded']);
        }
        if ($state === 'cancelled') {
            $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Dibatalkan untuk uji'])->assertOk();
        }

        return ['plan' => DistributionPlan::findOrFail($id), 'request' => $request, 'vehicle' => $vehicle];
    }

    /** @return array{expected_updated_at: string} */
    private function reviewed(string $planId): array
    {
        return ['expected_updated_at' => DistributionPlan::findOrFail($planId)->updated_at->toIso8601String()];
    }

    /** @return array{0: string, 1: string, 2: array<string, mixed>} method, uri suffix, payload */
    private function request(string $action, array $fixture): array
    {
        $id = $fixture['plan']->id;
        $note = ['note' => 'Alasan uji matriks'];

        return match ($action) {
            'patch' => ['PATCH', "/plans/{$id}", [
                'expected_updated_at' => $fixture['plan']->updated_at->toIso8601String(), 'notes' => 'Diubah',
                'shipments' => [['key' => 's1', 'distribution_request_id' => $fixture['request']->id, 'planned_qty' => [['request_item_id' => $fixture['request']->items->first()->id, 'qty' => 100]]]],
                'trips' => [],
            ]],
            'validate' => ['POST', "/plans/{$id}/validate", []],
            'submit' => ['POST', "/plans/{$id}/submit", []],
            'approve' => ['POST', "/plans/{$id}/approve", $this->reviewed($id)],
            'reject' => ['POST', "/plans/{$id}/reject", $note],
            'cancel_by_planner', 'cancel_by_manager' => ['POST', "/plans/{$id}/cancel", $note],
            'change' => ['POST', "/plans/{$id}/changes", [
                'kind' => 'vehicle', 'reason' => 'Truk utama masuk bengkel', 'base_version' => $fixture['plan']->version,
                'trips' => [['trip_id' => Trip::where('plan_id', $id)->firstOrFail()->id, 'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 3000])->id]],
            ]],
        };
    }

    /**
     * state, action, HTTP status, plan status afterwards, request status afterwards.
     *
     * @return array<string, array{0: string, 1: string, 2: int, 3: string, 4: string}>
     */
    public static function transitions(): array
    {
        $rows = [
            // draft: editable, submit/cancel by builders; nothing that needs a submitted plan
            ['draft', 'patch', 200, 'draft', 'validated'],
            ['draft', 'validate', 200, 'draft', 'validated'],
            ['draft', 'submit', 200, 'pending_approval', 'validated'],
            ['draft', 'approve', 403, 'draft', 'validated'],
            ['draft', 'reject', 403, 'draft', 'validated'],
            ['draft', 'cancel_by_planner', 200, 'cancelled', 'validated'],
            ['draft', 'cancel_by_manager', 200, 'cancelled', 'validated'],
            ['draft', 'change', 403, 'draft', 'validated'],
            // pending_approval: frozen for edits; manager decides; builders may still withdraw
            ['pending_approval', 'patch', 403, 'pending_approval', 'validated'],
            ['pending_approval', 'validate', 200, 'pending_approval', 'validated'],
            ['pending_approval', 'submit', 403, 'pending_approval', 'validated'],
            ['pending_approval', 'approve', 200, 'active', 'planned'],
            ['pending_approval', 'reject', 200, 'draft', 'validated'],
            ['pending_approval', 'cancel_by_planner', 200, 'cancelled', 'validated'],
            ['pending_approval', 'cancel_by_manager', 200, 'cancelled', 'validated'],
            ['pending_approval', 'change', 403, 'pending_approval', 'validated'],
            // active: immutable except through a change request; only the manager cancels
            ['active', 'patch', 403, 'active', 'planned'],
            ['active', 'validate', 403, 'active', 'planned'],
            ['active', 'submit', 403, 'active', 'planned'],
            ['active', 'approve', 403, 'active', 'planned'],
            ['active', 'reject', 403, 'active', 'planned'],
            ['active', 'cancel_by_planner', 403, 'active', 'planned'],
            ['active', 'cancel_by_manager', 200, 'cancelled', 'validated'],
            ['active', 'change', 201, 'active', 'planned'],
            // superseded: closed, nothing applies
            ['superseded', 'patch', 403, 'superseded', 'planned'],
            ['superseded', 'validate', 403, 'superseded', 'planned'],
            ['superseded', 'submit', 403, 'superseded', 'planned'],
            ['superseded', 'approve', 403, 'superseded', 'planned'],
            ['superseded', 'reject', 403, 'superseded', 'planned'],
            ['superseded', 'cancel_by_planner', 403, 'superseded', 'planned'],
            ['superseded', 'cancel_by_manager', 403, 'superseded', 'planned'],
            ['superseded', 'change', 403, 'superseded', 'planned'],
            // cancelled: closed, nothing applies
            ['cancelled', 'patch', 403, 'cancelled', 'validated'],
            ['cancelled', 'validate', 403, 'cancelled', 'validated'],
            ['cancelled', 'submit', 403, 'cancelled', 'validated'],
            ['cancelled', 'approve', 403, 'cancelled', 'validated'],
            ['cancelled', 'reject', 403, 'cancelled', 'validated'],
            ['cancelled', 'cancel_by_planner', 403, 'cancelled', 'validated'],
            ['cancelled', 'cancel_by_manager', 403, 'cancelled', 'validated'],
            ['cancelled', 'change', 403, 'cancelled', 'validated'],
        ];

        $cases = [];
        foreach ($rows as $row) {
            $cases["{$row[0]} + {$row[1]}"] = $row;
        }

        return $cases;
    }

    #[DataProvider('transitions')]
    public function test_state_and_action_give_the_expected_outcome_and_side_effects(string $state, string $action, int $status, string $planAfter, string $requestAfter): void
    {
        $fixture = $this->planIn($state);
        [$method, $uri, $payload] = $this->request($action, $fixture);
        $actor = match ($action) {
            'approve', 'reject', 'cancel_by_manager' => $this->manager,
            default => $this->planner,
        };

        $this->actingAs($actor)->json($method, '/api/v1'.$uri, $payload)->assertStatus($status);

        $this->assertSame($planAfter, $fixture['plan']->fresh()->status->value, 'plan status');
        $this->assertSame($requestAfter, $fixture['request']->fresh()->status->value, 'request status');

        if ($planAfter === 'active') {
            $this->assertSame(['assigned'], Trip::where('plan_id', $fixture['plan']->id)->pluck('status')->map->value->unique()->values()->all());
        }
        if ($planAfter === 'cancelled') {
            $this->assertSame(['cancelled'], Trip::where('plan_id', $fixture['plan']->id)->pluck('status')->map->value->unique()->values()->all());
        }
        if ($state === 'pending_approval' && $action === 'reject') {
            $this->assertNull($fixture['plan']->fresh()->submitted_by, 'a rejected plan returns to its builder with no submitter');
        }
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>}> */
    public static function malformedActions(): array
    {
        return [
            'reject without a reason' => ['reject', []],
            'reject with a too short reason' => ['reject', ['note' => 'x']],
            'cancel without a reason' => ['cancel', []],
            'cancel with a too short reason' => ['cancel', ['note' => 'x']],
            'approve without the reviewed version' => ['approve', []],
            'approve with a non-date version' => ['approve', ['expected_updated_at' => 'bogus']],
        ];
    }

    #[DataProvider('malformedActions')]
    public function test_a_permitted_actor_with_bad_input_gets_422_and_nothing_changes(string $action, array $payload): void
    {
        $fixture = $this->planIn('pending_approval');
        $id = $fixture['plan']->id;

        $this->actingAs($action === 'cancel' ? $this->planner : $this->manager)
            ->postJson("/api/v1/plans/{$id}/{$action}", $payload)->assertUnprocessable();

        $this->assertSame('pending_approval', $fixture['plan']->fresh()->status->value);
        $this->assertSame('validated', $fixture['request']->fresh()->status->value);
    }

    public function test_a_draft_with_a_constraint_error_answers_422_on_submit_and_stays_draft(): void
    {
        $fixture = $this->planIn('draft');
        Vehicle::whereKey($fixture['vehicle']->id)->update(['capacity_weight_kg' => 100]);

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$fixture['plan']->id}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'CAPACITY_EXCEEDED');

        $this->assertSame('draft', $fixture['plan']->fresh()->status->value);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function actionsThatNoLongerApply(): array
    {
        $cases = [];
        $allowed = ['submit' => ['draft'], 'approve' => ['pending_approval'], 'reject' => ['pending_approval'], 'cancel' => ['draft', 'pending_approval', 'active']];

        foreach ($allowed as $action => $okStates) {
            foreach (['draft', 'pending_approval', 'active', 'superseded', 'cancelled'] as $state) {
                if (! in_array($state, $okStates, true)) {
                    $cases["{$action} on {$state}"] = [$action, $state];
                }
            }
        }

        return $cases;
    }

    /**
     * The policy ran on a model that has since moved on (a concurrent request): the locked re-check inside the
     * lifecycle service answers 409, it never 500s and it changes nothing (backlog §7a T-027 race rows).
     */
    #[DataProvider('actionsThatNoLongerApply')]
    public function test_a_stale_action_is_refused_with_a_conflict_under_the_row_lock(string $action, string $nowIn): void
    {
        $fixture = $this->planIn('draft');
        $stale = DistributionPlan::findOrFail($fixture['plan']->id);
        DistributionPlan::whereKey($stale->id)->update(['status' => $nowIn]);
        $lifecycle = app(PlanLifecycle::class);

        try {
            match ($action) {
                'submit' => $lifecycle->submit($stale, $this->planner, true),
                'approve' => $lifecycle->approve($stale, $this->manager, null, now()->toIso8601String()),
                'reject' => $lifecycle->reject($stale, $this->manager, 'Alasan uji matriks'),
                'cancel' => $lifecycle->cancel($stale, $this->manager, 'Alasan uji matriks'),
            };
            $this->fail("{$action} on a plan that is {$nowIn} must be refused");
        } catch (ApiProblem $e) {
            $this->assertSame([409, 'PLAN_STATE_INVALID'], [$e->status, $e->errorCode]);
            $this->assertStringContainsString(Language::term($nowIn), $e->getMessage());
        }

        $this->assertSame($nowIn, DistributionPlan::findOrFail($stale->id)->status->value, 'status untouched by the refused action');
        $this->assertSame('validated', $fixture['request']->fresh()->status->value);
    }

    public function test_requests_are_planned_by_approval_and_released_by_cancelling_the_active_plan(): void
    {
        $fixture = $this->planIn('pending_approval');
        $this->assertSame('validated', $fixture['request']->fresh()->status->value, 'submitting does not plan the request');

        $id = $fixture['plan']->id;
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();
        $this->assertSame('planned', $fixture['request']->fresh()->status->value);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Dibatalkan untuk uji'])->assertOk();
        $this->assertSame('validated', $fixture['request']->fresh()->status->value, 'released again and plannable in a new plan');
    }
}
