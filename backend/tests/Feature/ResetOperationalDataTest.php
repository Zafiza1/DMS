<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResetOperationalDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('Needs the table owner on PostgreSQL: ResetOperationalDataPgTest.');
        }
        $this->seed(DmsSeeder::class);
    }

    private function confirm(): string
    {
        return basename(DB::connection()->getDatabaseName());
    }

    public function test_without_the_right_confirmation_nothing_changes(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->artisan('dms:reset-operational-data')->assertSuccessful();
        $this->artisan('dms:reset-operational-data', ['--confirm' => 'other'])->assertFailed();

        $this->assertModelExists($vehicle);
        $this->assertSame(1, Vehicle::count());
    }

    public function test_it_replaces_the_data_with_complete_records(): void
    {
        $login = User::factory()->create();
        $oldVehicle = Vehicle::factory()->create();
        $oldCrew = CrewMember::factory()->create(['user_id' => $login->id]);
        $oldRequest = DistributionRequest::factory()->withCargo(100, 'general', 500)->create();
        $users = User::count();

        $this->artisan('dms:reset-operational-data', ['--confirm' => $this->confirm()])->assertSuccessful();

        $this->assertModelMissing($oldVehicle);
        $this->assertModelMissing($oldCrew);
        $this->assertModelMissing($oldRequest);
        $this->assertSame($users, User::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'operations.data_reset']);
        $this->assertSame([6, 10, 10, 10], [Vehicle::count(), CrewMember::count(), Location::count(), DistributionRequest::count()]);
        $this->assertSame('driver', CrewMember::where('user_id', $login->id)->sole()->role->value);
        $this->assertEqualsCanonicalizing(['draft' => 2, 'validated' => 8], DistributionRequest::toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->all());

        $this->assertComplete(Vehicle::where('ownership', '!=', 'own')->get(), (new Vehicle)->getFillable(), ['updated_by']);
        $this->assertComplete(Vehicle::where('ownership', 'own')->get(), (new Vehicle)->getFillable(), ['updated_by', 'vendor_name', 'contract_no', 'contract_from', 'contract_to']);
        $this->assertComplete(CrewMember::all(), (new CrewMember)->getFillable(), ['user_id', 'photo_path']);
        $this->assertComplete(Location::all(), (new Location)->getFillable());
        $this->assertComplete(DistributionRequest::all(), [
            'request_type_id', 'department_id', 'requester_name', 'requester_contact', 'business_ref_type', 'business_ref_no', 'channel', 'channel_ref',
            'priority', 'needed_by', 'description', 'special_requirements', 'cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2',
        ]);
    }

    /**
     * @param  iterable<Model>  $rows
     * @param  list<string>  $columns
     * @param  list<string>  $except
     */
    private function assertComplete(iterable $rows, array $columns, array $except = []): void
    {
        foreach ($rows as $row) {
            foreach (array_diff($columns, $except) as $column) {
                $this->assertNotNull($row->{$column}, class_basename($row)." {$row->id}: {$column} is empty");
            }
        }
    }
}
