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
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_database_rejects_unknown_vehicle_status(): void
    {
        $this->expectException(QueryException::class);
        DB::table('vehicles')->insert([
            'id' => (string) str()->uuid(), 'plate_no' => 'B 2 BB', 'type' => 'pickup',
            'capacity_weight_kg' => 500, 'eligible_cargo' => '["general"]', 'status' => 'flying',
        ]);
    }

    public function test_database_rejects_unknown_crew_role(): void
    {
        $this->expectException(QueryException::class);
        DB::table('crew_members')->insert(['id' => (string) str()->uuid(), 'name' => 'X', 'role' => 'pilot']);
    }

    public function test_json_columns_round_trip(): void
    {
        $vehicle = Vehicle::factory()->create([
            'capacity_dims' => ['length_m' => 4.2, 'width_m' => 2.0, 'height_m' => 2.1],
            'equipment' => ['tailgate', 'strap'],
        ])->fresh();

        $this->assertSame(4.2, $vehicle->capacity_dims['length_m']);
        $this->assertSame(['tailgate', 'strap'], $vehicle->equipment);
    }

    public function test_a_user_linked_to_crew_cannot_be_deleted(): void
    {
        // T-046 (021): attribution FKs are RESTRICT, users are deactivated and never deleted (was: crew kept as external).
        $user = User::factory()->create();
        $crew = CrewMember::factory()->create(['user_id' => $user->id]);

        try {
            DB::transaction(fn () => $user->delete());
            $this->fail('deleting a user that a crew member links to must be refused');
        } catch (QueryException) {
            $this->assertSame($user->id, $crew->fresh()->user_id);
        }
        $this->assertFalse(CrewMember::factory()->create(['is_active' => false])->fresh()->is_active);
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
