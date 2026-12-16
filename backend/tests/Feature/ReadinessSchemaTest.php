<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Readiness\Models\ChecklistItemChange;
use App\Domain\Readiness\Models\TripChecklist;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\ReadinessFixtures;
use Tests\Support\SuspendsHardening;
use Tests\TestCase;

/** T-043: migration 017, readiness tables, checklist seed and the vehicle_blocks FK (DATABASE-SCHEMA section 9), both engines. */
#[Group('pg-owner')]
class ReadinessSchemaTest extends TestCase
{
    use ReadinessFixtures, RefreshDatabase, SuspendsHardening;

    private const TABLES = ['checklist_items', 'checklist_item_changes', 'trip_checklists', 'trip_checklist_results', 'trip_check_ins', 'trip_loading_checks'];

    /** key => critical (DB 9.1; PO decision 2026-12-12: APAR is the one fire-extinguisher item, critical). */
    private const SEED = [
        'tyres' => true, 'brakes' => true, 'lights' => true, 'oil_coolant' => false, 'apar' => true,
        'cylinder_rack_straps' => true, 'p3k' => false, 'documents_on_board' => false,
    ];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_170000_017_create_readiness_tables.php');
    }

    /** Savepoint: after an expected SQL error PostgreSQL aborts the surrounding test transaction. */
    private function assertRejected(callable $fn, string $message): void
    {
        try {
            DB::transaction($fn);
            $this->fail($message);
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_all_tables_exist(): void
    {
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_seed_items_present(): void
    {
        $items = ChecklistItem::orderBy('sort_order')->get();

        $this->assertSame(array_keys(self::SEED), $items->pluck('item_key')->all());
        $this->assertSame(8, $items->count());
        $this->assertCount(8, $items->pluck('sort_order')->unique(), 'a stable display order');
        foreach ($items as $item) {
            $this->assertTrue($item->is_active, $item->item_key);
            $this->assertNotSame('', trim($item->label), $item->item_key);
            $this->assertNull($item->updated_by, 'seed rows are not attributed to a user');
        }
    }

    public function test_critical_flags_set(): void
    {
        foreach (self::SEED as $key => $critical) {
            $this->assertSame($critical, ChecklistItem::where('item_key', $key)->firstOrFail()->critical, $key);
        }
        $this->assertSame(5, ChecklistItem::where('critical', true)->count());
    }

    public function test_fire_extinguisher_and_apar_are_one_critical_item(): void
    {
        $this->assertNull(ChecklistItem::where('item_key', 'fire_extinguisher')->first());
        $apar = ChecklistItem::where('item_key', 'apar')->firstOrFail();
        $this->assertTrue($apar->critical);
        $this->assertSame('APAR (alat pemadam api ringan)', $apar->label);
    }

    public function test_seed_runs_again_without_overwriting_an_edit(): void
    {
        ChecklistItem::where('item_key', 'tyres')->firstOrFail()->forceFill(['label' => 'Ban (edit)', 'critical' => false])->save();

        $this->migration()->seed();

        $this->assertSame(8, ChecklistItem::count());
        $tyres = ChecklistItem::where('item_key', 'tyres')->firstOrFail();
        $this->assertSame('Ban (edit)', $tyres->label);
        $this->assertFalse($tyres->critical);
    }

    public function test_checklist_critical_default_is_false(): void
    {
        $this->assertFalse(AppSetting::findOrFail('checklist_critical_default')->value, 'PO decision 2026-12-12');
        $this->assertNull(AppSetting::findOrFail('checklist_critical_default')->updated_by);
    }

    public function test_down_removes_seed(): void
    {
        $this->migration()->down();

        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), "$table dropped (the seed goes with checklist_items)");
        }
        $this->assertNull(AppSetting::find('checklist_critical_default'), 'the key 017 seeded is removed');
        $this->assertNotNull(AppSetting::find('document_warning_days'), '011 seeds are untouched');
        $this->assertSame(3, AppSetting::count());

        $this->migration()->up();
        $this->assertSame(8, ChecklistItem::count(), 'up() seeds again');
        $this->assertFalse(AppSetting::findOrFail('checklist_critical_default')->value);
    }

    public function test_down_keeps_a_setting_a_user_has_changed(): void
    {
        AppSetting::findOrFail('checklist_critical_default')->forceFill(['value' => true, 'updated_by' => User::factory()->create()->id])->save();

        $this->migration()->down();

        $this->assertTrue(AppSetting::findOrFail('checklist_critical_default')->value, 'a changed value is not 017 data');
    }

    public function test_down_keeps_an_existing_setting_on_up_when_one_is_already_there(): void
    {
        AppSetting::findOrFail('checklist_critical_default')->forceFill(['value' => true])->save();

        $this->migration()->seed();

        $this->assertTrue(AppSetting::findOrFail('checklist_critical_default')->value, 'insert-if-missing');
    }

    public function test_vehicle_block_checklist_fk_is_set_null(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        $checklist = $this->tripChecklist();
        $block = VehicleBlock::factory()->create(['origin' => 'checklist', 'trip_checklist_id' => $checklist->id, 'vehicle_id' => $checklist->vehicle_id]);
        $this->assertTrue($block->fresh()->trip_checklist_id === $checklist->id);

        $this->assertRejected(fn () => VehicleBlock::factory()->create(['trip_checklist_id' => (string) Str::uuid()]), 'block pointing at a missing checklist');

        DB::table('trip_checklists')->where('id', $checklist->id)->delete();

        $fresh = $block->fresh();
        $this->assertNotNull($fresh, 'the downtime record survives the checklist (retention prune)');
        $this->assertNull($fresh->trip_checklist_id);
    }

    public function test_sqlite_rebuild_of_vehicle_blocks_keeps_checks_and_indexes(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite rebuild only.');
        }

        $row = fn (array $override) => array_merge([
            'id' => (string) Str::uuid(), 'vehicle_id' => Vehicle::factory()->create()->id, 'block_type' => 'maintenance',
            'starts_at' => now(), 'reason' => 'x', 'origin' => 'manual',
        ], $override);
        $this->assertRejected(fn () => DB::table('vehicle_blocks')->insert($row(['block_type' => 'scrapped'])), 'block_type CHECK survives the rebuild');
        $this->assertRejected(fn () => DB::table('vehicle_blocks')->insert($row(['origin' => 'robot'])), 'origin CHECK survives the rebuild');
        $this->assertRejected(fn () => DB::table('vehicle_blocks')->insert($row(['vehicle_id' => (string) Str::uuid()])), 'vehicle FK survives the rebuild');

        $indexes = collect(DB::select("select name from sqlite_master where type = 'index' and tbl_name = 'vehicle_blocks' and sql is not null"))->pluck('name')->all();
        $this->assertContains('idx_vb_active_vehicle', $indexes);
        $this->assertContains('vehicle_blocks_vehicle_id_starts_at_index', $indexes);
    }

    public function test_trip_checklist_is_unique_per_trip_and_vehicle(): void
    {
        $first = $this->tripChecklist();

        $this->assertRejected(fn () => $this->tripChecklist(['trip_id' => $first->trip_id, 'vehicle_id' => $first->vehicle_id]), 'CHECKLIST_ALREADY_SUBMITTED');
        // After a vehicle swap the new vehicle needs its own checklist (OQ-S6-7).
        $this->tripChecklist(['trip_id' => $first->trip_id]);
        $this->assertSame(2, TripChecklist::where('trip_id', $first->trip_id)->count());

        $this->assertFalse($first->fresh()->has_failed_critical, 'flags default to false');
        $this->assertFalse($first->fresh()->has_failed_noncritical);
    }

    public function test_checklist_foreign_keys_are_restrict_and_results_cascade(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $checklist = $this->tripChecklist();
        $this->checklistResult($checklist->id, ['item_key' => 'tyres']);
        $this->checklistResult($checklist->id, ['item_key' => 'brakes', 'ok' => false, 'note' => 'worn']);
        $this->assertRejected(fn () => $this->checklistResult($checklist->id, ['item_key' => 'tyres']), 'one result per item');

        $this->assertRejected(fn () => DB::table('trips')->where('id', $checklist->trip_id)->delete(), 'trip with a checklist');
        $this->assertRejected(fn () => DB::table('vehicles')->where('id', $checklist->vehicle_id)->delete(), 'vehicle with a checklist');
        $this->assertRejected(fn () => DB::table('users')->where('id', $checklist->submitted_by)->delete(), 'submitter');

        $this->assertEqualsCanonicalizing(['tyres', 'brakes'], $checklist->results()->pluck('item_key')->all());
        DB::table('trip_checklists')->where('id', $checklist->id)->delete();
        $this->assertSame(0, DB::table('trip_checklist_results')->count());
    }

    public function test_result_copies_label_and_critical_flag(): void
    {
        $checklist = $this->tripChecklist();
        $result = $this->checklistResult($checklist->id, ['item_key' => 'lights', 'label' => 'Lampu', 'critical' => true, 'ok' => false, 'note' => 'left lamp out']);

        ChecklistItem::where('item_key', 'lights')->firstOrFail()->forceFill(['label' => 'Lampu utama', 'critical' => false])->save();

        $stored = $result->fresh();
        $this->assertSame('Lampu', $stored->label, 'history is not rewritten by a template edit');
        $this->assertTrue($stored->critical);
        $this->assertFalse($stored->ok);
    }

    public function test_check_in_is_unique_per_trip_and_crew_member(): void
    {
        $first = $this->checkIn();

        $this->assertRejected(fn () => $this->checkIn(['trip_id' => $first->trip_id, 'crew_member_id' => $first->crew_member_id]), 'a second check-in');
        $this->assertNotNull($this->checkIn(['trip_id' => $first->trip_id])->id, 'another crew member of the trip');
        $this->assertFalse($first->fresh()->on_behalf);
        $this->assertNull($first->fresh()->client_at);
    }

    public function test_loading_check_is_one_per_trip_with_a_result_check(): void
    {
        $check = $this->loadingCheck();

        $this->assertRejected(fn () => $this->loadingCheck(['trip_id' => $check->trip_id, 'plan_id' => $check->plan_id]), 'one loading check per trip');
        $this->assertRejected(fn () => $this->loadingCheck(['result' => 'maybe']), 'result');
        $this->assertSame('not_ok', $this->loadingCheck(['result' => 'not_ok', 'note' => 'seal open'])->result);
        $this->assertRejected(fn () => DB::table('distribution_plans')->where('id', $check->plan_id)->delete(), 'plan with a loading check');
    }

    public function test_change_proposal_rules(): void
    {
        $item = ChecklistItem::where('item_key', 'p3k')->firstOrFail();
        $requester = User::factory()->create();

        $pending = $this->checklistChange(['item_id' => $item->id, 'requested_by' => $requester->id]);
        $this->assertSame(['critical' => true], $pending->fresh()->proposed);

        $this->assertRejected(fn () => $this->checklistChange(['item_id' => $item->id]), 'one pending change per item');
        $this->assertRejected(fn () => $this->checklistChange(['status' => 'approved']), 'status');
        $this->assertRejected(fn () => $this->checklistChange(['kind' => 'delete']), 'kind');
        $this->assertRejected(fn () => $this->checklistChange(['status' => 'confirmed', 'decided_by' => $requester->id, 'decided_at' => now(), 'requested_by' => $requester->id]), 'self confirmation (SOD-18)');

        // A decided change no longer blocks a new proposal; proposals for new items (item_id NULL) are not deduplicated.
        $pending->forceFill(['status' => 'confirmed', 'decided_by' => User::factory()->create()->id, 'decided_at' => now()])->save();
        $this->checklistChange(['item_id' => $item->id]);
        $this->checklistChange(['kind' => 'create', 'item_id' => null, 'proposed' => ['item_key' => 'x', 'label' => 'X']]);
        $this->checklistChange(['kind' => 'create', 'item_id' => null, 'proposed' => ['item_key' => 'y', 'label' => 'Y']]);

        $this->assertRejected(fn () => DB::table('checklist_items')->where('id', $item->id)->delete(), 'an item with changes is RESTRICT');
    }

    public function test_guarded_columns_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);
        ChecklistItem::create(['item_key' => 'wipers', 'label' => 'Wiper', 'sort_order' => 100, 'critical' => true]);
    }

    public function test_change_decision_columns_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);
        ChecklistItemChange::create(['kind' => 'update', 'proposed' => [], 'status' => 'confirmed']);
    }

    public function test_down_refuses_while_operational_rows_exist(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        foreach ([
            'trip_checklists' => fn () => $this->tripChecklist(),
            'trip_checklist_results' => fn () => $this->checklistResult($this->tripChecklist()->id),
            'trip_check_ins' => fn () => $this->checkIn(),
            'trip_loading_checks' => fn () => $this->loadingCheck(),
            'checklist_item_changes' => fn () => $this->checklistChange(),
        ] as $table => $make) {
            $make();
            try {
                $this->migration()->down();
                $this->fail("down() must refuse while $table has rows");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('017 down refused', $e->getMessage());
            }
            foreach (self::TABLES as $t) {
                $this->assertTrue(Schema::hasTable($t), "$t untouched after a refusal");
            }
            foreach (['trip_loading_checks', 'trip_check_ins', 'trip_checklist_results', 'trip_checklists', 'checklist_item_changes'] as $t) {
                DB::table($t)->delete();
            }
        }
    }

    public function test_down_refuses_a_customised_template(): void
    {
        ChecklistItem::forceCreate(['item_key' => 'wipers', 'label' => 'Wiper', 'sort_order' => 100, 'critical' => false]);
        try {
            $this->migration()->down();
            $this->fail('a new item is customer data');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('customised', $e->getMessage());
        }
        DB::table('checklist_items')->where('item_key', 'wipers')->delete();

        ChecklistItem::where('item_key', 'brakes')->firstOrFail()->forceFill(['updated_by' => User::factory()->create()->id])->save();
        $this->expectException(RuntimeException::class);
        $this->migration()->down();
    }

    public function test_down_drops_the_block_foreign_key_and_up_restores_it(): void
    {
        $this->migration()->down();
        // Without the FK the column is a plain uuid again, as 011 left it.
        $block = VehicleBlock::factory()->create(['trip_checklist_id' => (string) Str::uuid()]);
        $this->assertNotNull($block->id);
        $block->delete();

        $this->migration()->up();
        $this->assertRejected(fn () => VehicleBlock::factory()->create(['trip_checklist_id' => (string) Str::uuid()]), 'FK is back');
    }

    public function test_four_eyes_allows_the_requester_to_cancel_but_not_to_decide(): void
    {
        $user = User::factory()->create();
        $item = ChecklistItem::where('item_key', 'apar')->firstOrFail();

        $cancelled = $this->checklistChange(['item_id' => $item->id, 'requested_by' => $user->id, 'status' => 'cancelled', 'decided_by' => $user->id, 'decided_at' => now()]);
        $this->assertSame('cancelled', $cancelled->fresh()->status);

        foreach (['confirmed', 'rejected'] as $status) {
            $this->assertRejected(fn () => $this->checklistChange(['requested_by' => $user->id, 'status' => $status, 'decided_by' => $user->id, 'decided_at' => now()]), "self $status");
        }
        $this->assertSame('confirmed', $this->checklistChange(['requested_by' => $user->id, 'status' => 'confirmed', 'decided_by' => User::factory()->create()->id, 'decided_at' => now()])->status);
    }

    public function test_down_setting_removal_rules(): void
    {
        $other = User::factory()->create();
        // false but attributed: kept
        AppSetting::findOrFail('checklist_critical_default')->forceFill(['updated_by' => $other->id])->save();
        $this->migration()->down();
        $this->assertFalse(AppSetting::findOrFail('checklist_critical_default')->value);
        $this->migration()->up();
        // true and unattributed: kept
        AppSetting::findOrFail('checklist_critical_default')->forceFill(['value' => true, 'updated_by' => null])->save();
        $this->migration()->down();
        $this->assertTrue(AppSetting::findOrFail('checklist_critical_default')->value);
        $this->migration()->up();
        // an unrelated false-valued unattributed key survives
        DB::table('app_settings')->where('key', 'checklist_critical_default')->delete();
        DB::table('app_settings')->insert(['key' => 'other_flag', 'value' => 'false']);
        $this->migration()->down();
        $this->assertNotNull(AppSetting::find('other_flag'));
    }

    public function test_schema_details(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite catalogue; PostgreSQL is asserted in ReadinessSchemaPgTest.');
        }
        $this->assertSame(1, DB::selectOne("select count(*) c from pragma_table_info('checklist_items') where name = 'critical' and dflt_value is null")->c, 'no DB default on critical');
        $this->assertContains('trip_checklists_vehicle_id_received_at_index', collect(DB::select("select name from sqlite_master where type = 'index' and tbl_name = 'trip_checklists'"))->pluck('name')->all());
        DB::table('checklist_items')->insert(['id' => $id = (string) Str::uuid(), 'item_key' => 'raw', 'label' => 'r', 'critical' => 0, 'sort_order' => 1]);
        $this->assertEquals(1, DB::table('checklist_items')->where('id', $id)->value('is_active'));
    }

    public function test_sqlite_rebuild_keeps_block_rows_byte_equal_both_ways(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite rebuild only.');
        }
        $this->migration()->down();
        VehicleBlock::factory()->count(3)->sequence(['reason' => 'a'], ['reason' => 'b'], ['reason' => 'c'])->create();
        $before = DB::table('vehicle_blocks')->orderBy('reason')->get()->map(fn ($r) => (array) $r)->all();

        $this->migration()->up();
        $this->assertSame($before, DB::table('vehicle_blocks')->orderBy('reason')->get()->map(fn ($r) => (array) $r)->all());
        $this->assertSame([], DB::select('pragma foreign_key_check'));

        $this->migration()->down();
        $this->assertSame($before, DB::table('vehicle_blocks')->orderBy('reason')->get()->map(fn ($r) => (array) $r)->all());
        $this->assertSame([], DB::select('pragma foreign_key_check'));
        $this->migration()->up();
    }
}
