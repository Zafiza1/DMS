<?php

namespace Tests\Support;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;

/** T-063 fixtures: plans built through the API as the seeded Supervisor, approved by the seeded Manager. */
trait PlanFixtures
{
    private function seededUser(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function extraManager(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());

        return $user->fresh();
    }

    /** @return array<string, mixed> a draft plan with one request, one trip and one stop, as the API returns it */
    private function draftPlan(?User $builder = null): array
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);

        return $this->actingAs($builder ?? $this->seededUser('supervisor@dms.local'))->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang'], ['role' => 'delivery', 'label' => 'Toko']],
            ]],
        ])->assertCreated()->json('data');
    }

    private function submittedPlan(): array
    {
        $plan = $this->draftPlan();
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$plan['id']}/submit")->assertOk();

        return $plan;
    }

    private function reviewedToken(string $planId): array
    {
        return ['expected_updated_at' => DistributionPlan::findOrFail($planId)->updated_at->toIso8601String()];
    }

    /** A second live trip so the plan's first trip is not its last one (cancelling the last live trip is refused). */
    private function addLiveTrip(string $planId): void
    {
        Trip::factory()->create(['plan_id' => $planId, 'status' => 'planned']);
    }

    private function activePlanId(): string
    {
        $plan = $this->submittedPlan();
        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/plans/{$plan['id']}/approve", $this->reviewedToken($plan['id']))
            ->assertOk()->assertJsonPath('data.status', 'active');

        return $plan['id'];
    }
}
