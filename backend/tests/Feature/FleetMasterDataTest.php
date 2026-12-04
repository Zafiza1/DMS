<?php

namespace Tests\Feature;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Requests\Enums\CargoClass;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Database\Seeders\FleetSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-021: vehicles and crew_members master data (DATABASE-SCHEMA v0.2, APR-0005 D-06/D-07). */
class FleetMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_fleet_seeder_creates_own_rental_and_vendor_vehicles_and_crew(): void
    {
        $this->seed([DmsSeeder::class, FleetSeeder::class]);
        $this->seed(FleetSeeder::class); // idempotent

        $this->assertSame(5, Vehicle::count());
        $this->assertSame(8, CrewMember::count());
        $this->assertEqualsCanonicalizing(
            [VehicleOwnership::Own, VehicleOwnership::Rental, VehicleOwnership::Vendor],
            Vehicle::all()->pluck('ownership')->unique()->values()->all()
        );
        $this->assertSame(VehicleStatus::Maintenance, Vehicle::where('plate_no', 'B 9105 DMS')->value('status'));
    }

    public function test_vehicle_casts_and_cargo_eligibility(): void
    {
        $truck = Vehicle::factory()->gasCertified()->create();
        $box = Vehicle::factory()->create();

        $this->assertTrue($truck->fresh()->canCarry(CargoClass::PressurizedGas));
        $this->assertFalse($box->fresh()->canCarry(CargoClass::PressurizedGas));
        $this->assertTrue($box->fresh()->canCarry(CargoClass::Fragile));
        $this->assertSame(VehicleStatus::Available, $box->fresh()->status);
    }

    public function test_plate_number_is_unique(): void
    {
        Vehicle::factory()->create(['plate_no' => 'B 1 AA']);

        $this->expectException(UniqueConstraintViolationException::class);
        Vehicle::factory()->create(['plate_no' => 'B 1 AA']);
    }

    public function test_external_crew_has_no_user_and_internal_crew_links_one_user(): void
    {
        $external = CrewMember::factory()->helper()->create();
        $user = User::factory()->create();
        $internal = CrewMember::factory()->create(['user_id' => $user->id]);

        $this->assertNull($external->user_id);
        $this->assertSame(CrewRole::Helper, $external->fresh()->role);
        $this->assertTrue($internal->user->is($user));

        $this->expectException(UniqueConstraintViolationException::class);
        CrewMember::factory()->create(['user_id' => $user->id]);
    }
}
