<?php

namespace Tests\Feature\Readiness;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Fleet\Vehicles\Notifications\VehicleEventNotification;
use App\Domain\Identity\Models\Role;
use App\Domain\Readiness\Models\TripChecklist;
use App\Domain\Readiness\Services\ChecklistSubmitService;
use App\Support\Errors\ApiProblem;
use Database\Seeders\DmsSeeder;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** FR-025a checklist submit (T-067), through the service the field pipeline (T-074) calls. */
class ChecklistSubmitTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    public function test_failed_critical_item_opens_downtime_and_notifies_supervisors(): void
    {
        Notification::fake();
        $s = $this->activeScenario('general');
        $supervisor = $this->user(Role::SUPERVISOR);

        $checklist = app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], $this->answers(['tyres', 'p3k']));

        $this->assertTrue($checklist->has_failed_critical);
        $this->assertTrue($checklist->has_failed_noncritical);
        $block = VehicleBlock::where('vehicle_id', $s['vehicle']->id)->firstOrFail();
        $this->assertSame('downtime', $block->block_type->value);
        $this->assertSame('checklist', $block->origin->value);
        $this->assertSame($checklist->id, $block->trip_checklist_id);
        $this->assertNull($block->ends_at, 'open until a Supervisor clears it with a note');
        $this->assertSame('downtime', Vehicle::find($s['vehicle']->id)->status->value);
        Notification::assertSentTo($supervisor, VehicleEventNotification::class);
        $this->assertSame(8, $checklist->results()->count());
        $this->assertSame(['Ban'], $checklist->results()->where('ok', false)->where('critical', true)->pluck('label')->all());
        $this->assertSame(1, AuditLog::where('action', 'readiness.checklist_submitted')->count());
    }

    public function test_second_submit_is_refused(): void
    {
        $s = $this->activeScenario('general');
        $service = app(ChecklistSubmitService::class);
        $service->submit($s['trip'], $s['driverUser'], $this->answers());

        try {
            $service->submit($s['trip'], $s['driverUser'], $this->answers());
            $this->fail('expected CHECKLIST_ALREADY_SUBMITTED');
        } catch (ApiProblem $problem) {
            $response = app(ExceptionHandler::class)->render(Request::create('/api/v1/x', 'GET', server: ['HTTP_ACCEPT' => 'application/json']), $problem);
            $this->assertSame(409, $response->getStatusCode());
            $this->assertSame('CHECKLIST_ALREADY_SUBMITTED', json_decode($response->getContent(), true)['error']['code']);
        }
        $this->assertSame(1, TripChecklist::count());
    }

    public function test_only_the_trips_driver_submits(): void
    {
        $s = $this->activeScenario('general');

        $this->expectException(ApiProblem::class);
        app(ChecklistSubmitService::class)->submit($s['trip'], $this->user(Role::HELPER), $this->answers());
    }

    public function test_every_active_item_must_be_answered_once(): void
    {
        $s = $this->activeScenario('general');
        $answers = $this->answers();

        try {
            app(ChecklistSubmitService::class)->submit($s['trip'], $s['driverUser'], array_slice($answers, 1));
            $this->fail('expected a validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }
        $this->assertSame(0, TripChecklist::count());
    }
}
