<?php

namespace Tests\Feature;

use App\Console\Commands\Migration013Rollback;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/** T-041: migration 013 (free-text stops to locations) and its rollback procedure, both engines. */
#[Group('pg-owner')]
class LocationMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_130000_013_locations_from_request_stops.php');
    }

    private function stop(string $name, ?string $address, array $extra = []): string
    {
        static $seq = 0;
        $request = $extra['request_id'] ?? DistributionRequest::factory()->create()->id;
        unset($extra['request_id']);
        $id = (string) Str::uuid();
        DB::table('request_locations')->insert(array_merge([
            'id' => $id, 'distribution_request_id' => $request, 'seq' => ++$seq, 'role' => 'pickup',
            'location_name' => $name, 'address' => $address,
            'created_at' => '2026-11-01 10:00:00', 'updated_at' => '2026-11-01 10:00:00',
        ], $extra));

        return $id;
    }

    /** Runs the rollback command inside maintenance mode (the command refuses otherwise). */
    private function runRollback(array $args = ['--force' => true, '--reason' => 'test rollback'], bool $maintenance = true): array
    {
        if ($maintenance) {
            Artisan::call('down');
        }
        try {
            $exit = Artisan::call('dms:migration-013-rollback', $args);
            $output = Artisan::output();
        } finally {
            if ($maintenance) {
                Artisan::call('up');
            }
        }

        return ['exit' => $exit, 'output' => $output];
    }

    private function logRows(): Collection
    {
        return DB::table('data_migration_log')->where('migration', Migration013Rollback::MIGRATION)->get();
    }

    public function test_dedupes_by_key(): void
    {
        $a = $this->stop('Gudang Utama', 'Jl. Merdeka 1');
        $b = $this->stop('  gudang   UTAMA ', "jl.  merdeka\t1");
        $c = $this->stop('GUDANG UTAMA', 'JL. MERDEKA 1');
        $other = $this->stop('Gudang Utama', 'Jl. Merdeka 2');
        $nullAddress = $this->stop('Pelabuhan', null);

        $result = $this->migration()->linkStops();

        $this->assertSame(['locations' => 3, 'stops' => 5], $result);
        $this->assertSame(3, Location::count());
        $ids = DB::table('request_locations')->pluck('location_id', 'id');
        $this->assertSame($ids[$a], $ids[$b]);
        $this->assertSame($ids[$a], $ids[$c]);
        $this->assertNotSame($ids[$a], $ids[$other]);
        $this->assertNotNull($ids[$nullAddress]);

        $location = Location::find($ids[$a]);
        $this->assertSame('migration', $location->source->value);
        $this->assertSame('other', $location->type->value);
        $this->assertTrue($location->is_active);
        $this->assertSame(hash('sha256', 'gudang utama|jl. merdeka 1'), DB::table('locations')->where('id', $ids[$a])->value('migration_key'));
        $this->assertSame(['LOC-M-000001', 'LOC-M-000002', 'LOC-M-000003'], DB::table('locations')->orderBy('code')->pluck('code')->all());
        $this->assertSame('', Location::find($ids[$nullAddress])->address, 'NOT NULL address column, null stop address becomes empty');
    }

    public function test_rerun_is_noop(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $this->stop('gudang a', 'jl. a');
        $this->stop('Gudang B', 'Jl. B');
        $migration = $this->migration();

        $this->assertSame(['locations' => 2, 'stops' => 3], $migration->linkStops());
        $locations = DB::table('locations')->orderBy('code')->get()->all();
        $stops = DB::table('request_locations')->orderBy('id')->get()->all();
        $log = DB::table('data_migration_log')->orderBy('id')->get()->all();
        $sequence = DB::table('code_sequences')->where('prefix', 'LOC-M')->value('last_value');

        $this->assertSame(['locations' => 0, 'stops' => 0], $migration->linkStops());
        $this->assertSame(['locations' => 0, 'stops' => 0], $migration->linkStops());
        $this->assertEquals($locations, DB::table('locations')->orderBy('code')->get()->all());
        $this->assertEquals($stops, DB::table('request_locations')->orderBy('id')->get()->all());
        $this->assertEquals($log, DB::table('data_migration_log')->orderBy('id')->get()->all());
        $this->assertSame($sequence, DB::table('code_sequences')->where('prefix', 'LOC-M')->value('last_value'), 'no code is burned by a re-run');
    }

    public function test_rerun_links_only_new_stops_and_reuses_the_location(): void
    {
        $first = $this->stop('Gudang A', 'Jl. A');
        $migration = $this->migration();
        $migration->linkStops();

        $later = $this->stop('GUDANG A', 'jl. a');
        $this->assertSame(['locations' => 0, 'stops' => 1], $migration->linkStops());
        $this->assertSame(1, Location::count());
        $this->assertSame(DB::table('request_locations')->where('id', $first)->value('location_id'), DB::table('request_locations')->where('id', $later)->value('location_id'));
    }

    public function test_takes_contact_from_latest_stop(): void
    {
        $this->stop('Gudang A', 'Jl. A', ['contact_name' => 'Old Contact', 'contact_phone' => '111', 'lat' => 1.5, 'lng' => 2.5,
            'time_window_start' => '08:00:00', 'created_at' => '2026-10-01 09:00:00']);
        $this->stop('Gudang A', 'Jl. A', ['contact_name' => 'Newest Contact', 'contact_phone' => '999', 'lat' => 3.5, 'lng' => 4.5,
            'time_window_start' => '09:30:00', 'time_window_end' => '16:00:00', 'created_at' => '2026-11-20 09:00:00']);
        $this->stop('Gudang A', 'Jl. A', ['contact_name' => 'Middle Contact', 'contact_phone' => '555', 'created_at' => '2026-11-05 09:00:00']);

        $this->migration()->linkStops();

        $location = Location::firstOrFail();
        $this->assertSame('Newest Contact', $location->contact_name);
        $this->assertSame('999', $location->contact_phone);
        $this->assertEqualsWithDelta(3.5, (float) $location->latitude, 0.0000001);
        $this->assertEqualsWithDelta(4.5, (float) $location->longitude, 0.0000001);
        $this->assertStringStartsWith('09:30', (string) $location->time_window_start);
        $this->assertStringStartsWith('16:00', (string) $location->time_window_end);
    }

    public function test_logs_each_stop(): void
    {
        $a = $this->stop('Gudang A', 'Jl. A');
        $b = $this->stop('gudang a', 'jl. a');
        $c = $this->stop('Gudang C', 'Jl. C');
        $this->migration()->linkStops();

        $logs = $this->logRows()->keyBy('entity_id');
        $this->assertCount(3, $logs);
        foreach ([$a, $b, $c] as $stop) {
            $row = $logs[$stop];
            $this->assertSame('request_location', $row->entity_type);
            $this->assertSame('location_id', $row->field);
            $this->assertNull($row->old_value);
            $this->assertSame(['location_id' => DB::table('request_locations')->where('id', $stop)->value('location_id')], json_decode($row->new_value, true));
            $this->assertNull($row->rolled_back_at);
        }
    }

    public function test_command_and_migration_use_the_same_log_name(): void
    {
        $this->assertSame($this->migration()::NAME, Migration013Rollback::MIGRATION);
    }

    /** PO decision 2026-12-12: stops with blank name AND blank address are skipped. */
    public function test_blank_stops_are_skipped_and_stay_unlinked(): void
    {
        $blank = [
            $this->stop('', ''),
            $this->stop('  ', ''),
            $this->stop('', null),
            $this->stop(" \t ", "  \n "),
            $this->stop("\u{00A0}", null),
        ];
        $nameOnly = $this->stop('Pelabuhan', null);
        $addressOnly = $this->stop('', 'Jl. Tanpa Nama 5');
        $migration = $this->migration();

        $this->assertSame(['locations' => 2, 'stops' => 2], $migration->linkStops());
        $this->assertSame(2, Location::count());
        $this->assertSame(0, DB::table('locations')->where('name', '')->where('address', '')->count());
        foreach ($blank as $id) {
            $this->assertNull(DB::table('request_locations')->where('id', $id)->value('location_id'), 'blank stop stays NULL');
            $this->assertSame(0, DB::table('data_migration_log')->where('entity_id', $id)->count(), 'no log row for a blank stop');
        }
        $this->assertNotNull(DB::table('request_locations')->where('id', $nameOnly)->value('location_id'));
        $this->assertNotNull(DB::table('request_locations')->where('id', $addressOnly)->value('location_id'));
        $this->assertSame(2, $this->logRows()->count());

        // Re-run: still a no-op, blank stops still NULL.
        $this->assertSame(['locations' => 0, 'stops' => 0], $migration->linkStops());
        $this->assertSame(5, DB::table('request_locations')->whereNull('location_id')->count());
    }

    public function test_only_blank_stops_create_nothing(): void
    {
        $this->stop('', '');
        $this->stop('   ', null);

        $this->assertSame(['locations' => 0, 'stops' => 0], $this->migration()->linkStops());
        $this->assertSame(0, Location::count());
        $this->assertSame(0, DB::table('data_migration_log')->count());
        $this->assertNull(DB::table('code_sequences')->where('prefix', 'LOC-M')->value('last_value'), 'no code burned');
    }

    public function test_rollback_still_works_with_blank_stops_present(): void
    {
        $blank = $this->stop('', '');
        $real = $this->stop('Gudang A', 'Jl. A');
        $this->migration()->linkStops();

        $this->assertSame(0, $this->runRollback()['exit']);

        $this->assertSame(0, DB::table('request_locations')->whereNotNull('location_id')->count());
        $this->assertNull(DB::table('request_locations')->where('id', $blank)->value('location_id'));
        $this->assertNull(DB::table('request_locations')->where('id', $real)->value('location_id'));
        $this->assertSame(0, Location::count());
        $this->assertSame(1, $this->logRows()->count());
    }

    public function test_rollback_clears_unreferenced(): void
    {
        $a = $this->stop('Gudang A', 'Jl. A');
        $b = $this->stop('gudang a', 'jl. a');
        $c = $this->stop('Gudang C', 'Jl. C');
        $unrelated = $this->stop('Unrelated', 'x');
        $this->migration()->linkStops();
        $master = Location::factory()->create(['source' => 'master']);

        $this->assertSame(0, $this->runRollback()['exit']);

        $this->assertSame(0, DB::table('request_locations')->whereNotNull('location_id')->count(), 'every stop restored to NULL');
        $this->assertSame([$master->id], Location::pluck('id')->all(), 'only the master location is left');
        $this->assertSame(4, $this->logRows()->count());
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count(), 'every log row stamped');
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'migration.013.rollback')->count());

        // Second run: nothing live, nothing changes.
        $this->assertSame(0, $this->runRollback()['exit']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'migration.013.rollback')->count());

        // 010 can be rolled back after the procedure: the log is clean and nothing references locations.
        $this->assertSame(0, DB::table('data_migration_log')->whereNull('rolled_back_at')->count());
    }

    public function test_rollback_keeps_referenced_and_reports(): void
    {
        $a = $this->stop('Gudang A', 'Jl. A');
        $b = $this->stop('Gudang B', 'Jl. B');
        $edited = $this->stop('Gudang E', 'Jl. E');
        $moved = $this->stop('Gudang M', 'Jl. M');
        $this->migration()->linkStops();

        $ids = DB::table('request_locations')->pluck('location_id', 'id');
        $keptByNewStop = $ids[$a];
        // After the migration, a new request stop is created pointing at A's location.
        $newStop = $this->stop('Chosen in picker', 'Jl. A', ['location_id' => $keptByNewStop]);
        // E's location was edited by a Supervisor.
        DB::table('locations')->where('id', $ids[$edited])->update(['updated_at' => '2999-01-01 00:00:00']);
        // The stop M was re-pointed to a master location.
        $master = Location::factory()->create(['source' => 'master']);
        DB::table('request_locations')->where('id', $moved)->update(['location_id' => $master->id]);

        ['exit' => $exit, 'output' => $output] = $this->runRollback();

        $this->assertSame(0, $exit);
        $this->assertNull(DB::table('request_locations')->where('id', $a)->value('location_id'));
        $this->assertNull(DB::table('request_locations')->where('id', $b)->value('location_id'));
        $this->assertNull(DB::table('request_locations')->where('id', $edited)->value('location_id'));
        $this->assertSame($master->id, DB::table('request_locations')->where('id', $moved)->value('location_id'), 're-pointed stop left alone');
        $this->assertSame($keptByNewStop, DB::table('request_locations')->where('id', $newStop)->value('location_id'));

        $codes = fn (string $id) => DB::table('locations')->where('id', $id)->value('code');
        $this->assertNotNull(DB::table('locations')->where('id', $keptByNewStop)->first(), 'referenced location kept');
        $this->assertNotNull(DB::table('locations')->where('id', $ids[$edited])->first(), 'edited location kept');
        $this->assertNull(DB::table('locations')->where('id', $ids[$b])->first(), 'unreferenced location deleted');
        $this->assertStringContainsString($codes($keptByNewStop).' ('.$keptByNewStop.') kept: still referenced by request_locations.location_id', $output);
        $this->assertStringContainsString('kept: edited since the migration', $output);
        $this->assertStringContainsString("Stop {$moved} left alone: moved to another location", $output);

        // F2: every log row stamped, including the listed-and-skipped ones, so 010 is not blocked.
        $this->assertSame(4, $this->logRows()->count());
        $this->assertSame(0, DB::table('data_migration_log')->whereNull('rolled_back_at')->count());

        // Re-running 013 after a rollback links the stops again and revives their log rows.
        $this->assertSame(3, $this->migration()->linkStops()['stops']);
        $this->assertSame(3, $this->logRows()->whereNull('rolled_back_at')->count());
        $this->assertSame(1, $this->logRows()->whereNotNull('rolled_back_at')->count(), 'the skipped stop keeps its stamp');
    }

    public function test_down_refuses_while_data_is_live_and_drops_the_column_when_clean(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $migration = $this->migration();
        $migration->linkStops();

        try {
            $migration->down();
            $this->fail('down() must refuse while live 013 rows exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('dms:migration-013-rollback', $e->getMessage());
        }
        $this->assertTrue(Schema::hasColumn('request_locations', 'location_id'), 'nothing changed');

        // Log stamped but a stop still linked: still refused.
        DB::table('data_migration_log')->update(['rolled_back_at' => now()]);
        try {
            $migration->down();
            $this->fail('down() must refuse while a stop has a location_id');
        } catch (RuntimeException) {
            $this->assertTrue(Schema::hasColumn('request_locations', 'location_id'));
        }

        DB::table('data_migration_log')->update(['rolled_back_at' => null]);
        $this->assertSame(0, $this->runRollback()['exit']);
        $migration->down();
        $this->assertFalse(Schema::hasColumn('request_locations', 'location_id'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('request_locations', 'location_id'));
    }

    public function test_rollback_refuses_outside_maintenance_and_without_reason(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $this->migration()->linkStops();

        $result = $this->runRollback(['--force' => true, '--reason' => 'x'], maintenance: false);
        $this->assertSame(1, $result['exit']);
        $this->assertStringContainsString('not in maintenance mode', $result['output']);

        $result = $this->runRollback(['--force' => true]);
        $this->assertSame(1, $result['exit']);
        $this->assertStringContainsString('--reason is required', $result['output']);

        $this->assertSame(1, DB::table('request_locations')->whereNotNull('location_id')->count(), 'nothing changed');
        $this->assertSame(1, $this->logRows()->whereNull('rolled_back_at')->count());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'migration.013.rollback')->count());
    }

    public function test_rollback_audit_row_records_who_why_and_db_user(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $this->migration()->linkStops();

        $this->assertSame(0, $this->runRollback(['--force' => true, '--reason' => 'cutover rehearsal undo'])['exit']);

        $after = json_decode((string) DB::table('audit_logs')->where('action', 'migration.013.rollback')->value('after'), true);
        $this->assertSame('cutover rehearsal undo', $after['reason']);
        $this->assertTrue($after['forced']);
        $this->assertNotSame('', (string) $after['operator']);
        $this->assertNotSame('', (string) $after['host']);
        $this->assertArrayHasKey('db_user', $after);
        if (DB::getDriverName() === 'pgsql') {
            $this->assertNotEmpty($after['db_user']);
        } else {
            $this->assertNull($after['db_user']);
        }
    }

    public function test_rollback_does_not_delete_migration_locations_outside_the_log(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $this->migration()->linkStops();
        $foreign = Location::factory()->create(['source' => 'migration']);
        DB::table('locations')->where('id', $foreign->id)->update(['migration_key' => str_repeat('a', 64)]);

        $this->assertSame(0, $this->runRollback()['exit']);

        $this->assertSame([$foreign->id], Location::pluck('id')->all(), 'only locations named in the log are candidates');
    }

    public function test_rollback_chunks_lookups_and_stamps(): void
    {
        foreach (range(1, 4) as $n) {
            foreach (range(1, 2) as $copy) {
                $this->stop("Gudang {$n}", "Jl. {$n}");
            }
        }
        $this->stop('Gudang 1', 'Jl. 1');
        $this->migration()->linkStops();
        $this->assertSame(9, $this->logRows()->count());

        $command = app(Migration013Rollback::class);
        $command->chunkSize = 2;
        $report = $command->rollback('chunk test', true);

        $this->assertSame(9, $report['log_rows']);
        $this->assertSame(9, $report['stops_restored']);
        $this->assertSame(4, $report['locations_deleted']);
        $this->assertSame(0, DB::table('request_locations')->whereNotNull('location_id')->count());
        $this->assertSame(0, Location::count());
        $this->assertSame(0, DB::table('data_migration_log')->whereNull('rolled_back_at')->count());
    }

    public function test_rollback_keeps_location_referenced_by_vehicle_depot(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $this->migration()->linkStops();
        $locationId = Location::firstOrFail()->id;
        Vehicle::factory()->create(['home_depot_id' => $locationId]);

        $this->assertSame(0, $this->runRollback()['exit']);

        $this->assertNotNull(DB::table('locations')->where('id', $locationId)->first());
        $this->assertSame(0, DB::table('data_migration_log')->whereNull('rolled_back_at')->count());
    }

    public function test_rollback_keeps_location_with_updated_by(): void
    {
        $this->stop('Gudang A', 'Jl. A');
        $this->migration()->linkStops();
        $user = User::factory()->create();
        DB::table('locations')->update(['updated_by' => $user->id]);

        $result = $this->runRollback();

        $this->assertSame(1, Location::count());
        $this->assertStringContainsString('kept: edited since the migration', $result['output']);
    }

    public function test_every_location_pointing_column_has_a_foreign_key_to_locations(): void
    {
        // Allow-list: columns named like a location that point somewhere else on purpose.
        $allowed = ['trip_stops.request_location_id'];
        $missing = [];
        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            $foreignColumns = [];
            foreach (Schema::getForeignKeys($name) as $fk) {
                if ($fk['foreign_table'] === 'locations') {
                    $foreignColumns = array_merge($foreignColumns, $fk['columns']);
                }
            }
            foreach (Schema::getColumnListing($name) as $column) {
                $locationLike = $column === 'home_depot_id' || str_ends_with($column, 'location_id');
                if ($locationLike && ! in_array($column, $foreignColumns, true) && ! in_array("{$name}.{$column}", $allowed, true)) {
                    $missing[] = "{$name}.{$column}";
                }
            }
        }
        $this->assertSame([], $missing, 'a new location-pointing column needs an FK to locations (the 013 rollback relies on the FK scan) or an allow-list entry');
    }

    public function test_down_refuses_on_a_live_log_row_alone(): void
    {
        DB::table('data_migration_log')->insert([
            'id' => (string) Str::uuid(), 'migration' => Migration013Rollback::MIGRATION, 'entity_type' => 'request_location',
            'entity_id' => (string) Str::uuid(), 'field' => 'location_id', 'new_value' => json_encode(['location_id' => (string) Str::uuid()]),
        ]);

        try {
            $this->migration()->down();
            $this->fail('down() must refuse on a live log row');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('live 013 rows', $e->getMessage());
        }
        $this->assertTrue(Schema::hasColumn('request_locations', 'location_id'));
    }

    public function test_stop_already_linked_elsewhere_stays_put_and_is_not_logged(): void
    {
        $master = Location::factory()->create(['source' => 'master']);
        $linked = $this->stop('Gudang A', 'Jl. A', ['location_id' => $master->id]);
        $free = $this->stop('Gudang A', 'Jl. A');

        $this->assertSame(['locations' => 1, 'stops' => 1], $this->migration()->linkStops());

        $this->assertSame($master->id, DB::table('request_locations')->where('id', $linked)->value('location_id'));
        $this->assertNotSame($master->id, DB::table('request_locations')->where('id', $free)->value('location_id'));
        $this->assertSame([$free], $this->logRows()->pluck('entity_id')->all());
    }

    public function test_address_and_name_are_trimmed_on_the_location(): void
    {
        $this->stop("  Gudang \t A ", "  Jl. A\n  ");
        $this->migration()->linkStops();

        $location = Location::firstOrFail();
        $this->assertSame('Gudang A', $location->name);
        $this->assertSame('Jl. A', $location->address);
    }

    public function test_crossing_the_statement_chunk_in_the_forward_migration(): void
    {
        $request = DistributionRequest::factory()->create()->id;
        foreach (range(1, 120) as $n) {
            $this->stop("Site {$n}", "Street {$n}", ['request_id' => $request]);
        }
        foreach (range(1, 205) as $n) {
            $this->stop('Big Site', 'Big Street', ['request_id' => $request]);
        }

        $this->assertSame(['locations' => 121, 'stops' => 325], $this->migration()->linkStops());

        $this->assertSame(121, Location::count());
        $this->assertSame(325, $this->logRows()->count());
        $this->assertSame(0, DB::table('request_locations')->whereNull('location_id')->count());
        $this->assertSame(1, DB::table('request_locations')->where('location_name', 'Big Site')->distinct()->count('location_id'));
        $this->assertSame(['locations' => 0, 'stops' => 0], $this->migration()->linkStops());
    }

    public function test_code_collision_fails_loudly_naming_the_key(): void
    {
        Location::factory()->create(['code' => 'LOC-M-000001', 'source' => 'master']);
        $this->stop('Gudang A', 'Jl. A');

        try {
            $this->migration()->linkStops();
            $this->fail('a code collision must not silently skip the stop');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString(hash('sha256', 'gudang a|jl. a'), $e->getMessage());
        }
        $this->assertSame(0, DB::table('request_locations')->whereNotNull('location_id')->count(), 'the transaction rolled back');
    }

    public function test_no_contact_value_leaks_into_log_audit_or_output(): void
    {
        $this->stop('Gudang A', 'Jl. A', ['contact_name' => 'Rahasia Budi', 'contact_phone' => '0812-SECRET-99']);
        $this->migration()->linkStops();
        $result = $this->runRollback();

        $dump = json_encode(DB::table('data_migration_log')->get()).json_encode(DB::table('audit_logs')->get()).$result['output'];
        $this->assertStringNotContainsString('Rahasia Budi', $dump);
        $this->assertStringNotContainsString('0812-SECRET-99', $dump);
    }
}
