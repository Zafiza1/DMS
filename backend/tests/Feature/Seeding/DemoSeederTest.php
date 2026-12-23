<?php

namespace Tests\Feature\Seeding;

use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_gives_demo_dataset_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Location::where('type', 'warehouse')->count());
        $this->assertSame(8, DistributionRequest::count());
        $this->assertGreaterThanOrEqual(6, DistributionRequest::distinct()->pluck('status')->count());
        $this->assertSame(16, DB::table('request_locations')->count());
    }

    public function test_production_seeds_no_demo_data(): void
    {
        $this->app['env'] = 'production';
        $this->withSuperAdminPassword(fn () => (new DatabaseSeeder)->setContainer($this->app)->run());

        $this->assertSame(0, DistributionRequest::count());
        // Only the company's four loading warehouses (WarehouseSeeder) are reference data.
        $this->assertSame(4, Location::count());
        $this->assertSame(0, Location::whereNull('company')->count());
    }
}
