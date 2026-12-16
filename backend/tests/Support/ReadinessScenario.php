<?php

namespace Tests\Support;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;

/**
 * T-067 scenario: an ACTIVE plan built through the API by the seeded Supervisor and approved by the seeded Manager, with
 * one trip, a driver who has an account and an external helper without one. `$cargoClass` is set on the request line
 * after the plan exists, so the constraint engine does not stand in the way of what the readiness rules read.
 */
trait ReadinessScenario
{
    use PlanFixtures;

    private function user(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', $role)->pluck('id'));

        return $user->fresh();
    }

    /** @return array{plan: DistributionPlan, trip: Trip, driverUser: User, driver: CrewMember, helper: CrewMember, vehicle: Vehicle} */
    private function activeScenario(string $cargoClass = 'pressurized_gas'): array
    {
        $driverUser = $this->user(Role::DRIVER);
        $driver = CrewMember::factory()->create(['user_id' => $driverUser->id, 'name' => 'Budi Driver']);
        $helper = CrewMember::factory()->helper()->create(['name' => 'Eko Helper']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);

        $planId = $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-20', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-20 07:00:00',
                'crew' => [['crew_member_id' => $driver->id, 'role' => 'driver'], ['crew_member_id' => $helper->id, 'role' => 'helper']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang'], ['role' => 'delivery', 'label' => 'Toko']],
            ]],
        ])->assertCreated()->json('data.id');
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$planId}/submit")->assertOk();
        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/plans/{$planId}/approve", $this->reviewedToken($planId))->assertOk();

        $request->items()->update(['cargo_class' => $cargoClass]);

        return [
            'plan' => DistributionPlan::findOrFail($planId), 'trip' => Trip::where('plan_id', $planId)->firstOrFail(),
            'driverUser' => $driverUser, 'driver' => $driver, 'helper' => $helper, 'vehicle' => $vehicle,
        ];
    }

    /** @return list<array{key: string, ok: bool}> every active template item, `$failing` keys failed */
    private function answers(array $failing = []): array
    {
        return ChecklistItem::where('is_active', true)->orderBy('sort_order')->pluck('item_key')
            ->map(fn ($key) => ['key' => $key, 'ok' => ! in_array($key, $failing, true)])->all();
    }

    private function checkInAll(array $s): void
    {
        foreach ([[$s['driver'], $s['driverUser']->id], [$s['helper'], $s['driverUser']->id]] as [$member, $by]) {
            TripCheckIn::forceCreate(['trip_id' => $s['trip']->id, 'crew_member_id' => $member->id, 'recorded_by' => $by, 'received_at' => now()]);
        }
    }

    private function loadingOk(array $s): void
    {
        TripLoadingCheck::forceCreate(['trip_id' => $s['trip']->id, 'plan_id' => $s['plan']->id, 'result' => 'ok', 'checked_by' => $this->user(Role::SUPERVISOR)->id, 'checked_at' => now()]);
    }
}
