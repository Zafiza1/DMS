<?php

namespace Tests\Feature\Readiness;

use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Identity\Models\Permission;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\ChecklistSubmitService;
use App\Domain\Readiness\Services\StartGate;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** AD-03 start gate (T-067): what a `trip.start` event needs before it is accepted. */
class StartGateTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function gate(array $s, bool $asDriver = true)
    {
        return app(StartGate::class)->evaluate($s['trip']->fresh(), $asDriver ? $s['driverUser'] : $this->user('helper'));
    }

    private function submit(array $s, array $failing = []): void
    {
        app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $this->answers($failing));
    }

    public function test_missing_checklist(): void
    {
        $s = $this->activeScenario('general');
        $this->checkInAll($s);

        $this->assertSame(['CHECKLIST_INCOMPLETE'], $this->gate($s)->reasons);
    }

    public function test_critical_failure_blocks(): void
    {
        $s = $this->activeScenario('general');
        $this->checkInAll($s);
        $this->submit($s, ['brakes']);

        $result = $this->gate($s);
        $this->assertFalse($result->startable());
        $this->assertContains('CHECKLIST_INCOMPLETE', $result->reasons);
        $this->assertContains('VEHICLE_DOWNTIME', $result->reasons, 'the failed critical item opened a downtime block');
        $this->assertSame(1, VehicleBlock::where('vehicle_id', $s['vehicle']->id)->where('origin', 'checklist')->count());
    }

    public function test_non_critical_failure_warns(): void
    {
        $s = $this->activeScenario('general');
        $this->checkInAll($s);
        $this->submit($s, ['p3k']);

        $result = $this->gate($s);
        $this->assertTrue($result->startable(), implode(',', $result->reasons));
        $this->assertSame([StartGate::WARNING_NONCRITICAL], $result->warnings);
        $this->assertSame(0, VehicleBlock::where('vehicle_id', $s['vehicle']->id)->count());
    }

    public function test_crew_not_checked_in(): void
    {
        $s = $this->activeScenario('general');
        $this->submit($s);
        TripCheckIn::forceCreate(['trip_id' => $s['trip']->id, 'crew_member_id' => $s['driver']->id, 'recorded_by' => $s['driverUser']->id, 'received_at' => now()]);

        $this->assertSame(['CREW_NOT_CHECKED_IN'], $this->gate($s)->reasons, 'the external helper is still missing');
    }

    public function test_blocked_vehicle(): void
    {
        $s = $this->activeScenario('general');
        $this->checkInAll($s);
        $this->submit($s);
        $this->assertTrue($this->gate($s)->startable());

        VehicleBlock::query()->forceCreate(['vehicle_id' => $s['vehicle']->id, 'block_type' => 'maintenance', 'origin' => 'manual', 'starts_at' => now()->subHour(), 'ends_at' => null, 'reason' => 'Servis']);

        $this->assertSame(['VEHICLE_DOWNTIME'], $this->gate($s)->reasons);
    }

    public function test_loading_check_required_for_gas(): void
    {
        $s = $this->activeScenario('pressurized_gas');
        $this->checkInAll($s);
        $this->submit($s);

        $this->assertSame(['LOADING_CHECK_MISSING'], $this->gate($s)->reasons);
        $this->assertTrue($this->gate($s)->loadingCheckRequired);

        $this->loadingOk($s);
        $this->assertTrue($this->gate($s)->startable());
    }

    public function test_loading_check_not_ok_does_not_open_the_gate(): void
    {
        $s = $this->activeScenario('hazardous');
        $this->checkInAll($s);
        $this->submit($s);
        TripLoadingCheck::forceCreate(['trip_id' => $s['trip']->id, 'plan_id' => $s['plan']->id, 'result' => 'not_ok', 'checked_by' => $this->user('supervisor')->id, 'checked_at' => now()]);

        $this->assertSame(['LOADING_CHECK_MISSING'], $this->gate($s)->reasons);
    }

    public function test_loading_check_is_skipped_when_the_plan_submitter_needs_no_approval(): void
    {
        $s = $this->activeScenario('pressurized_gas');
        $this->checkInAll($s);
        $this->submit($s);
        $submitter = $this->seededUser('supervisor@dms.local');
        $submitter->permissionOverrides()->attach(Permission::where('code', 'readiness:needs-approval')->value('id'), ['effect' => 'revoke']);

        $this->assertTrue($this->gate($s)->startable());
        $this->assertFalse($this->gate($s)->loadingCheckRequired);

        // Goods somebody already refused stay refused.
        TripLoadingCheck::forceCreate(['trip_id' => $s['trip']->id, 'plan_id' => $s['plan']->id, 'result' => 'not_ok', 'checked_by' => $this->user('supervisor')->id, 'checked_at' => now()]);
        $this->assertSame(['LOADING_CHECK_MISSING'], $this->gate($s)->reasons);
    }

    public function test_loading_check_stays_required_when_the_submitter_has_lost_all_roles(): void
    {
        $s = $this->activeScenario('pressurized_gas');
        $this->checkInAll($s);
        $this->submit($s);
        $s['plan']->forceFill(['submitted_by' => User::factory()->create()->id])->save();

        $this->assertSame(['LOADING_CHECK_MISSING'], $this->gate($s)->reasons);
    }

    public function test_loading_check_is_skipped_for_a_plan_submitted_by_a_super_admin(): void
    {
        $s = $this->activeScenario('hazardous');
        $this->checkInAll($s);
        $this->submit($s);
        $superAdmin = $this->user('super_admin');
        $superAdmin->permissionOverrides()->attach(Permission::where('code', 'readiness:needs-approval')->value('id'), ['effect' => 'grant']);
        $s['plan']->forceFill(['submitted_by' => $superAdmin->id])->save();

        $this->assertFalse($superAdmin->fresh()->hasPermission('readiness:needs-approval'));
        $this->assertTrue($this->gate($s)->startable());
    }

    public function test_fragile_and_general_need_no_loading_check(): void
    {
        foreach (['general', 'fragile'] as $class) {
            $s = $this->activeScenario($class);
            $this->checkInAll($s);
            $this->submit($s);
            $this->assertTrue($this->gate($s)->startable(), $class);
            $this->assertFalse($this->gate($s)->loadingCheckRequired, $class);
        }
    }

    public function test_helper_cannot_start(): void
    {
        $s = $this->activeScenario('general');
        $this->checkInAll($s);
        $this->submit($s);

        $this->assertTrue($this->gate($s)->startable());
        $this->assertSame(['ONLY_DRIVER_CAN_START'], $this->gate($s, asDriver: false)->reasons);
    }
}
