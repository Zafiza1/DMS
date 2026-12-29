<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleAttachment;
use App\Domain\Fleet\Models\VehicleBlock;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/** T-040: migration 011 data step (open blocks for maintenance/downtime vehicles), partial index and rollback, both engines. */
#[Group('pg-owner')]
class VehicleBlockMigrationTest extends TestCase
{
    use RefreshDatabase;

    /** Unique per test: random plates collided (vehicles_plate_no_unique) now and then. */
    private int $plateSeq = 0;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_110000_011_add_vehicle_detail_and_blocks.php');
    }

    public function test_opens_block_once(): void
    {
        $maintenance = Vehicle::factory()->create(['status' => 'maintenance']);
        $downtime = Vehicle::factory()->create(['status' => 'downtime']);
        $available = Vehicle::factory()->create(['status' => 'available']);
        $assigned = Vehicle::factory()->create(['status' => 'assigned']);
        $retired = Vehicle::factory()->create(['status' => 'retired']);

        $this->assertSame(2, $this->migration()->backfillBlocks());

        $this->assertSame(2, VehicleBlock::count());
        foreach ([[$maintenance, 'maintenance'], [$downtime, 'downtime']] as [$vehicle, $type]) {
            $blocks = VehicleBlock::where('vehicle_id', $vehicle->id)->get();
            $this->assertCount(1, $blocks, "{$type} vehicle gets exactly one block");
            $block = $blocks->first();
            $this->assertSame($type, $block->block_type->value);
            $this->assertSame('migration', $block->origin->value);
            $this->assertNull($block->ends_at, 'open-ended');
            $this->assertNull($block->cleared_at);
            $this->assertNull($block->created_by);
            $this->assertNull($block->trip_checklist_id);
            $this->assertEqualsWithDelta(now()->timestamp, $block->starts_at->timestamp, 5);
            $this->assertSame($type, $vehicle->fresh()->status->value, 'the global status is not changed');
        }
        foreach ([$available, $assigned, $retired] as $vehicle) {
            $this->assertSame(0, VehicleBlock::where('vehicle_id', $vehicle->id)->count());
        }
    }

    public function test_rerun_is_noop(): void
    {
        $vehicle = Vehicle::factory()->create(['status' => 'maintenance']);
        $migration = $this->migration();

        $this->assertSame(1, $migration->backfillBlocks());
        $before = DB::table('vehicle_blocks')->orderBy('id')->get()->all();

        $this->assertSame(0, $migration->backfillBlocks());
        $this->assertSame(0, $migration->backfillBlocks());
        $this->assertEquals($before, DB::table('vehicle_blocks')->orderBy('id')->get()->all(), 'rows unchanged');

        // A Supervisor cleared it: still maintenance in the legacy status, but the data step must not reopen it.
        DB::table('vehicle_blocks')->where('vehicle_id', $vehicle->id)->update(['cleared_at' => now(), 'clear_note' => 'Back in service']);
        $this->assertSame(0, $migration->backfillBlocks());
        $this->assertSame(1, VehicleBlock::where('vehicle_id', $vehicle->id)->count());
    }

    public function test_vehicle_with_an_open_manual_block_gets_none(): void
    {
        $vehicle = Vehicle::factory()->create(['status' => 'downtime']);
        VehicleBlock::factory()->downtime()->create(['vehicle_id' => $vehicle->id]);

        $this->assertSame(0, $this->migration()->backfillBlocks());
        $this->assertSame(1, VehicleBlock::where('vehicle_id', $vehicle->id)->count());
    }

    public function test_up_runs_the_data_step_on_existing_vehicles(): void
    {
        // Real upgrade path: take the 011 schema away, keep a maintenance vehicle, run up().
        $migration = $this->migration();
        $migration->down();
        $id = (string) Str::uuid();
        DB::table('vehicles')->insert([
            'id' => $id, 'plate_no' => 'B 1 UP', 'type' => 'box_truck', 'ownership' => 'own', 'capacity_weight_kg' => 1000,
            'eligible_cargo' => json_encode(['general']), 'status' => 'maintenance', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();

        $block = DB::table('vehicle_blocks')->where('vehicle_id', $id)->get();
        $this->assertCount(1, $block);
        $this->assertSame('migration', $block->first()->origin);
        $this->assertSame('maintenance', $block->first()->block_type);
    }

    /**
     * Backlog name kept for traceability (T-040 `::partial_index_enforced`). The index is non-unique, so "enforced"
     * means: it exists with the `WHERE cleared_at IS NULL` predicate and the planner uses it for the active-set lookup.
     */
    public function test_partial_index_enforced(): void
    {
        $sql = DB::getDriverName() === 'pgsql'
            ? DB::selectOne("select indexdef as sql from pg_indexes where indexname = 'idx_vb_active_vehicle'")?->sql
            : DB::selectOne("select sql from sqlite_master where type = 'index' and name = 'idx_vb_active_vehicle'")?->sql;
        $this->assertNotNull($sql, 'partial index exists');
        $this->assertMatchesRegularExpression('/WHERE\s+\(?"?cleared_at"?\s+IS NULL\)?/i', $sql);

        // The planner uses it for the active-set lookup (SQLite; the PostgreSQL planner is asserted in the pgsql group).
        if (DB::getDriverName() === 'sqlite') {
            $plan = collect(DB::select('EXPLAIN QUERY PLAN select * from vehicle_blocks where vehicle_id = ? and cleared_at is null', [(string) Str::uuid()]))
                ->pluck('detail')->implode(' | ');
            $this->assertStringContainsString('idx_vb_active_vehicle', $plan);
        }

        // Both indexes of DB section 5.2 exist.
        $columns = collect(Schema::getIndexes('vehicle_blocks'))->map(fn ($i) => implode(',', $i['columns']))->all();
        $this->assertContains('vehicle_id,starts_at', $columns);
    }

    public function test_down_restores_schema(): void
    {
        $vehicleColumns = Schema::getColumnListing('vehicles');
        $crewColumns = Schema::getColumnListing('crew_members');
        $this->assertContains('home_depot_id', $vehicleColumns);
        $this->assertContains('id_number', $crewColumns);

        $migration = $this->migration();
        $migration->down();

        foreach (['vehicle_blocks', 'vehicle_attachments', 'crew_leaves', 'trip_readiness_warnings', 'shifts', 'app_settings'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} dropped");
        }
        $this->assertEqualsCanonicalizing(
            ['id', 'plate_no', 'type', 'ownership', 'capacity_weight_kg', 'capacity_volume_m3', 'capacity_dims', 'capacity_deck_area_m2', 'equipment', 'eligible_cargo', 'status', 'km_per_liter', 'created_at', 'updated_at'],
            Schema::getColumnListing('vehicles') // 028 and 033 keep their column: only 011 is rolled back here
        );
        $this->assertEqualsCanonicalizing(
            ['id', 'employee_id', 'user_id', 'name', 'role', 'phone', 'license_no', 'is_active', 'created_at', 'updated_at'], // 041 keeps its column
            Schema::getColumnListing('crew_members')
        );
        $this->assertSame([], collect(Schema::getIndexes('vehicles'))->filter(fn ($i) => array_intersect($i['columns'], ['stnk_expires_on', 'kir_expires_on', 'insurance_expires_on']))->all());
        // The old tables still work.
        Vehicle::factory()->create();

        // up again restores everything (up/down/up).
        $migration->up();
        $this->assertEqualsCanonicalizing($vehicleColumns, Schema::getColumnListing('vehicles'));
        $this->assertEqualsCanonicalizing($crewColumns, Schema::getColumnListing('crew_members'));
        $this->assertSame(3, DB::table('shifts')->count());
    }

    public function test_down_refuses_when_a_later_table_references_a_new_table(): void
    {
        $block = VehicleBlock::factory()->create(['origin' => 'migration']); // only migration blocks: the data guard lets down() reach the FK check
        Schema::create('t040_refs', function ($table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('block_id')->nullable()->constrained('vehicle_blocks');
        });
        DB::table('t040_refs')->insert(['id' => (string) Str::uuid(), 'block_id' => $block->id]);

        try {
            $this->migration()->down();
            $this->fail('down() must refuse while a table references vehicle_blocks');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('t040_refs', $e->getMessage());
        } finally {
            Schema::drop('t040_refs');
        }
        $this->assertTrue(Schema::hasTable('vehicle_blocks'));
        $this->assertSame(1, VehicleBlock::count());

    }

    public function test_down_refuses_when_operational_data_exists(): void
    {
        $cases = [
            'manual block' => [fn () => VehicleBlock::factory()->create(['origin' => 'manual']), 'vehicle_blocks'],
            'checklist block' => [fn () => VehicleBlock::factory()->downtime()->create(['origin' => 'checklist']), 'vehicle_blocks'],
            'crew leave' => [fn () => CrewLeave::factory()->create(), 'crew_leaves'],
            'vehicle attachment' => [fn () => VehicleAttachment::factory()->create(), 'vehicle_attachments'],
            'readiness warning' => [fn () => TripReadinessWarning::factory()->create(), 'trip_readiness_warnings'],
        ];
        $tables = ['vehicle_blocks', 'vehicle_attachments', 'crew_leaves', 'trip_readiness_warnings', 'shifts', 'app_settings'];

        foreach ($cases as $label => [$makeRow, $table]) {
            $makeRow();
            $before = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();

            try {
                $this->migration()->down();
                $this->fail("down() must refuse while a {$label} exists");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($table, $e->getMessage(), $label);
            }

            $after = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
            $this->assertSame($before, $after, "{$label}: nothing was changed");
            $this->assertTrue(Schema::hasColumn('vehicles', 'home_depot_id'), "{$label}: columns untouched");
            $this->assertTrue(Schema::hasColumn('crew_members', 'id_number'));

            foreach (['vehicle_attachments', 'trip_readiness_warnings', 'crew_leaves', 'vehicle_blocks'] as $t) {
                DB::table($t)->delete();
            }
        }
    }

    public function test_down_drops_migration_blocks_and_seeds_when_no_operational_data_exists(): void
    {
        Vehicle::factory()->create(['status' => 'maintenance']);
        $this->migration()->backfillBlocks();
        $this->assertSame(1, VehicleBlock::where('origin', 'migration')->count());

        $this->migration()->down();

        $this->assertFalse(Schema::hasTable('vehicle_blocks'));
        $this->assertFalse(Schema::hasColumn('vehicles', 'home_depot_id'));
        $this->assertFalse(Schema::hasColumn('vehicles', 'updated_by'));
    }

    public function test_the_vehicle_checks_and_foreign_keys_survive_down_and_up(): void
    {
        $row = fn (array $o = []) => array_merge([
            'id' => (string) Str::uuid(), 'plate_no' => 'B '.(1000 + ++$this->plateSeq).' CHK', 'type' => 'box_truck', 'ownership' => 'own',
            'capacity_weight_kg' => 1, 'eligible_cargo' => '[]', 'status' => 'available', 'created_at' => now(), 'updated_at' => now(),
        ], $o);
        $refused = function (array $override, string $needle) use ($row) {
            try {
                DB::transaction(fn () => DB::table('vehicles')->insert($row($override)));
                $this->fail('insert should have been refused: '.json_encode($override));
            } catch (QueryException $e) {
                $this->assertStringContainsStringIgnoringCase($needle, $e->getMessage());
            }
        };

        // Dropping the FK columns must not rebuild vehicles without its enum CHECKs (SQLite).
        $this->migration()->down();
        $refused(['status' => 'flying'], 'check constraint');
        $refused(['ownership' => 'stolen'], 'check constraint');

        // After up(), both the CHECKs and the new FKs are enforced.
        $this->migration()->up();
        $refused(['status' => 'flying'], 'check constraint');
        $refused(['home_depot_id' => (string) Str::uuid()], 'foreign key constraint');
        $refused(['updated_by' => (string) Str::uuid()], 'foreign key constraint');
    }
}
