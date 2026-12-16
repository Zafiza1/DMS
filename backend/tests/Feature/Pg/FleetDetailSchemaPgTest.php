<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-040: PostgreSQL-only parts of migrations 011 and 012 (row CHECKs, column types, partial indexes, planner, data steps). */
#[Group('pgsql')]
#[Group('pg-owner')]
class FleetDetailSchemaPgTest extends PgTestCase
{
    use DatabaseTransactions;

    /** Unique per test: random plates collided (vehicles_plate_no_unique) now and then. */
    private int $plateSeq = 0;

    /** Runs one statement in a savepoint and asserts the SQLSTATE (23514 check, 23505 unique, 23503 fk). */
    private function assertRejected(callable $statement, string $sqlState, string $why): void
    {
        try {
            DB::transaction($statement);
            $this->fail("expected {$sqlState}: {$why}");
        } catch (QueryException $e) {
            $this->assertSame($sqlState, $e->errorInfo[0] ?? null, "{$why}: ".$e->getMessage());
        }
    }

    private function vehicleRow(array $o = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'plate_no' => 'B '.(1000 + ++$this->plateSeq).' PG', 'type' => 'box_truck', 'ownership' => 'own',
            'capacity_weight_kg' => 1000, 'eligible_cargo' => json_encode(['general']), 'created_at' => now(), 'updated_at' => now(),
        ], $o);
    }

    private function blockRow(string $vehicleId, array $o = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'vehicle_id' => $vehicleId, 'block_type' => 'downtime', 'starts_at' => '2026-12-10 00:00:00',
            'reason' => 'x', 'origin' => 'manual', 'created_at' => now(), 'updated_at' => now(),
        ], $o);
    }

    public function test_column_types_match_the_schema_doc(): void
    {
        $types = fn (string $table) => collect(DB::select(
            "select column_name, data_type, character_maximum_length l, is_nullable n from information_schema.columns where table_schema = 'public' and table_name = ?",
            [$table]
        ))->keyBy('column_name');

        $v = $types('vehicles');
        $this->assertSame('smallint', $v['year']->data_type);
        $this->assertSame('integer', $v['odometer_km']->data_type);
        $this->assertSame('date', $v['stnk_expires_on']->data_type);
        $this->assertSame('uuid', $v['home_depot_id']->data_type);
        $this->assertSame(40, (int) $v['chassis_no']->l);
        $this->assertSame(120, (int) $v['vendor_name']->l);
        $this->assertSame('YES', $v['home_depot_id']->n);

        $b = $types('vehicle_blocks');
        $this->assertSame('timestamp without time zone', $b['starts_at']->data_type);
        $this->assertSame('NO', $b['starts_at']->n);
        $this->assertSame('YES', $b['ends_at']->n);
        $this->assertSame(12, (int) $b['block_type']->l);
        $this->assertSame('uuid', $b['trip_checklist_id']->data_type);
        $this->assertSame('text', $b['clear_note']->data_type);

        $this->assertSame('bigint', $types('vehicle_attachments')['size_bytes']->data_type);
        $this->assertSame('text', $types('crew_members')['id_number']->data_type);
        $this->assertSame(500, (int) $types('crew_members')['photo_path']->l);
        $this->assertSame('date', $types('crew_leaves')['to_date']->data_type);
        $this->assertSame('time without time zone', $types('shifts')['starts_at']->data_type);
        $this->assertSame('character varying', $types('app_settings')['key']->data_type);
        $this->assertSame(60, (int) $types('app_settings')['key']->l);
        $this->assertSame('json', $types('app_settings')['value']->data_type);
        $this->assertSame('uuid', $types('trip_readiness_warnings')['resource_id']->data_type);
        $this->assertSame(8, (int) $types('trip_readiness_warnings')['resource_type']->l);
    }

    public function test_vehicle_row_checks(): void
    {
        $insert = fn (array $o) => fn () => DB::table('vehicles')->insert($this->vehicleRow($o));

        foreach ([1979, 2101] as $year) {
            $this->assertRejected($insert(['year' => $year]), '23514', "year {$year}");
        }
        foreach ([1980, 2100, null] as $year) {
            DB::table('vehicles')->insert($this->vehicleRow(['year' => $year]));
        }
        $this->assertRejected($insert(['odometer_km' => -1]), '23514', 'negative odometer');
        DB::table('vehicles')->insert($this->vehicleRow(['odometer_km' => 0]));
        $this->assertRejected($insert(['contract_from' => '2026-12-02', 'contract_to' => '2026-12-01']), '23514', 'contract_to before contract_from');
        DB::table('vehicles')->insert($this->vehicleRow(['contract_from' => '2026-12-01', 'contract_to' => '2026-12-01']));
        DB::table('vehicles')->insert($this->vehicleRow(['contract_from' => '2026-12-01'])); // one side only is fine
        // chassis/engine are deliberately not unique (rental data is messy).
        DB::table('vehicles')->insert($this->vehicleRow(['chassis_no' => 'SAME']));
        DB::table('vehicles')->insert($this->vehicleRow(['chassis_no' => 'SAME']));
    }

    public function test_home_depot_and_updated_by_are_restricted_foreign_keys(): void
    {
        $depot = Location::factory()->warehouse()->create();
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create(['home_depot_id' => $depot->id, 'updated_by' => $user->id]);

        $this->assertRejected(fn () => DB::table('locations')->where('id', $depot->id)->delete(), '23503', 'depot referenced by a vehicle');
        $this->assertRejected(fn () => DB::table('users')->where('id', $user->id)->delete(), '23503', 'updated_by user');
        $this->assertRejected(fn () => DB::table('vehicles')->insert($this->vehicleRow(['home_depot_id' => (string) Str::uuid()])), '23503', 'unknown depot');
        $this->assertSame($depot->id, $vehicle->fresh()->homeDepot->id);
    }

    public function test_vehicle_block_row_checks(): void
    {
        $vehicle = Vehicle::factory()->create();
        $insert = fn (array $o) => fn () => DB::table('vehicle_blocks')->insert($this->blockRow($vehicle->id, $o));

        $this->assertRejected($insert(['block_type' => 'broken']), '23514', 'block_type');
        $this->assertRejected($insert(['origin' => 'robot']), '23514', 'origin');
        $this->assertRejected($insert(['ends_at' => '2026-12-10 00:00:00']), '23514', 'ends_at equal to starts_at (exclusive end)');
        $this->assertRejected($insert(['ends_at' => '2026-12-09 00:00:00']), '23514', 'ends_at before starts_at');
        $this->assertRejected($insert(['cleared_at' => now()]), '23514', 'cleared without a note');
        $this->assertRejected(fn () => DB::table('vehicle_blocks')->insert($this->blockRow((string) Str::uuid())), '23503', 'unknown vehicle');

        DB::table('vehicle_blocks')->insert($this->blockRow($vehicle->id, ['ends_at' => '2026-12-10 00:00:01']));
        DB::table('vehicle_blocks')->insert($this->blockRow($vehicle->id, ['cleared_at' => now(), 'clear_note' => 'fixed']));
        DB::table('vehicle_blocks')->insert($this->blockRow($vehicle->id)); // open
        $this->assertSame(3, VehicleBlock::where('vehicle_id', $vehicle->id)->count());

        // The same value set guards the update path.
        $this->assertRejected(fn () => DB::table('vehicle_blocks')->where('vehicle_id', $vehicle->id)->whereNull('cleared_at')->update(['cleared_at' => now()]), '23514', 'clearing without a note');
    }

    public function test_attachment_kind_leave_dates_and_warning_resource_checks(): void
    {
        $vehicle = Vehicle::factory()->create();
        $this->assertRejected(fn () => DB::table('vehicle_attachments')->insert([
            'id' => (string) Str::uuid(), 'vehicle_id' => $vehicle->id, 'kind' => 'selfie', 'file_path' => 'a', 'mime' => 'x', 'size_bytes' => 1,
            'original_name' => 'a', 'created_at' => now(), 'updated_at' => now(),
        ]), '23514', 'attachment kind');

        $crew = CrewMember::factory()->create();
        $leave = fn (string $from, string $to) => fn () => DB::table('crew_leaves')->insert([
            'id' => (string) Str::uuid(), 'crew_member_id' => $crew->id, 'from_date' => $from, 'to_date' => $to, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertRejected($leave('2026-12-15', '2026-12-14'), '23514', 'to_date before from_date');
        DB::transaction($leave('2026-12-15', '2026-12-15')); // a single whole day is valid

        $trip = Trip::factory()->create();
        $this->assertRejected(fn () => DB::table('trip_readiness_warnings')->insert([
            'id' => (string) Str::uuid(), 'trip_id' => $trip->id, 'resource_type' => 'driver', 'resource_id' => (string) Str::uuid(),
            'code' => 'X', 'document' => 'kir',
        ]), '23514', 'warning resource_type');
    }

    public function test_open_warning_unique_refuses_a_real_duplicate_with_23505(): void
    {
        $trip = Trip::factory()->create();
        $resource = (string) Str::uuid();
        $row = fn (array $o = []) => array_merge([
            'id' => (string) Str::uuid(), 'trip_id' => $trip->id, 'resource_type' => 'vehicle', 'resource_id' => $resource,
            'code' => 'VEHICLE_DOCUMENT_EXPIRED', 'document' => 'kir',
        ], $o);

        DB::table('trip_readiness_warnings')->insert($row());
        $this->assertRejected(fn () => DB::table('trip_readiness_warnings')->insert($row()), '23505', 'duplicate open warning');

        DB::table('trip_readiness_warnings')->insert($row(['document' => 'stnk']));
        DB::table('trip_readiness_warnings')->where('document', 'kir')->update(['resolved_at' => now()]);
        DB::table('trip_readiness_warnings')->insert($row()); // re-raised after resolution
        $this->assertRejected(fn () => DB::table('trip_readiness_warnings')->insert($row()), '23505', 'duplicate of the re-raised warning');

        $def = DB::selectOne("select indexdef from pg_indexes where indexname = 'uq_trw_open'")->indexdef;
        $this->assertStringContainsString('UNIQUE', $def);
        $this->assertMatchesRegularExpression('/WHERE\s+\(?resolved_at IS NULL\)?/', $def);
    }

    public function test_partial_index_has_the_predicate_and_the_planner_uses_it(): void
    {
        $def = DB::selectOne("select indexdef from pg_indexes where indexname = 'idx_vb_active_vehicle'")->indexdef;
        $this->assertStringNotContainsString('UNIQUE', $def, 'a vehicle may have several active blocks');
        $this->assertMatchesRegularExpression('/WHERE\s+\(?cleared_at IS NULL\)?/', $def);

        $vehicle = Vehicle::factory()->create();
        DB::statement('SET LOCAL enable_seqscan = off');
        $plan = collect(DB::select('EXPLAIN select * from vehicle_blocks where vehicle_id = ? and cleared_at is null', [$vehicle->id]))
            ->pluck('QUERY PLAN')->implode("\n");
        $this->assertStringContainsString('idx_vb_active_vehicle', $plan);

        // Two active blocks on one vehicle are allowed (maintenance and downtime may overlap).
        DB::table('vehicle_blocks')->insert($this->blockRow($vehicle->id, ['block_type' => 'maintenance']));
        DB::table('vehicle_blocks')->insert($this->blockRow($vehicle->id));
        $this->assertSame(2, VehicleBlock::active()->where('vehicle_id', $vehicle->id)->count());
    }

    public function test_data_step_and_role_report_run_on_postgres(): void
    {
        $migration = require database_path('migrations/2026_12_05_110000_011_add_vehicle_detail_and_blocks.php');
        $m = Vehicle::factory()->create(['status' => 'maintenance']);
        $d = Vehicle::factory()->create(['status' => 'downtime']);
        Vehicle::factory()->create(['status' => 'available']);

        $this->assertSame(2, $migration->backfillBlocks());
        $this->assertSame(0, $migration->backfillBlocks());
        $this->assertEqualsCanonicalizing([$m->id, $d->id], VehicleBlock::where('origin', 'migration')->pluck('vehicle_id')->all());

        $crew = CrewMember::factory()->count(3)->create(['role' => 'crew']);
        CrewMember::factory()->create();
        Log::spy();
        $before = DB::table('crew_members')->orderBy('id')->get()->all();
        $reported = (require database_path('migrations/2026_12_05_120000_012_crew_role_report.php'))->report();
        $this->assertEqualsCanonicalizing($crew->pluck('id')->all(), $reported);
        $this->assertEquals($before, DB::table('crew_members')->orderBy('id')->get()->all());
    }

    public function test_up_down_up_round_trip_and_down_drops_the_checks(): void
    {
        $migration = require database_path('migrations/2026_12_05_110000_011_add_vehicle_detail_and_blocks.php');
        $migration->down();

        $this->assertFalse(Schema::hasTable('vehicle_blocks'));
        $this->assertFalse(Schema::hasColumn('vehicles', 'year'));
        $left = DB::select("select conname from pg_constraint where conname in ('vehicles_year_range','vehicles_odometer_nonneg','vehicles_contract_order','vehicle_blocks_end_after_start')");
        $this->assertSame([], $left);
        $this->assertSame([], DB::select("select indexname from pg_indexes where indexname in ('idx_vb_active_vehicle','uq_trw_open')"));

        $migration->up();
        $this->assertTrue(Schema::hasTable('vehicle_blocks'));
        $this->assertSame(3, DB::table('shifts')->count());
        $this->assertSame(4, (int) DB::selectOne("select count(*) c from pg_constraint where conname in ('vehicles_year_range','vehicles_odometer_nonneg','vehicles_contract_order','vehicle_blocks_end_after_start')")->c);
    }
}
