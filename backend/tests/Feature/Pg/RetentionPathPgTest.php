<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Identity\Models\RoleMigrationBatch;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;
use Tests\Support\ProtectedRows;

/**
 * T-046 QA F2: the owner retention path of EVERY table that has a DELETE trigger (DATABASE-SCHEMA 18.1a, migration 021).
 * The expected retention rule below is written by hand from the spec, NOT read back from the trigger: a typo in the
 * migration (wrong column, `!` that should be a date, a date that should be `!`) must fail here. The suite connects as
 * dms_owner, which owns the tables; every row is created inside the test transaction and rolled back with it.
 *
 * Rule: a column name = the owner may delete rows older than `dms.retention_horizon`; '' = no row age (child rows go
 * with or before their parent); '!' = never, not even for the owner.
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class RetentionPathPgTest extends PgTestCase
{
    use DatabaseTransactions, ProtectedRows;

    /** @var array<string, string> table => retention rule */
    private const RULES = [
        'audit_logs' => 'created_at',
        'plan_versions' => 'created_at',
        'field_events' => 'received_at',
        'field_event_discards' => 'received_at',
        'erp_sync_run_items' => 'created_at',
        'request_approvals' => 'decided_at',
        'user_role_snapshots' => '!',
        'user_status_snapshots' => '!',
        'role_permission_snapshots' => '!',
        'trip_checklists' => 'received_at',
        'trip_checklist_results' => '',
        'trip_check_ins' => 'received_at',
        'field_uploads' => 'received_at',
        'field_event_reviews' => 'created_at',
        'field_assist_sessions' => 'created_at',
        'trip_assignment_history' => 'assigned_at',
        'role_change_requests' => 'created_at',
        'role_migration_batches' => 'taken_at',
        'checklist_item_changes' => '!',
        'roles' => '!',
        'setup_mode_closures' => '!',
    ];

    /** @return array<string, array{0:string,1:string}> */
    public static function ruleProvider(): array
    {
        $rows = [];
        foreach (self::RULES as $table => $rule) {
            if ($rule === '') {
                continue; // child table: test_a_child_row_goes_with_its_parent
            }
            $rows[$table] = [$table, $rule];
        }

        return $rows;
    }

    private function setHorizon(?string $interval): void
    {
        DB::selectOne(
            "select set_config('dms.retention_horizon', coalesce(to_char((now() at time zone 'UTC') - ?::interval, 'YYYY-MM-DD HH24:MI:SS'), ''), true)",
            [$interval]
        );
    }

    /** @return array<string, string> primary key of one row whose retention column is about 200 days old */
    private function agedRow(string $table): array
    {
        $old = now()->subDays(200);
        $make = fn (string $class, array $attributes = []) => ['id' => $class::factory()->create($attributes)->id];

        return match ($table) {
            'field_uploads' => $make(FieldUpload::class, ['received_at' => $old]),
            'field_event_reviews' => $make(FieldEventReview::class, ['created_at' => $old]),
            'field_assist_sessions' => $make(FieldAssistSession::class, ['created_at' => $old]),
            'trip_assignment_history' => $make(TripAssignmentHistory::class, ['assigned_at' => $old]),
            'role_change_requests' => $make(RoleChangeRequest::class, ['created_at' => $old]),
            'role_migration_batches' => $make(RoleMigrationBatch::class, ['taken_at' => $old]),
            'checklist_item_changes' => ['id' => $this->checklistChange(['requested_at' => $old])->id],
            'roles' => ['id' => $this->insertRole('ret-'.substr((string) Str::uuid(), 0, 8), ['created_at' => $old, 'updated_at' => $old])],
            default => $this->protectedRow($table),
        };
    }

    private function exists(string $table, array $key): bool
    {
        return DB::table($table)->where($key)->exists();
    }

    /** F3: the tables with a retention DELETE trigger, and the rule each carries, come from the catalog and match RULES. */
    public function test_the_delete_triggers_in_the_catalog_match_the_expected_rules(): void
    {
        $actual = [];
        foreach (DB::select(
            "select t.tgrelid::regclass::text as tbl, convert_from(substring(t.tgargs from 1 for length(t.tgargs) - 1), 'SQL_ASCII') as rule
             from pg_trigger t where not t.tgisinternal and t.tgfoid = 'public.dms_guard_delete'::regproc"
        ) as $row) {
            $actual[$row->tbl] = $row->rule;
        }
        $expected = self::RULES;
        ksort($actual);
        ksort($expected);

        $this->assertSame($expected, $actual);
    }

    #[DataProvider('ruleProvider')]
    public function test_owner_retention_delete_follows_the_rule_of_the_table(string $table, string $rule): void
    {
        $key = $this->agedRow($table);

        if ($rule !== '!') {
            // precondition: the retention column really is older than the horizon used below (not an accident of the fixture)
            $this->assertTrue(
                DB::table($table)->where($key)->whereRaw("{$rule} < now() - interval '150 days'")->exists(),
                "{$table}.{$rule} of the fixture row is older than 150 days"
            );
        }

        $this->setHorizon(null);
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "{$table}: no horizon");
        $this->assertTrue($this->exists($table, $key), "{$table}: row stays without a horizon");

        if ($rule === '!') {
            $this->setHorizon('100 days');
            $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "{$table}: never deletable");
            $this->setHorizon('3650 days');
            $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "{$table}: never deletable, any horizon");
            $this->assertTrue($this->exists($table, $key), "{$table}: row stays for the owner with a valid horizon");

            return;
        }

        $this->setHorizon('300 days');
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "{$table}: row newer than the horizon");
        $this->assertTrue($this->exists($table, $key), "{$table}: row newer than the horizon stays");

        $this->setHorizon('100 days');
        $this->assertSame(1, DB::table($table)->where($key)->delete(), "{$table}: row older than the horizon goes");
        $this->assertFalse($this->exists($table, $key));
    }

    public function test_a_child_row_goes_with_its_parent(): void
    {
        $this->assertSame('', self::RULES['trip_checklist_results']);
        $parent = $this->tripChecklist(['received_at' => now()->subDays(200)]);
        $child = $this->checklistResult($parent->id);
        $key = ['id' => $child->id];

        $this->setHorizon(null);
        $this->assertTriggerRefuses(fn () => DB::table('trip_checklist_results')->where($key)->delete(), 'child: no horizon');

        // a '' rule needs no row age: the child (created just now) is deletable on its own with a valid horizon
        $this->setHorizon('100 days');
        $this->assertSame(1, DB::table('trip_checklist_results')->where($key)->delete(), 'child goes with a valid horizon');
        $this->assertFalse($this->exists('trip_checklist_results', $key));

        // and through the FK cascade of the parent delete
        $second = $this->checklistResult($parent->id, ['item_key' => 'lights']);
        $this->assertSame(1, DB::table('trip_checklists')->where('id', $parent->id)->delete(), 'old parent goes');
        $this->assertFalse($this->exists('trip_checklist_results', ['id' => $second->id]), 'child removed with the parent');

        // while a parent that is newer than the horizon cannot be deleted, so its children stay
        $fresh = $this->tripChecklist(['received_at' => now()]);
        $kept = $this->checklistResult($fresh->id);
        $this->assertTriggerRefuses(fn () => DB::table('trip_checklists')->where('id', $fresh->id)->delete(), 'fresh parent');
        $this->assertTrue($this->exists('trip_checklist_results', ['id' => $kept->id]));
    }
}
