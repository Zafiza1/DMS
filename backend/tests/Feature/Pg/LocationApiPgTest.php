<?php

namespace Tests\Feature\Pg;

use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Services\LocationKey;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-055: PostgreSQL-only behaviour of the locations API (route params, case folding, ordering, CHECK parity). */
#[Group('pgsql')]
class LocationApiPgTest extends PgTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_non_uuid_route_params_are_404_not_500(): void
    {
        // SQLSTATE 22P02 (invalid uuid text) must never reach the client as a 500.
        foreach (['not-a-uuid', '123', 'migrate-from-requests-x', str_repeat('a', 80)] as $bad) {
            $this->as('superadmin@dms.local')->getJson("/api/v1/locations/{$bad}")->assertNotFound();
            $this->as('supervisor@dms.local')->patchJson("/api/v1/locations/{$bad}", ['city' => 'x'])->assertNotFound();
            $this->as('distadmin@dms.local')->postJson("/api/v1/requests/{$bad}/locations", ['name' => 'x'])->assertNotFound();
        }
        $this->as('superadmin@dms.local')->deleteJson('/api/v1/locations/'.Str::uuid())->assertStatus(405);
    }

    public function test_search_is_case_insensitive_literal_and_ordered(): void
    {
        Location::factory()->create(['code' => 'LOC-P1', 'name' => 'ÉCOLE Gudang', 'address' => 'Jl. A', 'city' => 'Jakarta']);
        Location::factory()->create(['code' => 'LOC-P2', 'name' => '50% Diskon_Toko', 'address' => 'Jl. B', 'city' => 'Bandung']);
        Location::factory()->create(['code' => 'LOC-P3', 'name' => 'Zeta', 'address' => 'Jl. C', 'city' => 'JAKARTA']);
        $codes = fn (string $q) => collect($this->as('manager@dms.local')->getJson('/api/v1/locations'.$q)->assertOk()->json('data'))->pluck('code')->sort()->values()->all();

        $this->assertSame(['LOC-P1', 'LOC-P3'], $codes('?q=jakarta'));          // lower() on both sides: JAKARTA matches
        $this->assertSame(['LOC-P3'], $codes('?q=zeta&city=jakarta'));
        $this->assertSame(['LOC-P2'], $codes('?q='.urlencode('50%')));          // wildcards are literal
        $this->assertSame(['LOC-P2'], $codes('?q='.urlencode('n_t')));
        $this->assertSame([], $codes('?q='.urlencode('50_')));
        $this->assertSame(['LOC-P1', 'LOC-P3'], $codes('?city=JAKARTA'));
        $this->assertSame(['LOC-P1', 'LOC-P2', 'LOC-P3'], $codes('?limit=10'));
    }

    public function test_cursor_pages_cover_every_row_once(): void
    {
        Location::factory()->count(9)->sequence(fn ($s) => ['name' => 'Same name'])->create(); // equal names: the id tiebreaker decides
        $seen = [];
        $cursor = null;
        do {
            $page = $this->as('manager@dms.local')->getJson('/api/v1/locations?limit=4'.($cursor ? "&cursor={$cursor}" : ''))->assertOk();
            $seen = array_merge($seen, array_column($page->json('data'), 'id'));
            $cursor = $page->json('meta.next_cursor');
        } while ($cursor !== null);
        $this->assertCount(9, array_unique($seen));
        $this->assertCount(9, $seen);
    }

    public function test_coordinate_range_is_checked_by_the_api_before_the_check_constraint(): void
    {
        $this->as('supervisor@dms.local')->postJson('/api/v1/locations', [
            'code' => 'PG-1', 'name' => 'x', 'type' => 'other', 'address' => 'a', 'city' => 'c', 'region' => 'r', 'latitude' => 91,
        ])->assertUnprocessable()->assertJsonValidationErrors('latitude'); // 422, not a 23514 from locations_latitude_range
        $this->as('supervisor@dms.local')->postJson('/api/v1/locations', [
            'code' => 'PG-2', 'name' => 'x', 'type' => 'other', 'address' => 'a', 'city' => 'c', 'region' => 'r', 'latitude' => 90, 'longitude' => 180,
        ])->assertCreated();
    }

    public function test_duplicate_race_on_code_is_a_422_not_a_500(): void
    {
        // The unique index decides; a unique violation on `code` maps to LOCATION_CODE_TAKEN (no pre-check involved).
        $this->as('supervisor@dms.local')->postJson('/api/v1/locations', [
            'code' => 'PG-DUP', 'name' => 'Satu', 'type' => 'other', 'address' => 'a', 'city' => 'c', 'region' => 'r',
        ])->assertCreated();
        $this->as('supervisor@dms.local')->postJson('/api/v1/locations', [
            'code' => 'PG-DUP', 'name' => 'Dua', 'type' => 'other', 'address' => 'b', 'city' => 'c', 'region' => 'r',
        ])->assertUnprocessable()->assertJsonPath('error.code', 'LOCATION_CODE_TAKEN');
    }

    public function test_migrate_tool_idempotent_on_postgres(): void
    {
        $request = DistributionRequest::factory()->create();
        foreach ([['PT Maju', 'Jl. A 1'], ['pt  maju', 'JL. A 1'], ['Toko B', null]] as $i => [$name, $address]) {
            DB::table('request_locations')->insert([
                'id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'seq' => $i + 1, 'role' => 'pickup',
                'location_name' => $name, 'address' => $address, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $before = Location::count();
        $existingKeys = DB::table('locations')->whereNotNull('migration_key')->count();
        $this->as('superadmin@dms.local')->postJson('/api/v1/locations/migrate-from-requests')->assertOk()->assertJsonPath('data.created', 2);
        $this->as('superadmin@dms.local')->postJson('/api/v1/locations/migrate-from-requests')->assertOk()->assertJsonPath('data.created', 0);
        $this->assertSame($before + 2, Location::count());
        $this->assertSame($existingKeys + 2, DB::table('locations')->whereNotNull('migration_key')->count());
        $this->assertTrue(Location::where('migration_key', LocationKey::for('PT Maju', 'Jl. A 1'))->exists());
    }

    public function test_unique_code_race_reaches_the_index_and_answers_422(): void
    {
        // A global scope hides the row from the service's pre-check, as a concurrent insert between check and
        // write would; the unique index and the UniqueConstraintViolationException catch must decide.
        Location::factory()->create(['code' => 'RACE-1']);
        Location::addGlobalScope('hide-race', fn ($q) => $q->where('code', '<>', 'RACE-1'));
        try {
            $this->as('supervisor@dms.local')->postJson('/api/v1/locations', [
                'code' => 'RACE-1', 'name' => 'Race', 'type' => 'other', 'address' => 'a', 'city' => 'c', 'region' => 'r',
            ])->assertUnprocessable()->assertJsonPath('error.code', 'LOCATION_CODE_TAKEN');
        } finally {
            Location::clearBootedModels();
        }
        $this->assertSame(1, DB::table('locations')->where('code', 'RACE-1')->count());
    }

    public function test_non_ascii_search_folds_case(): void
    {
        Location::factory()->create(['code' => 'LOC-U1', 'name' => 'ÉCOLE Gudang']);
        $found = fn (string $q) => array_column($this->as('manager@dms.local')->getJson('/api/v1/locations?q='.urlencode($q))->assertOk()->json('data'), 'code');
        $this->assertSame(['LOC-U1'], $found('école'));
        $this->assertSame(['LOC-U1'], $found('ÉCOLE'));
    }
}
