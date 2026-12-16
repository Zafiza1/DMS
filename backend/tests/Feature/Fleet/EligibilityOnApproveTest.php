<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-066 (FR-025): validate, submit and approve all refuse an ineligible resource, and approve re-checks under lock. */
class EligibilityOnApproveTest extends TestCase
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

    /** @return array{plan: string, vehicle: Vehicle, driver: CrewMember} */
    private function draft(array $vehicle = [], array $driver = []): array
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', 500)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create($vehicle + ['capacity_weight_kg' => 2000]);
        $driver = CrewMember::factory()->create($driver + ['license_class' => 'B2', 'license_expires_on' => '2027-12-31']);

        $plan = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-20', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-20 07:00:00',
                'crew' => [['crew_member_id' => $driver->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        return ['plan' => $plan, 'vehicle' => $vehicle, 'driver' => $driver];
    }

    private function codes(string $plan): array
    {
        return array_column($this->actingAs($this->planner)->postJson("/api/v1/plans/{$plan}/validate")->assertOk()->json('data.violations'), 'code');
    }

    public function test_validate_and_submit_refuse_each_ineligible_resource(): void
    {
        $cases = [
            'VEHICLE_DOCUMENT_EXPIRED' => $this->draft(['kir_expires_on' => '2026-12-19']),
            'CREW_DOCUMENT_EXPIRED' => $this->draft([], ['license_expires_on' => '2026-12-19']),
            'SIM_CLASS' => $this->draft(['required_license_class' => 'C']),
        ];
        $leave = $this->draft();
        CrewLeave::factory()->create(['crew_member_id' => $leave['driver']->id, 'from_date' => '2026-12-20', 'to_date' => '2026-12-21']);
        $cases['CREW_ON_LEAVE'] = $leave;

        foreach ($cases as $label => $draft) {
            $expected = $label === 'SIM_CLASS' ? 'CREW_DOCUMENT_EXPIRED' : $label;
            $this->assertContains($expected, $this->codes($draft['plan']), $label);
            $this->actingAs($this->planner)->postJson("/api/v1/plans/{$draft['plan']}/submit")
                ->assertUnprocessable()->assertJsonPath('validation.violations.0.code', $expected);
        }
    }

    public function test_expiring_document_is_a_warning_that_submit_asks_to_acknowledge(): void
    {
        $draft = $this->draft(['stnk_expires_on' => '2027-01-05']);

        $this->assertSame(['DOCUMENT_EXPIRING'], $this->codes($draft['plan']));
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$draft['plan']}/submit")->assertUnprocessable();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$draft['plan']}/submit", ['acknowledge_warnings' => true])->assertOk();
    }

    public function test_approve_rechecks_eligibility_at_that_moment(): void
    {
        $draft = $this->draft();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$draft['plan']}/submit")->assertOk();
        $draft['vehicle']->update(['stnk_expires_on' => '2026-12-18']); // lapsed after submission

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$draft['plan']}/approve", [
            'expected_updated_at' => DistributionPlan::findOrFail($draft['plan'])->updated_at->toIso8601String(),
        ])->assertUnprocessable()->assertJsonPath('validation.violations.0.code', 'VEHICLE_DOCUMENT_EXPIRED');

        $this->assertSame('pending_approval', DistributionPlan::find($draft['plan'])->status->value);
    }
}
