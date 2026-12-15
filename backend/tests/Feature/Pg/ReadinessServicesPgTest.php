<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\CheckInService;
use App\Domain\Readiness\Services\ChecklistSubmitService;
use App\Domain\Readiness\Services\ChecklistTemplateService;
use App\Domain\Readiness\Services\LoadingCheckService;
use App\Domain\Readiness\Services\StartGate;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-067 on PostgreSQL: uuid keys in whereIn, row locks, the open-ended downtime block, upserts and the four-eyes CHECK. */
#[Group('pgsql')]
class ReadinessServicesPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function user(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', $role)->pluck('id'));

        return $user->fresh();
    }

    /** @return array{trip: Trip, plan: DistributionPlan, driverUser: User, driver: CrewMember, helper: CrewMember, vehicle: Vehicle} */
    private function scenario(string $cargoClass): array
    {
        $driverUser = $this->user(Role::DRIVER);
        $driver = CrewMember::factory()->create(['user_id' => $driverUser->id]);
        $helper = CrewMember::factory()->helper()->create();
        $vehicle = Vehicle::factory()->create();
        $plan = DistributionPlan::factory()->active()->create();
        $request = DistributionRequest::factory()->withCargo(10, $cargoClass, 100)->create(['status' => 'validated'])->fresh('items');
        $shipment = Shipment::factory()->create(['plan_id' => $plan->id, 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 10]]]);
        $trip = Trip::factory()->create(['plan_id' => $plan->id, 'vehicle_id' => $vehicle->id, 'driver_id' => $driverUser->id, 'status' => 'assigned']);
        TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => 1, 'status' => 'pending']);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $helper->id, 'role' => 'helper']);

        return compact('trip', 'plan', 'driverUser', 'driver', 'helper', 'vehicle');
    }

    public function test_gate_end_to_end_on_postgres(): void
    {
        $s = $this->scenario('pressurized_gas');
        $gate = app(StartGate::class);
        $checkIns = app(CheckInService::class);

        $this->assertSame(['CHECKLIST_INCOMPLETE', 'CREW_NOT_CHECKED_IN', 'LOADING_CHECK_MISSING'], $gate->evaluate($s['trip'], $s['driverUser'])->reasons);

        $this->assertTrue($checkIns->checkIn($s['trip'], $s['driver'], $s['driverUser'])['created']);
        $this->assertTrue($checkIns->checkIn($s['trip'], $s['helper'], $s['driverUser'])['created']);
        $this->assertFalse($checkIns->checkIn($s['trip'], $s['helper'], $s['driverUser'])['created'], 'second check-in is a no-op');

        $items = ChecklistItem::where('is_active', true)->pluck('item_key');
        app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $items->map(fn ($k) => ['key' => $k, 'ok' => true])->all());

        $supervisor = $this->user(Role::SUPERVISOR);
        $check = app(LoadingCheckService::class)->record($s['plan'], $supervisor, ['trip_id' => $s['trip']->id, 'result' => 'ok']);
        $this->assertSame($supervisor->id, $check->checked_by);
        app(LoadingCheckService::class)->record($s['plan'], $supervisor, ['trip_id' => $s['trip']->id, 'result' => 'not_ok', 'note' => 'ulang']);
        $this->assertSame(1, TripLoadingCheck::where('trip_id', $s['trip']->id)->count());
        $this->assertSame(['LOADING_CHECK_MISSING'], $gate->evaluate($s['trip'], $s['driverUser'])->reasons);
        app(LoadingCheckService::class)->record($s['plan'], $supervisor, ['trip_id' => $s['trip']->id, 'result' => 'ok']);
        $this->assertTrue($gate->evaluate($s['trip'], $s['driverUser'])->startable());
    }

    public function test_critical_failure_opens_an_open_ended_downtime_block_that_the_gate_reads(): void
    {
        $s = $this->scenario('general');
        $items = ChecklistItem::where('is_active', true)->pluck('item_key');
        app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $items->map(fn ($k) => ['key' => $k, 'ok' => $k !== 'brakes'])->all());

        $block = VehicleBlock::where('vehicle_id', $s['vehicle']->id)->firstOrFail();
        $this->assertSame('checklist', $block->origin->value);
        $this->assertNull($block->ends_at);
        $this->assertContains('VEHICLE_DOWNTIME', app(StartGate::class)->evaluate($s['trip'])->reasons);

        try {
            app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $items->map(fn ($k) => ['key' => $k, 'ok' => true])->all());
            $this->fail('expected CHECKLIST_ALREADY_SUBMITTED');
        } catch (ApiProblem $problem) {
            $this->assertSame('CHECKLIST_ALREADY_SUBMITTED', $problem->errorCode);
        }
    }

    public function test_template_four_eyes_holds_in_the_database_too(): void
    {
        $service = app(ChecklistTemplateService::class);
        $supervisor = $this->user(Role::SUPERVISOR);
        $manager = $this->user(Role::MANAGER);

        $pending = $service->edit($supervisor, [['key' => 'p3k', 'critical' => true], ['key' => 'horn', 'label' => 'Klakson']]);
        $this->assertCount(1, $pending);
        $this->assertSame(1, ChecklistItemChange::where('status', 'pending')->count());

        try {
            $service->edit($supervisor, [['key' => 'p3k', 'critical' => true]]);
            $this->fail('expected CRITICAL_CHANGE_NEEDS_MANAGER');
        } catch (ApiProblem $problem) {
            $this->assertSame('CRITICAL_CHANGE_NEEDS_MANAGER', $problem->errorCode);
        }

        $confirmed = $service->confirm($pending[0], $manager);
        $this->assertSame('confirmed', $confirmed->status);
        $this->assertTrue((bool) ChecklistItem::where('item_key', 'p3k')->value('critical'));
    }
}
