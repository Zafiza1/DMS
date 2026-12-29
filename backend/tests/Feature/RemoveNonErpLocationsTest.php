<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use Database\Seeders\WarehouseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** `dms:remove-non-erp-locations`: only what nothing needs goes away. */
class RemoveNonErpLocationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('Needs the table owner on PostgreSQL: RemoveNonErpLocationsPgTest.');
        }
    }

    private function confirm(): string
    {
        return basename(DB::connection()->getDatabaseName());
    }

    private function stop(Location $location, string $status): void
    {
        DistributionRequest::factory()->create(['status' => $status])->locations()->create(['seq' => 90, 'role' => 'dropoff', 'location_name' => $location->name])
            ->forceFill(['location_id' => $location->id])->save();
    }

    public function test_without_the_right_confirmation_it_only_lists(): void
    {
        config(['erp.home_location_code' => null]);
        $location = Location::factory()->create(['erp_partner_code' => null]);

        $this->artisan('dms:remove-non-erp-locations')->expectsOutputToContain('NOT SET HERE')->expectsOutputToContain('Nothing changed')->assertSuccessful();
        $this->artisan('dms:remove-non-erp-locations', ['--confirm' => 'other'])->assertFailed();

        $this->assertModelExists($location);
        $this->assertTrue($location->refresh()->is_active);
    }

    public function test_unused_ones_go_finished_ones_are_deactivated_and_needed_ones_stay(): void
    {
        $make = fn (?string $erp = null): Location => Location::factory()->create(['erp_partner_code' => $erp, 'is_active' => true]);
        [$erp, $unused, $finished, $open, $depot, $home, $loading] = [$make('GUDANG 1'), $make(), $make(), $make(), $make(), $make(), $make()];
        $sample = Location::factory()->create(['code' => 'GDG-9', 'erp_partner_code' => 'ERP-GDG-9']);
        $this->stop($finished, 'closed');
        $this->stop($finished, 'cancelled');
        $this->stop($open, 'closed');
        $this->stop($open, 'rejected');
        Vehicle::factory()->create()->forceFill(['home_depot_id' => $depot->id])->save();
        config(['erp.home_location_code' => $home->code]);
        Trip::factory()->create()->forceFill(['loading_location_id' => $loading->id])->save();

        $this->artisan('dms:remove-non-erp-locations', ['--confirm' => $this->confirm()])
            ->expectsOutputToContain('From the ERP (untouched): 1. Delete: 2. Deactivate: 1. Keep: 4.')->assertSuccessful();

        $this->assertModelMissing($unused);
        $this->assertModelMissing($sample);
        $this->assertFalse($finished->refresh()->is_active);
        foreach ([$erp, $open, $depot, $home, $loading] as $kept) {
            $this->assertTrue($kept->refresh()->is_active);
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.deleted', 'entity_id' => $unused->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'location.deactivated', 'entity_id' => $finished->id]);
    }

    public function test_the_work_of_a_sample_warehouse_moves_to_the_one_of_the_erp(): void
    {
        $gdg = Location::factory()->warehouse()->create(['code' => 'GDG-1', 'name' => 'Gudang 1', 'erp_partner_code' => 'ERP-GDG-1']);
        $erp = Location::factory()->warehouse()->create(['code' => 'GUDANG-1', 'name' => 'GUDANG 1', 'erp_partner_code' => 'GUDANG 1', 'is_active' => true]);
        $this->stop($gdg, 'validated');
        $this->stop($gdg, 'closed');
        $vehicle = Vehicle::factory()->create()->forceFill(['home_depot_id' => $gdg->id]);
        $vehicle->save();
        $trip = Trip::factory()->create()->forceFill(['loading_location_id' => $gdg->id, 'loading_point' => 'Gudang 1']);
        $trip->save();
        $names = fn () => DB::table('request_locations')->where('seq', 90)->join('distribution_requests', 'distribution_requests.id', '=', 'distribution_request_id')->pluck('location_name', 'status')->all();
        $move = ['--move' => 'GDG-1:GUDANG-1'];

        $this->artisan('dms:remove-non-erp-locations', $move)->expectsOutputToContain('Delete: 1.')->assertSuccessful();
        $this->assertModelExists($gdg);
        $this->assertSame($gdg->id, $vehicle->refresh()->home_depot_id);

        $this->artisan('dms:remove-non-erp-locations', ['--move' => 'GUDANG-1:GDG-1', '--confirm' => $this->confirm()])->assertFailed();
        $this->assertModelExists($gdg);

        $this->artisan('dms:remove-non-erp-locations', $move + ['--confirm' => $this->confirm()])->assertSuccessful();
        $this->assertModelMissing($gdg);
        $this->assertSame([$erp->id, $erp->id, 'GUDANG 1'], [$vehicle->refresh()->home_depot_id, $trip->refresh()->loading_location_id, $trip->loading_point]);
        $this->assertEquals(['validated' => 'GUDANG 1', 'closed' => 'Gudang 1'], $names());
        $this->assertSame(2, DB::table('request_locations')->where('location_id', $erp->id)->count());
    }

    public function test_a_release_does_not_bring_replaced_warehouses_back(): void
    {
        Location::factory()->warehouse()->create(['code' => 'GUDANG-1']);
        $this->seed(WarehouseSeeder::class);
        $this->assertSame(['GUDANG-1'], Location::query()->pluck('code')->all());
    }
}
