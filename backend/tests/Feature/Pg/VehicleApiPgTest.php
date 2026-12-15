<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Locations\Models\Location;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-064: the vehicle API on PostgreSQL (uuid route params, list filters, CHECK parity, downtime flow). */
#[Group('pgsql')]
class VehicleApiPgTest extends PgTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $role): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs(User::where('email', "{$role}@dms.local")->firstOrFail());
    }

    public function test_non_uuid_vehicle_ids_are_404_not_500(): void
    {
        foreach (['not-a-uuid', '123'] as $bad) {
            $this->as('manager')->getJson("/api/v1/vehicles/{$bad}")->assertNotFound();
            $this->as('supervisor')->patchJson("/api/v1/vehicles/{$bad}", ['brand' => 'x'])->assertNotFound();
            $this->as('supervisor')->postJson("/api/v1/vehicles/{$bad}/downtime/clear", ['note' => 'long enough note'])->assertNotFound();
        }
    }

    public function test_create_filter_and_validation_parity(): void
    {
        $depot = Location::factory()->warehouse()->create();
        $payload = ['plate_no' => 'B 9999 PGX', 'type' => 'box', 'ownership' => 'own', 'capacity_weight_kg' => 1000, 'eligible_cargo' => ['general'],
            'brand' => 'Hino', 'year' => 2020, 'odometer_km' => 5, 'home_depot_id' => $depot->id, 'stnk_expires_on' => now()->subDay()->toDateString()];

        $this->as('supervisor')->postJson('/api/v1/vehicles', $payload)->assertCreated();
        $this->as('supervisor')->postJson('/api/v1/vehicles', ['plate_no' => 'B 9998 PGX', 'year' => 1900] + $payload)->assertUnprocessable();
        $this->as('supervisor')->postJson('/api/v1/vehicles', ['plate_no' => 'B 9997 PGX', 'home_depot_id' => 'zzz'] + $payload)->assertUnprocessable();

        foreach (['documentStatus=expired', "depotId={$depot->id}", 'q=hin', 'readiness=not_ready'] as $query) {
            $this->as('manager')->getJson("/api/v1/vehicles?{$query}")->assertOk()->assertJsonCount(1, 'data');
        }
        $this->as('manager')->getJson('/api/v1/vehicles?readiness=ready')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_downtime_create_clear_and_the_db_checks(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('supervisor')->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'downtime', 'note' => 'Rem'])->assertOk();
        $this->as('supervisor')->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'available'])->assertStatus(409);
        $this->as('supervisor')->postJson("/api/v1/vehicles/{$vehicle->id}/downtime/clear", ['note' => 'short'])->assertStatus(422);
        $this->as('supervisor')->postJson("/api/v1/vehicles/{$vehicle->id}/downtime/clear", ['note' => 'Rem sudah diganti'])->assertOk();
        $this->assertSame(0, VehicleBlock::where('vehicle_id', $vehicle->id)->active()->count());

        // The API refuses what the CHECKs would; prove the CHECKs exist too (savepoint keeps the transaction usable).
        $this->expectException(QueryException::class);
        DB::transaction(fn () => DB::table('vehicle_blocks')->insert([
            'id' => (string) Str::uuid(), 'vehicle_id' => $vehicle->id, 'block_type' => 'downtime', 'starts_at' => '2026-12-02', 'ends_at' => '2026-12-01',
            'reason' => 'x', 'origin' => 'manual', 'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
