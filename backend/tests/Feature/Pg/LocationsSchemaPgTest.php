<?php

namespace Tests\Feature\Pg;

use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\PgTestCase;

/** T-039: PostgreSQL-only parts of migration 010 (CHECKs, column types, down guard with real FKs). */
#[Group('pgsql')]
#[Group('pg-owner')]
class LocationsSchemaPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function row(array $override = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'code' => 'LOC-'.Str::random(8), 'name' => 'x', 'type' => 'other', 'address' => 'a',
            'source' => 'master', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ], $override);
    }

    /** Runs one insert inside a savepoint so the aborted statement does not poison the test transaction. */
    private function assertRejected(array $override, string $sqlState = '23514'): void
    {
        try {
            DB::transaction(fn () => DB::table('locations')->insert($this->row($override)));
            $this->fail('insert should be rejected: '.json_encode($override));
        } catch (QueryException $e) {
            $this->assertSame($sqlState, $e->errorInfo[0] ?? null, $e->getMessage());
        }
    }

    public function test_column_types_match_the_schema_doc(): void
    {
        $columns = collect(DB::select(
            "select column_name, data_type, character_maximum_length l, numeric_precision p, numeric_scale s, is_nullable n
             from information_schema.columns where table_schema = 'public' and table_name = 'locations'"
        ))->keyBy('column_name');

        $this->assertSame('uuid', $columns['id']->data_type);
        $this->assertSame(15, (int) $columns['type']->l);
        $this->assertSame(15, (int) $columns['source']->l);
        $this->assertSame(64, (int) $columns['migration_key']->l);
        $this->assertSame('character', $columns['migration_key']->data_type);
        $this->assertSame('numeric', $columns['latitude']->data_type);
        $this->assertSame([10, 7], [(int) $columns['latitude']->p, (int) $columns['latitude']->s]);
        $this->assertSame('time without time zone', $columns['time_window_start']->data_type);
        $this->assertSame('NO', $columns['address']->n);
        $this->assertSame('uuid', $columns['created_via_request_id']->data_type);

        $log = collect(DB::select(
            "select column_name, data_type from information_schema.columns where table_schema = 'public' and table_name = 'data_migration_log'"
        ))->pluck('data_type', 'column_name');
        $this->assertSame('json', $log['old_value']);
        $this->assertSame('uuid', $log['entity_id']);
    }

    public function test_type_and_source_checks_reject_unknown_values(): void
    {
        $this->assertRejected(['type' => 'bogus']);
        $this->assertRejected(['source' => 'bogus']);
        DB::table('locations')->insert($this->row(['type' => 'project_site', 'source' => 'request_form']));
        $this->assertTrue(true);
    }

    public function test_latitude_and_longitude_range_checks(): void
    {
        $this->assertRejected(['latitude' => 90.5]);
        $this->assertRejected(['latitude' => -90.0000001]);
        $this->assertRejected(['longitude' => 180.5]);
        $this->assertRejected(['longitude' => -181]);
        DB::table('locations')->insert($this->row(['latitude' => -90, 'longitude' => 180]));
        $this->assertSame(1, DB::table('locations')->where('longitude', 180)->count());
    }

    public function test_unique_indexes_exist_and_erp_partner_code_allows_many_nulls(): void
    {
        $unique = collect(DB::select(
            "select a.attname c from pg_index i join pg_class t on t.oid = i.indrelid join pg_attribute a on a.attrelid = t.oid and a.attnum = any(i.indkey)
             where t.relname = 'locations' and i.indisunique and i.indnatts = 1"
        ))->pluck('c')->all();
        foreach (['code', 'erp_partner_code', 'migration_key'] as $column) {
            $this->assertContains($column, $unique);
        }

        $names = collect(DB::select("select indexname from pg_indexes where schemaname = 'public' and tablename in ('locations','data_migration_log')"))->pluck('indexname')->all();
        foreach (['uq_dml_entity_field', 'locations_region_index', 'locations_is_active_type_index'] as $name) {
            $this->assertContains($name, $names);
        }

        DB::table('locations')->insert($this->row());
        DB::table('locations')->insert($this->row());
        $this->assertSame(2, DB::table('locations')->whereNull('erp_partner_code')->whereNull('migration_key')->count());

        foreach (['erp_partner_code' => 'ERP-1', 'migration_key' => str_repeat('a', 64), 'code' => 'LOC-DUP'] as $column => $value) {
            DB::table('locations')->insert($this->row([$column => $value]));
            $this->assertRejected([$column => $value], '23505');
        }
    }

    public function test_database_defaults_apply_without_the_model(): void
    {
        $id = (string) Str::uuid();
        DB::table('locations')->insert(['id' => $id, 'code' => 'LOC-DEF', 'name' => 'x', 'type' => 'other', 'address' => 'a', 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table('locations')->where('id', $id)->first();
        $this->assertSame('master', $row->source);
        $this->assertTrue($row->is_active);
    }

    public function test_attribution_fks_are_restrict_and_request_fk_is_set_null(): void
    {
        $actions = collect(DB::select(
            "select kcu.column_name c, rc.delete_rule r from information_schema.referential_constraints rc
             join information_schema.key_column_usage kcu on kcu.constraint_name = rc.constraint_name and kcu.constraint_schema = rc.constraint_schema
             where kcu.table_name = 'locations'"
        ))->pluck('r', 'c');

        $this->assertSame('RESTRICT', $actions['created_by']);
        $this->assertSame('RESTRICT', $actions['updated_by']);
        $this->assertSame('SET NULL', $actions['created_via_request_id']);

        // Behaviour, not only metadata.
        $user = User::factory()->create();
        $request = DistributionRequest::factory()->create();
        $row = $this->row(['created_by' => $user->id, 'created_via_request_id' => $request->id]);
        DB::table('locations')->insert($row);

        try {
            DB::transaction(fn () => DB::table('users')->where('id', $user->id)->delete());
            $this->fail('deleting the creating user must be refused');
        } catch (QueryException $e) {
            $this->assertSame('23503', $e->errorInfo[0] ?? null);
        }
        DB::table('distribution_requests')->where('id', $request->id)->delete();
        $this->assertNull(DB::table('locations')->where('id', $row['id'])->value('created_via_request_id'));
    }

    public function test_down_refuses_when_referenced_and_changes_nothing(): void
    {
        $migration = require database_path('migrations/2026_12_05_100000_010_create_locations_and_data_migration_log.php');
        $row = $this->row();
        DB::table('locations')->insert($row);
        DB::statement('create table t039_refs (id uuid primary key, location_id uuid references locations(id))');
        DB::table('t039_refs')->insert(['id' => (string) Str::uuid(), 'location_id' => $row['id']]);

        try {
            $migration->down();
            $this->fail('down() must refuse while a table references locations');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('013 rollback', $e->getMessage());
        }
        $this->assertTrue(Schema::hasTable('locations'));
        $this->assertSame(1, DB::table('locations')->where('id', $row['id'])->count());
    }
}
