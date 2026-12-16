<?php

namespace Tests\Feature\Notifications;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Changes\Events\PlanChangeDecided;
use App\Domain\Planning\Changes\Events\PlanChangeRequested;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** T-010: provider per event and recipient; one notification per recipient and event; never the actor. */
class NotificationEventsTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    /** @return list<string> events held by the user, oldest first */
    private function events(User $user): array
    {
        return $user->notifications()->orderBy('created_at')->get()->map(fn ($n) => $n->data['event'])->all();
    }

    public function test_submit_notifies_supervisors_not_the_submitter(): void
    {
        $second = $this->userWithRoles(['supervisor']);
        $request = $this->submitted();

        $this->assertSame(['request.submitted'], $this->events($this->supervisor));
        $this->assertSame(['request.submitted'], $this->events($second));
        $this->assertSame([], $this->events($this->admin));
        $this->assertSame([], $this->events($this->manager));
        $this->assertSame($request->id, $this->supervisor->notifications()->first()->data['entity_id']);
    }

    public function test_validate_reject_and_revision_notify_the_entering_admin_once(): void
    {
        foreach ([['validate', 'request.validated'], ['reject', 'request.rejected'], ['revision', 'request.revision']] as [$decision, $event]) {
            $request = $this->submitted();
            $body = ['decision' => $decision, 'priority' => 'high', 'note' => 'Catatan keputusan', 'cargo_weight_kg' => 10, 'cargo_volume_m3' => 1, 'cargo_area_m2' => 1];
            $before = $this->admin->notifications()->count();
            $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", $body)->assertOk();

            $this->assertSame($before + 1, $this->admin->notifications()->count(), $event);
        }
        $this->assertEqualsCanonicalizing(['request.validated', 'request.rejected', 'request.revision'], $this->events($this->admin));
        $this->assertSame([], array_diff($this->events($this->supervisor), ['request.submitted']));
    }

    public function test_plan_reject_notifies_creator_and_submitter_but_not_the_manager_actor(): void
    {
        $builder = $this->supervisor;
        $plan = DistributionPlan::factory()->create(['status' => 'pending_approval', 'created_by' => $builder->id, 'submitted_by' => $builder->id, 'submitted_at' => now()]);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$plan->id}/reject", ['note' => 'Perbaiki rute'])->assertOk();

        $this->assertSame(['plan.rejected'], $this->events($builder));
        $this->assertSame([], $this->events($this->manager));
    }

    public function test_plan_submit_and_approve_notify_manager_then_builder(): void
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $id = $this->actingAs($this->supervisor)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        $this->actingAs($this->supervisor)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        $this->assertSame(['plan.submitted'], $this->events($this->manager));
        $this->assertSame([], $this->events($this->supervisor));

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", ['expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String()])->assertOk();
        $this->assertSame(['plan.approved'], $this->events($this->supervisor));
        $this->assertSame(['plan.submitted'], $this->events($this->manager));
    }

    public function test_plan_change_events_notify_manager_then_requester(): void
    {
        $plan = DistributionPlan::factory()->create(['status' => 'active', 'created_by' => $this->supervisor->id]);
        $change = PlanChangeRequest::create([
            'plan_id' => $plan->id, 'kind' => 'other', 'source' => 'planner', 'reason' => 'Alasan', 'proposed_change' => ['base_version' => 1],
            'requested_by' => $this->supervisor->id, 'requested_at' => now(), 'status' => 'pending',
        ]);

        PlanChangeRequested::dispatch($change);
        $this->assertSame(['plan_change.requested'], $this->events($this->manager));
        $this->assertSame([], $this->events($this->supervisor));

        $change->update(['status' => 'approved', 'decided_by' => $this->manager->id, 'decided_at' => now()]);
        PlanChangeDecided::dispatch($change);
        $this->assertSame(['plan_change.approved'], $this->events($this->supervisor));
        $this->assertSame(['plan_change.requested'], $this->events($this->manager));
    }
}
