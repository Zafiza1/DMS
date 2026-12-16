<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\PgTestCase;
use Tests\Support\ReadinessFixtures;
use Tests\Support\SuspendsHardening;

/** T-043: PostgreSQL-only parts of migration 017 (types, named CHECKs, partial unique, FK actions, seed and down on json). */
#[Group('pgsql')]
#[Group('pg-owner')]
class ReadinessSchemaPgTest extends PgTestCase
{
    use DatabaseTransactions, ReadinessFixtures, SuspendsHardening;

    private const TABLES = ['checklist_items', 'checklist_item_changes', 'trip_checklists', 'trip_checklist_results', 'trip_check_ins', 'trip_loading_checks'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_170000_017_create_readiness_tables.php');
    }

    /** Runs the statement in a savepoint so the aborted statement does not poison the test transaction. */
    private function assertSqlState(string $state, callable $statement, string $message): void
    {
        try {
            DB::transaction($statement);
            $this->fail($message);
        } catch (QueryException $e) {
            $this->assertSame($state, $e->errorInfo[0] ?? null, $message.': '.$e->getMessage());
        }
    }

    private function columns(string $table)
    {
        return collect(DB::select(
            "select column_name, data_type, character_maximum_length l, is_nullable n, column_default d
             from information_schema.columns where table_schema = 'public' and table_name = ?", [$table]
        ))->keyBy('column_name');
    }

    private function deleteAction(string $table, string $column): ?string
    {
        return DB::selectOne(
            "select c.confdeltype d from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = any (c.conkey)
             where c.contype = 'f' and c.conrelid = ?::regclass and a.attname = ?", [$table, $column]
        )->d ?? null;
    }

    public function test_column_types_match_the_schema_doc(): void
    {
        $i = $this->columns('checklist_items');
        $this->assertSame(40, (int) $i['item_key']->l);
        $this->assertSame(160, (int) $i['label']->l);
        $this->assertSame('boolean', $i['critical']->data_type);
        $this->assertSame('NO', $i['critical']->n);
        $this->assertSame('smallint', $i['sort_order']->data_type);
        $this->assertStringContainsString('true', $i['is_active']->d);

        $c = $this->columns('checklist_item_changes');
        $this->assertSame('json', $c['proposed']->data_type);
        $this->assertSame('uuid', $c['item_id']->data_type);
        $this->assertSame('YES', $c['item_id']->n);
        $this->assertSame(12, (int) $c['kind']->l);
        $this->assertSame(12, (int) $c['status']->l);

        $t = $this->columns('trip_checklists');
        $this->assertSame('uuid', $t['field_event_id']->data_type);
        $this->assertSame('YES', $t['field_event_id']->n);
        $this->assertSame('NO', $t['client_at']->n);
        $this->assertSame('timestamp without time zone', $t['received_at']->data_type);
        $this->assertStringContainsString('false', $t['has_failed_critical']->d);

        $r = $this->columns('trip_checklist_results');
        $this->assertSame('text', $r['note']->data_type);
        $this->assertSame('YES', $r['note']->n);
        $this->assertSame(160, (int) $r['label']->l);

        $k = $this->columns('trip_check_ins');
        $this->assertSame('YES', $k['client_at']->n);
        $this->assertSame('boolean', $k['on_behalf']->data_type);

        $l = $this->columns('trip_loading_checks');
        $this->assertSame(7, (int) $l['result']->l);
        $this->assertSame('text', $l['note']->data_type);
    }

    public function test_named_checks_exist_and_reject_with_23514(): void
    {
        $names = collect(DB::select("select conname from pg_constraint where contype = 'c' and conrelid::regclass::text = any(?)", ['{'.implode(',', self::TABLES).'}']))->pluck('conname')->all();
        foreach (['checklist_item_changes_kind_check', 'checklist_item_changes_status_check', 'checklist_item_changes_four_eyes_check', 'trip_loading_checks_result_check'] as $name) {
            $this->assertContains($name, $names);
        }

        $requester = User::factory()->create();
        $this->assertSqlState('23514', fn () => $this->checklistChange(['kind' => 'delete']), 'kind');
        $this->assertSqlState('23514', fn () => $this->checklistChange(['status' => 'approved']), 'status');
        $this->assertSqlState('23514', fn () => $this->checklistChange(['requested_by' => $requester->id, 'decided_by' => $requester->id, 'decided_at' => now(), 'status' => 'confirmed']), 'four eyes');
        $this->assertSqlState('23514', fn () => $this->loadingCheck(['result' => 'maybe']), 'result');
    }

    public function test_pending_change_is_a_partial_unique_index(): void
    {
        $definition = DB::selectOne("select indexdef from pg_indexes where schemaname = 'public' and indexname = 'uq_cic_pending'")->indexdef ?? '';
        $this->assertStringContainsString('UNIQUE', $definition);
        $this->assertStringContainsString('(item_id)', $definition);
        $this->assertStringContainsString("status)::text = 'pending'", $definition);

        $item = ChecklistItem::where('item_key', 'tyres')->firstOrFail();
        $this->checklistChange(['item_id' => $item->id]);
        $this->assertSqlState('23505', fn () => $this->checklistChange(['item_id' => $item->id]), 'second pending change for one item');
        $this->checklistChange(['item_id' => $item->id, 'status' => 'rejected']);
    }

    public function test_unique_keys_refuse_with_23505(): void
    {
        $checklist = $this->tripChecklist();
        $this->assertSqlState('23505', fn () => $this->tripChecklist(['trip_id' => $checklist->trip_id, 'vehicle_id' => $checklist->vehicle_id]), 'CHECKLIST_ALREADY_SUBMITTED');
        $this->checklistResult($checklist->id);
        $this->assertSqlState('23505', fn () => $this->checklistResult($checklist->id), 'result per item');
        $checkIn = $this->checkIn();
        $this->assertSqlState('23505', fn () => $this->checkIn(['trip_id' => $checkIn->trip_id, 'crew_member_id' => $checkIn->crew_member_id]), 'check-in');
        $loading = $this->loadingCheck();
        $this->assertSqlState('23505', fn () => $this->loadingCheck(['trip_id' => $loading->trip_id, 'plan_id' => $loading->plan_id]), 'loading check');
        $this->assertSqlState('23505', fn () => ChecklistItem::forceCreate(['item_key' => 'tyres', 'label' => 'dup', 'sort_order' => 1, 'critical' => false]), 'item_key');
    }

    public function test_foreign_key_delete_actions(): void
    {
        $this->assertSame('n', $this->deleteAction('vehicle_blocks', 'trip_checklist_id'), 'DB 9.x / T-040 review: SET NULL');
        $this->assertSame(
            'vehicle_blocks_trip_checklist_id_foreign',
            DB::selectOne("select conname from pg_constraint where contype = 'f' and conrelid = 'vehicle_blocks'::regclass and confrelid = 'trip_checklists'::regclass")->conname
        );
        $this->assertSame('c', $this->deleteAction('trip_checklist_results', 'trip_checklist_id'));
        foreach ([
            ['trip_checklists', 'trip_id'], ['trip_checklists', 'vehicle_id'], ['trip_checklists', 'submitted_by'], ['trip_check_ins', 'trip_id'],
            ['trip_check_ins', 'crew_member_id'], ['trip_check_ins', 'recorded_by'], ['trip_loading_checks', 'trip_id'], ['trip_loading_checks', 'plan_id'],
            ['trip_loading_checks', 'checked_by'], ['checklist_items', 'updated_by'], ['checklist_item_changes', 'item_id'],
            ['checklist_item_changes', 'requested_by'], ['checklist_item_changes', 'decided_by'],
        ] as [$table, $column]) {
            $this->assertSame('r', $this->deleteAction($table, $column), "$table.$column");
        }
    }

    public function test_block_foreign_key_behaves(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $checklist = $this->tripChecklist();
        $block = VehicleBlock::factory()->create(['origin' => 'checklist', 'trip_checklist_id' => $checklist->id, 'vehicle_id' => $checklist->vehicle_id]);
        $this->assertSqlState('23503', fn () => VehicleBlock::factory()->create(['trip_checklist_id' => (string) Str::uuid()]), 'missing checklist');

        DB::table('trip_checklists')->where('id', $checklist->id)->delete();
        $this->assertNull($block->fresh()->trip_checklist_id);
    }

    public function test_seed_on_postgres(): void
    {
        $this->assertSame(8, ChecklistItem::count());
        $this->assertSame(5, ChecklistItem::where('critical', true)->count());
        $this->assertSame('false', (string) DB::table('app_settings')->where('key', 'checklist_critical_default')->value('value'));
        $this->assertFalse(AppSetting::findOrFail('checklist_critical_default')->value);
    }

    public function test_down_removes_the_seed_and_only_what_017_seeded(): void
    {
        $this->migration()->down();
        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertNull(AppSetting::find('checklist_critical_default'));
        $this->assertSame(3, AppSetting::count());
        $this->assertSame(0, DB::selectOne("select count(*) c from pg_constraint where conname = 'vehicle_blocks_trip_checklist_id_foreign'")->c);

        $this->migration()->up();
        $this->assertSame(8, ChecklistItem::count());
        $this->assertSame(1, DB::selectOne("select count(*) c from pg_constraint where conname = 'vehicle_blocks_trip_checklist_id_foreign'")->c);

        AppSetting::findOrFail('checklist_critical_default')->forceFill(['value' => true])->save();
        $this->migration()->down();
        $this->assertTrue(AppSetting::findOrFail('checklist_critical_default')->value, 'a value the user changed is kept');
    }

    public function test_down_refuses_with_data_and_changes_nothing(): void
    {
        $this->tripChecklist();

        try {
            $this->migration()->down();
            $this->fail('down() must refuse while checklists exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('017 down refused', $e->getMessage());
        }
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertSame(8, ChecklistItem::count());
        $this->assertNotNull(AppSetting::find('checklist_critical_default'));
    }

    public function test_no_default_on_critical_and_vehicle_index_exist(): void
    {
        $this->assertNull($this->columns('checklist_items')['critical']->d, 'no DB default on critical');
        $this->assertSame(1, DB::selectOne("select count(*) c from pg_indexes where indexname = 'trip_checklists_vehicle_id_received_at_index'")->c);
    }
}
