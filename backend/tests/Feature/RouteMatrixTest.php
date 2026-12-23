<?php

namespace Tests\Feature;

use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Database\Seeders\WarehouseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Road distances for the planning canvas, the companies' warehouses and the summary of the plan list. */
class RouteMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const POINTS = ['points' => [['lat' => -6.12, 'lng' => 106.9], ['lat' => -6.24, 'lng' => 106.98]]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        Cache::flush();
        Http::preventStrayRequests();
        $this->actingAs(User::where('email', 'supervisor@dms.local')->firstOrFail());
    }

    public function test_without_a_key_nothing_is_sent_and_the_client_estimates(): void
    {
        config(['services.openrouteservice.key' => null]);
        Http::fake();
        $this->postJson('/api/v1/plans/route-matrix', self::POINTS)->assertOk()
            ->assertExactJson(['data' => ['source' => 'estimate', 'km' => null, 'minutes' => null]]);
        Http::assertNothingSent();
    }

    public function test_the_service_gets_coordinates_only_and_the_answer_is_cached(): void
    {
        config(['services.openrouteservice.key' => 'k']);
        Http::fake(['*' => Http::response(['distances' => [[0, 21.4], [22, 0]], 'durations' => [[0, 1800], [1920, 0]]])]);

        foreach ([1, 2] as $_) {
            $this->postJson('/api/v1/plans/route-matrix', self::POINTS)->assertOk()
                ->assertJsonPath('data.source', 'openrouteservice')->assertJsonPath('data.km.0.1', 21.4)->assertJsonPath('data.minutes.1.0', 32);
        }
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/v2/matrix/driving-hgv')
            && $r->data() === ['locations' => [[106.9, -6.12], [106.98, -6.24]], 'metrics' => ['distance', 'duration'], 'units' => 'km']);
    }

    public function test_a_failing_or_incomplete_answer_falls_back_to_the_estimate(): void
    {
        config(['services.openrouteservice.key' => 'k']);
        Http::fakeSequence()->push('', 503)->push(['distances' => [[0, null], [22, 0]], 'durations' => [[0, 1], [1, 0]]]);
        $this->postJson('/api/v1/plans/route-matrix', self::POINTS)->assertOk()->assertJsonPath('data.source', 'estimate');
        Cache::flush();
        $this->postJson('/api/v1/plans/route-matrix', self::POINTS)->assertOk()->assertJsonPath('data.source', 'estimate');
    }

    public function test_points_are_validated(): void
    {
        $this->postJson('/api/v1/plans/route-matrix', ['points' => [['lat' => -96, 'lng' => 1]]])->assertStatus(422);
    }

    public function test_four_company_warehouses_are_seeded_and_seeding_again_keeps_edits(): void
    {
        $this->seed(WarehouseSeeder::class);
        Location::where('code', 'GDG-1')->update(['address' => 'Jl. Contoh 1']);
        $this->seed(WarehouseSeeder::class);

        $rows = collect($this->getJson('/api/v1/locations?type=warehouse&active=1&limit=100')->assertOk()->json('data'));
        $this->assertSame(['Gudang 1', 'Gudang 2', 'Gudang 3', 'Gudang 4'], $rows->where('company', WarehouseSeeder::OWNER)->pluck('name')->sort()->values()->all());
        $this->assertSame('Jl. Contoh 1', $rows->firstWhere('code', 'GDG-1')['address']);
    }

    public function test_the_plan_list_says_what_each_plan_carries(): void
    {
        $trip = Trip::factory()->create(['trip_date' => '2026-12-28']);
        $row = collect($this->getJson('/api/v1/plans')->assertOk()->json('data'))->firstWhere('id', $trip->plan_id);
        $this->assertSame(1, $row['summary']['trips']);
        $this->assertSame('2026-12-28', $row['summary']['firstDate']);
        $this->assertArrayNotHasKey('trips', $row);
    }
}
