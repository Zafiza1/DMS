<?php

namespace Tests\Feature\Readiness;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Services\CheckInService;
use App\Domain\Readiness\Services\ChecklistSubmitService;
use App\Support\Errors\ApiProblem;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** `GET /readiness/trips/{id}` and the web check-in on behalf (T-067). */
class ReadinessApiTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    public function test_readiness_shows_state_and_never_pii(): void
    {
        $s = $this->activeScenario();
        $url = "/api/v1/readiness/trips/{$s['trip']->id}";

        $body = $this->actingAs($this->user(Role::MANAGER))->getJson($url)->assertOk()
            ->assertJsonPath('data.startable', false)
            ->assertJsonPath('data.loadingCheckRequired', true)->json('data');
        $this->assertEqualsCanonicalizing(['CHECKLIST_INCOMPLETE', 'CREW_NOT_CHECKED_IN', 'LOADING_CHECK_MISSING'], $body['reasons']);
        $this->assertSame(['Budi Driver', 'Eko Helper'], collect($body['checkIns'])->pluck('name')->sort()->values()->all());
        $raw = json_encode($body);
        $this->assertStringNotContainsString($s['driver']->phone, $raw);
        $this->assertStringNotContainsString((string) $s['driver']->license_no, $raw);

        $this->checkInAll($s);
        app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $this->answers());
        $this->loadingOk($s);
        $this->actingAs($this->user(Role::DIST_ADMIN))->getJson($url)->assertOk()->assertJsonPath('data.startable', true)->assertJsonPath('data.reasons', []);
        $this->actingAs($this->user(Role::DRIVER))->getJson($url)->assertForbidden();
    }

    public function test_supervisor_checks_in_on_behalf_and_a_second_call_is_a_no_op(): void
    {
        $s = $this->activeScenario('general');
        $supervisor = $this->user(Role::SUPERVISOR);
        $url = "/api/v1/readiness/trips/{$s['trip']->id}/check-in";

        $this->actingAs($supervisor)->postJson($url, ['crew_member_id' => $s['helper']->id])->assertCreated()->assertJsonPath('data.onBehalf', true);
        $this->actingAs($supervisor)->postJson($url, ['crew_member_id' => $s['helper']->id])->assertOk();
        $this->assertSame(1, TripCheckIn::count());
        $this->assertSame($supervisor->id, TripCheckIn::firstOrFail()->recorded_by);

        $this->actingAs($supervisor)->postJson($url, ['crew_member_id' => CrewMember::factory()->create()->id])->assertUnprocessable();
        $this->actingAs($this->user(Role::MANAGER))->postJson($url, ['crew_member_id' => $s['driver']->id])->assertForbidden();
    }

    public function test_driver_checks_in_self_and_the_external_helper_but_a_helper_with_account_only_self(): void
    {
        $s = $this->activeScenario('general');
        $service = app(CheckInService::class);

        $own = $service->checkIn($s['trip'], $s['driver'], $s['driverUser']);
        $this->assertFalse($own['checkIn']->on_behalf);
        $viaDriver = $service->checkIn($s['trip'], $s['helper'], $s['driverUser']);
        $this->assertTrue($viaDriver['checkIn']->on_behalf);
        $this->assertFalse($service->checkIn($s['trip'], $s['helper'], $s['driverUser'])['created']);

        $this->expectException(ApiProblem::class);
        $service->checkIn($s['trip'], $s['driver'], $this->user(Role::HELPER)); // a stranger cannot check in the driver
    }
}
