<?php

namespace Tests\Feature\Readiness;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** SOD-05, OQ-9: `PUT /plans/{id}/loading-check` (T-067). */
class LoadingCheckSodTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function check($user, array $s, array $body = [])
    {
        return $this->actingAs($user)->putJson("/api/v1/plans/{$s['plan']->id}/loading-check", $body + ['trip_id' => $s['trip']->id, 'result' => 'ok']);
    }

    public function test_builder_refused(): void
    {
        $s = $this->activeScenario();

        $this->check($this->seededUser('supervisor@dms.local'), $s)->assertForbidden()->assertJsonPath('error.code', 'SOD_LOADING_CHECK');
        $this->assertSame(0, TripLoadingCheck::count());
    }

    public function test_trip_assigner_refused(): void
    {
        $s = $this->activeScenario();
        $assigner = $this->user(Role::SUPERVISOR);
        // The assignment happens while the plan is a draft, so build a second plan and let `$assigner` assign its trip.
        $draft = $this->draftPlan();
        $this->actingAs($assigner)->postJson('/api/v1/trips/'.Trip::where('plan_id', $draft['id'])->firstOrFail()->id.'/assign', $this->reviewedToken($draft['id']) + ['shift' => 'siang'])->assertOk();
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$draft['id']}/submit")->assertOk();
        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/plans/{$draft['id']}/approve", $this->reviewedToken($draft['id']))->assertOk();
        $s2 = ['plan' => DistributionPlan::findOrFail($draft['id']), 'trip' => Trip::where('plan_id', $draft['id'])->firstOrFail()];
        RequestItem::query()->whereIn('distribution_request_id', $s2['plan']->shipments()->pluck('distribution_request_id'))->update(['cargo_class' => 'pressurized_gas']);

        $this->check($assigner, $s2)->assertForbidden()->assertJsonPath('error.code', 'SOD_LOADING_CHECK');
        $this->check($assigner, $s)->assertOk(); // they did nothing on the first plan
    }

    public function test_other_supervisor_ok(): void
    {
        $s = $this->activeScenario();
        $other = $this->user(Role::SUPERVISOR);

        $this->check($other, $s, ['note' => 'Tabung terikat'])->assertOk()
            ->assertJsonPath('data.result', 'ok')->assertJsonPath('data.checkedBy', $other->id);
        $this->assertSame($other->id, TripLoadingCheck::where('trip_id', $s['trip']->id)->value('checked_by'));
        $audit = AuditLog::where('action', 'loading_check.recorded')->firstOrFail();
        $this->assertSame($other->id, $audit->actor_user_id);

        // A re-record updates the one row; the second Supervisor is not an editor of the plan afterwards.
        $this->check($other, $s, ['result' => 'not_ok', 'note' => 'Rak longgar'])->assertOk();
        $this->assertSame(1, TripLoadingCheck::where('trip_id', $s['trip']->id)->count());
        $this->assertSame('not_ok', TripLoadingCheck::where('trip_id', $s['trip']->id)->value('result'));
        $this->assertSame(2, AuditLog::where('action', 'loading_check.recorded')->count());
    }

    public function test_manager_refused(): void
    {
        $s = $this->activeScenario();

        $this->check($this->extraManager(), $s)->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->check($this->user(Role::SUPER_ADMIN), $s)->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->assertSame(0, TripLoadingCheck::count());
    }

    public function test_supervisor_plus_manager_who_approved_the_plan_is_refused(): void
    {
        $s = $this->activeScenario();
        $s['plan']->update(['approved_by' => null]); // the approval itself is in the audit trail: `plan.approved`
        $approver = User::where('email', 'manager@dms.local')->firstOrFail();
        $approver->roles()->attach(Role::where('code', Role::SUPERVISOR)->firstOrFail());

        $this->check($approver->fresh(), $s)->assertForbidden()->assertJsonPath('error.code', 'SOD_LOADING_CHECK');
    }

    public function test_general_cargo_needs_no_check_and_foreign_trip_is_refused(): void
    {
        $general = $this->activeScenario('general');
        $this->check($this->user(Role::SUPERVISOR), $general)->assertUnprocessable()->assertJsonPath('error.code', 'VALIDATION_FAILED');

        $s = $this->activeScenario();
        $foreign = Trip::factory()->create();
        $this->check($this->user(Role::SUPERVISOR), $s, ['trip_id' => $foreign->id])->assertUnprocessable();
    }

    public function test_plan_must_be_active(): void
    {
        $draft = $this->draftPlan();
        $trip = Trip::where('plan_id', $draft['id'])->firstOrFail();

        $this->actingAs($this->user(Role::SUPERVISOR))->putJson("/api/v1/plans/{$draft['id']}/loading-check", ['trip_id' => $trip->id, 'result' => 'ok'])
            ->assertStatus(409)->assertJsonPath('error.code', 'PLAN_STATE_INVALID');
    }
}
