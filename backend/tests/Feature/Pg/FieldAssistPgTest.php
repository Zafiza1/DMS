<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripStop;
use App\Http\Middleware\ThrottlePerRoute;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\LegacyGrants;
use Tests\Support\PgTestCase;

/**
 * T-076 on PostgreSQL: the assist flow end to end through HTTP. The uuid columns take the lower-cased ids (`whereIn` on
 * `client_event_id`), the per-device advisory lock and the 3 per day count run, the append-only triggers of 021 let the
 * review and session rows move NULL to a value once (confirm, dispute, decision, ended_at), and the second answer is refused.
 */
#[Group('pgsql')]
class FieldAssistPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private const DEVICE = '3f2b8c1e-5d4a-4e7b-9c10-2a6f8e1d9b01';

    private const PASSWORD = 'fake-'.'pg-assist-'.'phrase-7';

    private User $driver;

    private User $supervisor;

    private Trip $trip;

    private string $driverToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([ThrottleRequests::class, ThrottlePerRoute::class]); // T086-03: the alias resolves to the subclass
        Cache::flush();
        $this->seed(DmsSeeder::class);
        $this->driver = $this->user(Role::DRIVER, 'pg.assist.driver@example.test');
        $this->supervisor = $this->user(Role::SUPERVISOR, 'pg.assist.sv@example.test');
        $crew = CrewMember::factory()->create(['user_id' => $this->driver->id, 'is_active' => true]);
        $plan = DistributionPlan::factory()->active()->create();
        $this->trip = Trip::factory()->create([
            'plan_id' => $plan->id, 'vehicle_id' => Vehicle::factory()->create()->id, 'status' => 'assigned', 'driver_id' => $this->driver->id,
            'trip_date' => now()->toDateString(), 'scheduled_depart_at' => now()->addHour(),
        ]);
        TripCrew::create(['trip_id' => $this->trip->id, 'crew_member_id' => $crew->id, 'role' => 'driver']);
        TripStop::create(['trip_id' => $this->trip->id, 'seq' => 1, 'role' => 'depot', 'label' => 'Gudang']);
        $this->driverToken = $this->post('/api/v1/auth/field-login', ['username' => $this->driver->email, 'password' => self::PASSWORD, 'device_id' => self::DEVICE])
            ->assertOk()->json('token');
    }

    private function user(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email, 'is_active' => true]);
        $user->forceFill(['password' => self::PASSWORD])->save();
        LegacyGrants::attach($user, Role::where('code', $role)->firstOrFail());

        return $user->fresh();
    }

    private function req(string $token, string $method, string $uri, array $payload = [], ?string $device = self::DEVICE): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->json($method, '/api/v1'.$uri, $payload, ['Authorization' => 'Bearer '.$token] + ($device !== null ? ['X-Device-Id' => $device] : []));
    }

    public function test_assist_upload_review_and_wipe_on_postgresql(): void
    {
        $this->app['auth']->forgetGuards();
        $issued = $this->postJson('/api/v1/auth/field-assist', [
            'username' => $this->supervisor->email, 'password' => self::PASSWORD, 'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id,
        ])->assertCreated();
        $assist = $issued->json('token');

        $cid = (string) Str::uuid();
        $event = [
            'user_id' => $this->driver->id, 'client_event_id' => strtoupper($cid), 'trip_id' => $this->trip->id, 'plan_version' => $this->trip->plan->version,
            'type' => 'checkin', 'client_at' => now()->subMinutes(5)->toIso8601String(), 'payload' => [],
        ];
        $up = $this->req($assist, 'POST', '/field/assist/upload-queue', ['sentAt' => now()->toIso8601String(), 'events' => [$event]])->assertOk();
        $this->assertSame('accepted', $up->json('results.0.status'));
        $stored = FieldEvent::query()->where('client_event_id', $cid)->firstOrFail();
        $this->assertSame($this->driver->id, $stored->user_id);
        $this->assertSame($issued->json('sessionId'), $stored->assist_session_id);

        // wipe: an unknown id is refused, the stored one (sent in upper case) is found on the uuid column
        $wipe = ['device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id];
        $this->req($assist, 'POST', '/field/assist/wipe-confirmation', $wipe + ['event_count' => 1, 'client_event_ids' => [(string) Str::uuid()]])->assertStatus(409);
        $this->req($assist, 'POST', '/field/assist/wipe-confirmation', $wipe + ['event_count' => 1, 'client_event_ids' => [strtoupper($cid)]])->assertOk();
        $this->assertNotNull(FieldAssistSession::query()->findOrFail($issued->json('sessionId'))->ended_at);

        // the driver's next login: pending list, then the trigger lets the review move once
        $list = $this->req($this->driverToken, 'GET', '/field/event-reviews')->assertOk()->json('reviews');
        $this->assertCount(1, $list);
        $id = $list[0]['reviewId'];
        $this->req($this->driverToken, 'POST', "/field/event-reviews/{$id}/dispute", ['reason' => 'Saya tidak mencatat ini di jalan'])->assertOk()->assertJsonPath('review.status', 'disputed');
        $this->req($this->driverToken, 'POST', "/field/event-reviews/{$id}/confirm")->assertStatus(409);
        $this->assertNotNull(FieldAssistSession::query()->findOrFail($issued->json('sessionId'))->driver_disputed_at);

        // office: read and decide (a Supervisor who did not build the plan or upload it)
        $other = $this->user(Role::SUPERVISOR, 'pg.assist.sv2@example.test');
        $web = TokenIssuer::issueWeb($other)->plainTextToken;
        $this->req($web, 'GET', "/trips/{$this->trip->id}/events", [], null)->assertOk()->assertJsonCount(1, 'events');
        $this->req($web, 'POST', "/trips/{$this->trip->id}/events/{$cid}/review", ['decision' => 'dismiss', 'note' => 'ditinjau, dicatat ulang'], null)
            ->assertOk()->assertJsonPath('review.outcome', 'dismissed');
        $this->req($web, 'POST', "/trips/{$this->trip->id}/events/{$cid}/review", ['decision' => 'confirm'], null)->assertStatus(409);
        $review = FieldEventReview::query()->where('field_event_id', $stored->id)->firstOrFail();
        $this->assertFalse($review->needs_review);
    }

    public function test_the_daily_limit_counts_sessions_per_device_on_postgresql(): void
    {
        foreach (range(1, 3) as $i) {
            $this->app['auth']->forgetGuards();
            $this->postJson('/api/v1/auth/field-assist', [
                'username' => $this->supervisor->email, 'password' => self::PASSWORD, 'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id,
            ])->assertCreated();
        }
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/field-assist', [
            'username' => $this->supervisor->email, 'password' => self::PASSWORD, 'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id,
        ])->assertStatus(409)->assertJsonPath('error.code', 'ASSIST_LIMIT_REACHED');
        $this->assertSame(3, FieldAssistSession::query()->count());
    }
}
