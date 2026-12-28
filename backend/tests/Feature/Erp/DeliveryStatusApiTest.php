<?php

namespace Tests\Feature\Erp;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** The ERP reads how far the delivery of its sales orders is; it can read nothing else and change nothing. */
class DeliveryStatusApiTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    private const URL = '/api/v1/erp/delivery-status';

    private const KEY_URL = '/api/v1/integrations/erp/status-key';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        (new ErpConnection)->forceFill([
            'system' => config('erp.system'), 'base_url' => 'https://erp.example.test/api/v1', 'auth_type' => 'bearer', 'is_active' => false, 'interval_minutes' => 60, 'secret' => 'test-key-123',
        ])->save();
    }

    private function issueKey(): string
    {
        $key = $this->actingAs($this->seededUser('superadmin@dms.local'))->postJson(self::KEY_URL)->assertCreated()->json('data.key');
        $this->app['auth']->forgetGuards();

        return $key;
    }

    /** @return list<array<string, mixed>> */
    private function read(string $key, string $query = ''): array
    {
        return $this->getJson(self::URL.$query, ['Authorization' => "Bearer {$key}"])->assertOk()->json('data');
    }

    private function salesOrder(DistributionRequest $request, string $number): DistributionRequest
    {
        $request->forceFill([
            'source' => 'erp', 'entered_by' => null, 'requester_user_id' => null, 'erp_system' => config('erp.system'), 'erp_doc_type' => 'SO',
            'erp_doc_no' => $number, 'erp_doc_no_display' => $number, 'erp_revision' => 1,
        ])->save();

        return $request;
    }

    private function finishStop(Trip $trip, TripStop $stop, string $result): void
    {
        FieldEvent::query()->forceCreate([
            'user_id' => User::query()->firstOrFail()->id, 'client_event_id' => fake()->uuid(), 'trip_id' => $trip->id, 'stop_id' => $stop->id, 'on_behalf' => false,
            'type' => 'stop.complete', 'plan_version' => 1, 'payload' => ['stop_id' => $stop->id, 'result' => $result], 'payload_hash' => str_repeat('a', 64),
            'status' => FieldEvent::STATUS_ACCEPTED, 'client_at' => now(), 'received_at' => now(), 'clock_skew_ms' => 0, 'late_after_token_expiry' => false,
        ]);
    }

    public function test_only_the_current_key_opens_it_and_the_key_is_shown_once(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $key = $this->issueKey();
        $this->assertSame([], $this->read($key));

        $connection = ErpConnection::query()->sole();
        $this->assertStringNotContainsString($key, json_encode($connection->getAttributes()), 'only a hash is stored');
        $this->assertStringNotContainsString('status_key_hash', $connection->toJson());
        $this->assertDatabaseHas('audit_logs', ['action' => 'erp.status_key.issued']);
        $this->assertStringNotContainsString($key, DB::table('audit_logs')->get()->toJson(), 'the audit log never holds the key');

        $shown = $this->actingAs($this->seededUser('superadmin@dms.local'))->getJson('/api/v1/integrations/erp/connection')->assertOk()->json('data.statusKey');
        $this->assertSame(substr($key, 0, 8), $shown['prefix']);
        $this->assertNotNull($shown['lastUsedAt']);
        $this->assertArrayNotHasKey('key', $shown);
        $this->app['auth']->forgetGuards();

        $second = $this->issueKey();
        $this->getJson(self::URL, ['Authorization' => "Bearer {$key}"])->assertUnauthorized();
        $this->read($second);

        $this->actingAs($this->seededUser('superadmin@dms.local'))->deleteJson(self::KEY_URL)->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->getJson(self::URL, ['Authorization' => "Bearer {$second}"])->assertUnauthorized();
        $this->getJson(self::URL, ['Authorization' => 'Bearer '])->assertUnauthorized();
    }

    public function test_a_user_login_does_not_open_it_and_the_key_opens_nothing_else(): void
    {
        $token = $this->seededUser('superadmin@dms.local')->createToken('t', ['web'])->plainTextToken;
        $this->getJson(self::URL, ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $key = $this->issueKey();
        $this->getJson('/api/v1/requests', ['Authorization' => "Bearer {$key}"])->assertUnauthorized();
        $this->postJson(self::URL, [], ['Authorization' => "Bearer {$key}"])->assertStatus(405);
    }

    public function test_it_lists_the_sales_orders_of_the_erp_only_with_their_stage(): void
    {
        DistributionRequest::factory()->create(['status' => 'validated']);
        foreach (['draft' => 'received', 'in_review' => 'received', 'validated' => 'approved', 'rejected' => 'rejected', 'cancelled' => 'cancelled'] as $status => $stage) {
            $this->salesOrder(DistributionRequest::factory()->create(['status' => $status]), "SO/{$status}");
        }
        $purchase = $this->salesOrder(DistributionRequest::factory()->create(['status' => 'validated']), 'PO/1');
        $purchase->forceFill(['erp_doc_type' => 'PO'])->save();
        $key = $this->issueKey();

        $rows = collect($this->read($key))->pluck('status', 'soNumber')->all();
        ksort($rows);
        $this->assertSame(['SO/cancelled' => 'cancelled', 'SO/draft' => 'received', 'SO/in_review' => 'received', 'SO/rejected' => 'rejected', 'SO/validated' => 'approved'], $rows);

        $row = $this->read($key, '?so_number='.urlencode('SO/validated'));
        $this->assertCount(1, $row);
        $this->assertSame(['soNumber', 'requestNumber', 'status', 'statusLabel', 'neededBy', 'updatedAt', 'deliveries'], array_keys($row[0]), 'no crew, cost or customer data');
        $this->assertSame(['Disetujui', []], [$row[0]['statusLabel'], $row[0]['deliveries']]);

        $page = $this->getJson(self::URL.'?per_page=2&page=3', ['Authorization' => "Bearer {$key}"])->assertOk();
        $page->assertJsonCount(1, 'data')->assertJsonPath('meta', ['page' => 3, 'per_page' => 2, 'total' => 5, 'last_page' => 3]);
        $this->getJson(self::URL.'?updated_since=kemarin-lusa', ['Authorization' => "Bearer {$key}"])->assertUnprocessable();
    }

    public function test_the_stage_follows_the_trip_until_the_goods_are_delivered(): void
    {
        $trip = $this->activeScenario('general')['trip'];
        $this->salesOrder(DistributionRequest::query()->findOrFail($trip->jobs()->firstOrFail()->distribution_request_id), 'SO/1');
        $stop = $trip->stops()->where('role', 'delivery')->firstOrFail();
        $key = $this->issueKey();
        $row = fn (): array => $this->read($key)[0];

        $this->assertSame('scheduled', $row()['status']);
        $this->assertSame([$trip->code, '2026-12-20', 'scheduled'], [$row()['deliveries'][0]['tripNumber'], $row()['deliveries'][0]['date'], $row()['deliveries'][0]['status']]);

        $trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()])->save();
        $this->assertSame('in_transit', $row()['status']);
        $this->assertNotNull($row()['deliveries'][0]['departedAt']);

        $stop->forceFill(['arrived_at' => now()])->save();
        $this->assertSame('arrived', $row()['status']);

        $trip->forceFill(['status' => 'returned', 'actual_return_at' => now()])->save();
        $this->assertSame('unconfirmed', $row()['status'], 'the truck is back, but nobody recorded the result');

        $this->finishStop($trip, $stop, 'delivered');
        $this->assertSame(['delivered', 'Terkirim'], [$row()['status'], $row()['statusLabel']]);
        $this->assertNotNull($row()['deliveries'][0]['completedAt']);
    }

    public function test_a_failed_delivery_is_told_as_such(): void
    {
        $trip = $this->activeScenario('general')['trip'];
        $this->salesOrder(DistributionRequest::query()->findOrFail($trip->jobs()->firstOrFail()->distribution_request_id), 'SO/1');
        $trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()])->save();
        $this->finishStop($trip, $trip->stops()->where('role', 'delivery')->firstOrFail(), 'failed');
        $this->assertSame('failed', $this->read($this->issueKey())[0]['status']);
    }

    public function test_goods_not_on_any_trip_yet_keep_the_order_partly_delivered(): void
    {
        $trip = $this->activeScenario('general')['trip'];
        $request = $this->salesOrder(DistributionRequest::query()->findOrFail($trip->jobs()->firstOrFail()->distribution_request_id), 'SO/1');
        $trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()])->save();
        $this->finishStop($trip, $trip->stops()->where('role', 'delivery')->firstOrFail(), 'delivered');
        $request->items()->update(['qty' => 150]);

        $row = $this->read($this->issueKey())[0];
        $this->assertSame(['partially_delivered', 'delivered'], [$row['status'], $row['deliveries'][0]['status']]);
    }

    public function test_updated_since_also_finds_an_order_whose_trip_moved(): void
    {
        $trip = $this->activeScenario('general')['trip'];
        $this->salesOrder(DistributionRequest::query()->findOrFail($trip->jobs()->firstOrFail()->distribution_request_id), 'SO/1');
        $key = $this->issueKey();
        $this->travel(1)->hours();
        $since = '?updated_since='.urlencode(now()->toIso8601String());
        $this->travel(1)->minutes();
        $this->assertSame([], $this->read($key, $since));

        $this->finishStop($trip, $trip->stops()->where('role', 'delivery')->firstOrFail(), 'delivered');
        $row = $this->read($key, $since);
        $this->assertCount(1, $row);
        $this->assertSame(now()->toIso8601String(), $row[0]['updatedAt']);
    }
}
