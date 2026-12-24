<?php

namespace Tests\Feature;

use App\Domain\Locations\Enums\LocationSource;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\DataMigrationLog;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/** T-039: migration 010, `locations` and `data_migration_log` (DATABASE-SCHEMA sections 4 and 13), both engines. */
#[Group('pg-owner')]
class LocationsSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function stopsMigration(): object
    {
        return require database_path('migrations/2026_12_05_130000_013_locations_from_request_stops.php');
    }

    private function fleetDetail(): object
    {
        return require database_path('migrations/2026_12_05_110000_011_add_vehicle_detail_and_blocks.php');
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_100000_010_create_locations_and_data_migration_log.php');
    }

    private function loadingLines(): object
    {
        return require database_path('migrations/2026_12_05_350000_035_create_trip_loading_lines.php');
    }

    private function tripLoading(): object
    {
        return require database_path('migrations/2026_12_05_320000_032_add_trip_loading_point.php');
    }

    public function test_factory_creates_a_valid_location_with_casts(): void
    {
        $location = Location::factory()->withCoordinates()->create()->fresh();

        $this->assertSame(LocationType::Customer, $location->type);
        $this->assertSame(LocationSource::Master, $location->source);
        $this->assertTrue($location->is_active);
        $this->assertNull($location->migration_key);
        $this->assertNull($location->erp_partner_code);
        $this->assertEquals(-6.2088, (float) $location->latitude);
    }

    public function test_code_is_unique(): void
    {
        Location::factory()->create(['code' => 'LOC-000001']);

        $this->expectException(UniqueConstraintViolationException::class);
        Location::factory()->create(['code' => 'LOC-000001']);
    }

    public function test_erp_partner_code_is_unique_when_set_and_many_nulls_are_allowed(): void
    {
        Location::factory()->count(3)->create(['erp_partner_code' => null]);
        $this->assertSame(3, Location::whereNull('erp_partner_code')->count());

        Location::factory()->create(['erp_partner_code' => 'C-100']);
        $this->expectException(UniqueConstraintViolationException::class);
        Location::factory()->create(['erp_partner_code' => 'C-100']);
    }

    public function test_migration_key_is_unique_when_set_and_many_nulls_are_allowed(): void
    {
        Location::factory()->count(2)->create();
        $key = hash('sha256', 'pt maju|jl. a no 1');
        DB::table('locations')->insert([
            'id' => (string) Str::uuid(), 'code' => 'LOC-M-000001', 'name' => 'x', 'type' => 'other', 'address' => 'a',
            'source' => 'migration', 'is_active' => true, 'migration_key' => $key, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('locations')->insert([
            'id' => (string) Str::uuid(), 'code' => 'LOC-M-000002', 'name' => 'y', 'type' => 'other', 'address' => 'b',
            'source' => 'migration', 'is_active' => true, 'migration_key' => $key, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_type_and_source_are_restricted_to_their_value_sets(): void
    {
        foreach ([['type', 'bogus'], ['source', 'bogus']] as [$column, $value]) {
            try {
                DB::transaction(fn () => DB::table('locations')->insert([
                    'id' => (string) Str::uuid(), 'code' => 'LOC-'.$column, 'name' => 'x', 'type' => 'other', 'address' => 'a',
                    'source' => 'master', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                    $column => $value,
                ]));
                $this->fail("$column accepted an invalid value");
            } catch (QueryException $e) {
                $this->assertNotInstanceOf(UniqueConstraintViolationException::class, $e);
            }
        }
    }

    public function test_created_by_is_restricted_and_created_via_request_nulls_out(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys, 'FK enforcement must be on');
        }

        $user = User::factory()->create();
        $request = DistributionRequest::factory()->create();
        $location = Location::factory()->create(['created_by' => $user->id, 'updated_by' => $user->id, 'created_via_request_id' => $request->id]);

        // RESTRICT: a user who created a location cannot be deleted.
        try {
            DB::transaction(fn () => DB::table('users')->where('id', $user->id)->delete());
            $this->fail('deleting the creating user must be refused');
        } catch (QueryException $e) {
            $this->assertNotInstanceOf(UniqueConstraintViolationException::class, $e);
        }
        $this->assertSame(1, DB::table('users')->where('id', $user->id)->count());

        // SET NULL: deleting the originating request keeps the location.
        DB::table('distribution_requests')->where('id', $request->id)->delete();
        $this->assertNull($location->fresh()->created_via_request_id);
        $this->assertSame($user->id, $location->fresh()->creator->id);
    }

    public function test_database_defaults_and_not_null_address(): void
    {
        $id = (string) Str::uuid();
        DB::table('locations')->insert(['id' => $id, 'code' => 'LOC-DEF', 'name' => 'x', 'type' => 'other', 'address' => 'a', 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table('locations')->where('id', $id)->first();
        $this->assertSame('master', $row->source);
        $this->assertEquals(1, $row->is_active);

        try {
            DB::transaction(fn () => DB::table('locations')->insert(['id' => (string) Str::uuid(), 'code' => 'LOC-NOADDR', 'name' => 'x', 'type' => 'other', 'created_at' => now(), 'updated_at' => now()]));
            $this->fail('address is NOT NULL');
        } catch (QueryException $e) {
            $this->assertNotInstanceOf(UniqueConstraintViolationException::class, $e);
        }
    }

    public function test_region_and_active_type_indexes_exist(): void
    {
        $columns = collect(Schema::getIndexes('locations'))->map(fn ($i) => implode(',', $i['columns']))->all();
        $this->assertContains('region', $columns);
        $this->assertContains('is_active,type', $columns);
    }

    public function test_data_migration_log_key_is_unique_per_entity_and_field(): void
    {
        $entity = (string) Str::uuid();
        DataMigrationLog::factory()->create(['entity_id' => $entity, 'field' => 'location_id']);

        // Other field, other migration or other entity are different keys.
        DataMigrationLog::factory()->create(['entity_id' => $entity, 'field' => 'other_field']);
        DataMigrationLog::factory()->create(['entity_id' => $entity, 'field' => 'location_id', 'migration' => '015_request_data_migration']);
        DataMigrationLog::factory()->create(['field' => 'location_id']);
        // entity_type is part of the key: varying it alone is allowed.
        DataMigrationLog::factory()->create(['entity_id' => $entity, 'field' => 'location_id', 'entity_type' => 'other_entity']);

        $this->expectException(UniqueConstraintViolationException::class);
        DataMigrationLog::factory()->create(['entity_id' => $entity, 'field' => 'location_id']);
    }

    public function test_data_migration_log_stores_json_and_defaults_migrated_at(): void
    {
        $id = (string) Str::uuid();
        DB::table('data_migration_log')->insert([
            'id' => $id, 'migration' => '015_request_data_migration', 'entity_type' => 'distribution_request',
            'entity_id' => (string) Str::uuid(), 'field' => 'priority',
            'old_value' => json_encode(['priority' => 'normal']), 'new_value' => json_encode(['priority' => 'urgent']),
        ]);
        $log = DataMigrationLog::findOrFail($id);

        $this->assertSame(['priority' => 'normal'], $log->old_value);
        $this->assertSame(['priority' => 'urgent'], $log->new_value);
        $this->assertNotNull($log->migrated_at);
        $this->assertNull($log->rolled_back_at);
    }

    public function test_up_down_up_round_trip(): void
    {
        $migration = $this->migration();

        $this->loadingLines()->down(); // 035 references locations
        $this->tripLoading()->down(); // 032 references locations (loading_location_id)
        $this->stopsMigration()->down(); // 013 added request_locations.location_id: roll back in reverse order
        $this->fleetDetail()->down(); // 011 references locations (home_depot_id)
        $migration->down();
        $this->assertFalse(Schema::hasTable('locations'));
        $this->assertFalse(Schema::hasTable('data_migration_log'));

        $migration->up();
        $this->fleetDetail()->up();
        $this->stopsMigration()->up();
        $this->tripLoading()->up();
        $this->loadingLines()->up();
        $this->assertTrue(Schema::hasTable('locations'));
        $this->assertTrue(Schema::hasTable('data_migration_log'));
        $this->assertTrue(Schema::hasColumns('locations', ['code', 'erp_partner_code', 'migration_key', 'created_via_request_id']));
        Location::factory()->create();
    }

    public function test_down_refuses_when_referenced(): void
    {
        $location = Location::factory()->create();
        Schema::create('t039_refs', function ($table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('location_id')->nullable()->constrained('locations');
        });
        DB::table('t039_refs')->insert(['id' => (string) Str::uuid(), 'location_id' => $location->id]);

        try {
            $this->migration()->down();
            $this->fail('down() must refuse while a table references locations');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('013 rollback', $e->getMessage());
        } finally {
            Schema::drop('t039_refs');
        }
        $this->assertTrue(Schema::hasTable('locations'));
        $this->assertSame(1, Location::count());
    }

    public function test_down_refuses_when_the_log_has_rows_not_rolled_back(): void
    {
        DataMigrationLog::factory()->create();

        try {
            $this->migration()->down();
            $this->fail('down() must refuse while the data migration log is live');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('data_migration_log', $e->getMessage());
        }
        $this->assertTrue(Schema::hasTable('data_migration_log'));

        DB::table('data_migration_log')->update(['rolled_back_at' => now()]);
        $this->loadingLines()->down(); // 035 references locations
        $this->tripLoading()->down(); // 032 references locations (loading_location_id)
        $this->stopsMigration()->down(); // 013 added request_locations.location_id: roll back in reverse order
        $this->fleetDetail()->down(); // 011 references locations (home_depot_id)
        $this->migration()->down();
        $this->assertFalse(Schema::hasTable('locations'));
        $this->migration()->up(); // leave the schema as found
        $this->fleetDetail()->up();
        $this->stopsMigration()->up();
        $this->tripLoading()->up();
        $this->loadingLines()->up();
    }
}
