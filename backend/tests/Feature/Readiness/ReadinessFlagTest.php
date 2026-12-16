<?php

namespace Tests\Feature\Readiness;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Identity\Models\Role;
use App\Domain\Readiness\Jobs\RecheckTripReadiness;
use App\Domain\Readiness\Services\ChecklistSubmitService;
use App\Domain\Readiness\Services\StartGate;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/**
 * T-067 review F1 (FR-025a, backlog T-067): a failed non-critical checklist item opens a `not_ready` flag that only a
 * Supervisor clears, with a note; the daily re-check never resolves it.
 */
class ReadinessFlagTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    /** @return array{0: array<string, mixed>, 1: TripReadinessWarning} */
    private function flagged(): array
    {
        $s = $this->activeScenario('general');
        app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $this->answers(['p3k']));

        return [$s, TripReadinessWarning::query()->where('trip_id', $s['trip']->id)->sole()];
    }

    private function clear(string $id, string $role, array $body = ['note' => 'Kotak P3K sudah diganti di gudang']): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->user($role))->postJson("/api/v1/readiness/warnings/{$id}/clear", $body);
    }

    public function test_non_critical_failure_opens_one_flag_that_the_daily_recheck_keeps(): void
    {
        [$s, $flag] = $this->flagged();

        $this->assertSame(StartGate::WARNING_NONCRITICAL, $flag->code);
        $this->assertSame(ChecklistSubmitService::FLAG_DOCUMENT, $flag->document);
        $this->assertSame($s['vehicle']->id, $flag->resource_id);
        $this->assertNull($flag->resolved_at);

        app()->call([new RecheckTripReadiness, 'handle']);

        $this->assertNull($flag->fresh()->resolved_at, 'only a Supervisor clears the checklist flag');
    }

    public function test_a_clean_or_critical_only_checklist_opens_no_flag(): void
    {
        $s = $this->activeScenario('general');
        app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $this->answers());

        $this->assertSame(0, TripReadinessWarning::query()->where('trip_id', $s['trip']->id)->count());
    }

    public function test_supervisor_clears_with_a_note_once_and_it_is_audited(): void
    {
        [, $flag] = $this->flagged();
        $this->actingAs($this->user(Role::SUPERVISOR))->getJson('/api/v1/readiness/warnings')
            ->assertOk()->assertJsonPath('data.0.code', 'CHECKLIST_NONCRITICAL_FAILED');

        $this->clear($flag->id, Role::SUPERVISOR)->assertOk()->assertJsonPath('data.code', 'CHECKLIST_NONCRITICAL_FAILED');

        $this->assertNotNull($flag->fresh()->resolved_at);
        $audit = AuditLog::where('action', 'readiness.flag_cleared')->where('entity_id', $flag->id)->sole();
        $this->assertSame('Kotak P3K sudah diganti di gudang', $audit->after['note']);
        $this->clear($flag->id, Role::SUPERVISOR)->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');
    }

    public function test_only_a_supervisor_may_clear_and_a_note_is_required(): void
    {
        [, $flag] = $this->flagged();

        foreach ([Role::MANAGER, Role::DIST_ADMIN, Role::SUPER_ADMIN] as $role) {
            $this->clear($flag->id, $role)->assertForbidden();
        }
        $this->clear($flag->id, Role::SUPERVISOR, ['note' => 'pendek'])->assertStatus(422);
        $this->clear($flag->id, Role::SUPERVISOR, [])->assertStatus(422);
        $this->assertNull($flag->fresh()->resolved_at);
    }

    public function test_an_eligibility_warning_cannot_be_cleared_by_hand(): void
    {
        [$s] = $this->flagged();
        $other = TripReadinessWarning::query()->create([
            'trip_id' => $s['trip']->id, 'resource_type' => 'vehicle', 'resource_id' => $s['vehicle']->id,
            'code' => 'VEHICLE_DOCUMENT_EXPIRED', 'document' => 'stnk', 'raised_at' => now(),
        ]);

        $this->clear($other->id, Role::SUPERVISOR)->assertNotFound();
        $this->assertNull($other->fresh()->resolved_at);
    }
}
