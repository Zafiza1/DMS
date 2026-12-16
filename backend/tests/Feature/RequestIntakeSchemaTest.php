<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Domain\Requests\Models\RequestWarning;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/** T-042: migration 014 (request intake columns, ERP partial unique index, request_warnings), both engines. */
#[Group('pg-owner')]
class RequestIntakeSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_COLUMNS = [
        'source', 'entered_by', 'completed_by', 'submitted_by', 'requester_name', 'requester_contact', 'channel',
        'channel_ref', 'urgent_reason', 'erp_system', 'erp_doc_type', 'erp_doc_no', 'erp_doc_no_display',
        'erp_revision', 'erp_payload_hash', 'erp_snapshot', 'last_human_edit_at',
    ];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_140000_014_request_intake_columns.php');
    }

    private function dataMigration(): object
    {
        return require database_path('migrations/2026_12_05_150000_015_request_data_migration.php');
    }

    /** A request row as the ERP pull would write it. */
    private function erp(array $override = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'code' => 'DR-'.Str::random(10), 'request_type_id' => $this->typeId(),
            'requester_user_id' => null, 'department_id' => null, 'priority' => 'normal', 'status' => 'draft',
            'source' => 'erp', 'entered_by' => null, 'erp_system' => 'SAP', 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-0001',
            'erp_revision' => 0, 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
        ], $override);
    }

    /** A manual row: a human author and no ERP identity (both are PostgreSQL CHECKs). */
    private function manual(array $override = []): array
    {
        return $this->erp(array_merge(
            ['source' => 'manual', 'entered_by' => User::factory()->create()->id, 'erp_system' => null, 'erp_doc_type' => null, 'erp_doc_no' => null, 'erp_revision' => null],
            $override
        ));
    }

    private function typeId(): string
    {
        return RequestType::firstOrCreate(['code' => 'DLV'], ['name' => 'Sales Delivery', 'requires_business_ref' => true])->id;
    }

    private function assertRejected(callable $statement): void
    {
        try {
            DB::transaction($statement);
            $this->fail('the statement should have been rejected');
        } catch (QueryException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    public function test_adds_the_columns_with_their_defaults(): void
    {
        foreach (self::NEW_COLUMNS as $column) {
            $this->assertTrue(Schema::hasColumn('distribution_requests', $column), $column);
        }
        $this->assertTrue(Schema::hasColumn('request_attachments', 'purpose'));
        $this->assertTrue(Schema::hasTable('request_warnings'));
        // Deprecated columns stay (DATABASE-SCHEMA 12).
        $this->assertTrue(Schema::hasColumns('distribution_requests', ['is_emergency', 'emergency_reason']));

        $request = DistributionRequest::factory()->create();
        $row = DB::table('distribution_requests')->where('id', $request->id)->first();
        $this->assertSame('manual', $row->source);
        $this->assertSame($row->requester_user_id, $row->entered_by);
        $this->assertNull($row->channel);
        $this->assertNull($row->erp_system);
        $this->assertNull($row->urgent_reason);

        // Raw insert without status uses the new default.
        $raw = $this->manual(['entered_by' => $row->requester_user_id]);
        unset($raw['status']);
        DB::table('distribution_requests')->insert($raw);
        $this->assertSame('draft', DB::table('distribution_requests')->where('id', $raw['id'])->value('status'));
    }

    public function test_requester_and_department_are_nullable(): void
    {
        DB::table('distribution_requests')->insert($this->erp());

        $this->assertSame(1, DB::table('distribution_requests')->whereNull('requester_user_id')->whereNull('department_id')->count());
    }

    public function test_value_sets_are_checked(): void
    {
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->erp(['source' => 'sap'])));
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->erp(['channel' => 'fax'])));
        foreach (['memo', 'email', 'whatsapp', 'phone', 'other', null] as $channel) {
            DB::table('distribution_requests')->insert($this->erp(['erp_doc_no' => 'C-'.($channel ?? 'none'), 'channel' => $channel]));
        }
        $this->assertSame(6, DB::table('distribution_requests')->count());
    }

    public function test_erp_key_is_unique_only_for_erp_rows(): void
    {
        DB::table('distribution_requests')->insert($this->erp());

        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->erp()));
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->erp(['erp_doc_no' => 'SO-0001', 'erp_revision' => 3])));

        // Any part of the key differing is a different document.
        DB::table('distribution_requests')->insert($this->erp(['erp_doc_no' => 'SO-0002']));
        DB::table('distribution_requests')->insert($this->erp(['erp_doc_type' => 'PO']));
        DB::table('distribution_requests')->insert($this->erp(['erp_system' => 'ORACLE']));

        // The index is partial (WHERE source = 'erp'): manual rows (no ERP identity) never collide with it.
        DB::table('distribution_requests')->insert($this->manual());
        DB::table('distribution_requests')->insert($this->manual());
        $this->assertSame(6, DB::table('distribution_requests')->count());
    }

    public function test_attribution_foreign_keys_restrict_deletion(): void
    {
        $author = User::factory()->create();
        DB::table('distribution_requests')->insert($this->manual(['entered_by' => $author->id, 'completed_by' => $author->id, 'submitted_by' => $author->id]));

        $this->assertRejected(fn () => DB::table('users')->where('id', $author->id)->delete());
        $this->assertTrue(DB::table('users')->where('id', $author->id)->exists());
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual(['entered_by' => (string) Str::uuid()])));
    }

    public function test_attachment_purpose_defaults_to_other_and_is_checked(): void
    {
        $request = DistributionRequest::factory()->create();
        $base = [
            'distribution_request_id' => $request->id, 'file_path' => 'x/memo.pdf', 'mime' => 'application/pdf', 'size_bytes' => 10,
            'original_name' => 'memo.pdf', 'uploaded_by' => $request->requester_user_id, 'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('request_attachments')->insert($base + ['id' => (string) Str::uuid()]);
        DB::table('request_attachments')->insert($base + ['id' => (string) Str::uuid(), 'purpose' => 'evidence']);

        $this->assertSame(['evidence', 'other'], DB::table('request_attachments')->orderBy('purpose')->pluck('purpose')->all());
        $this->assertRejected(fn () => DB::table('request_attachments')->insert($base + ['id' => (string) Str::uuid(), 'purpose' => 'photo']));
    }

    public function test_warnings_keep_one_open_row_per_request_and_code(): void
    {
        $request = DistributionRequest::factory()->create();
        $warning = fn (array $o = []) => $o + [
            'id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'code' => 'ERP_NEEDS_COMPLETION',
            'severity' => 'warning', 'status' => 'open', 'raised_at' => '2026-12-01 10:00:00',
        ];

        DB::table('request_warnings')->insert($warning());
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning()));
        DB::table('request_warnings')->insert($warning(['code' => 'ERP_REVISION_AVAILABLE']));
        DB::table('request_warnings')->insert($warning(['status' => 'resolved', 'resolved_at' => '2026-12-02 10:00:00']));
        DB::table('request_warnings')->insert($warning(['status' => 'acknowledged']));
        $this->assertSame(4, DB::table('request_warnings')->count());

        // Resolving the open one lets the code be raised again.
        DB::table('request_warnings')->where('code', 'ERP_NEEDS_COMPLETION')->where('status', 'open')->update(['status' => 'resolved']);
        DB::table('request_warnings')->insert($warning());

        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'X', 'severity' => 'fatal'])));
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'Y', 'status' => 'closed'])));
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'Z', 'distribution_request_id' => (string) Str::uuid()])));
    }

    public function test_warnings_cascade_with_the_request(): void
    {
        $request = DistributionRequest::factory()->create();
        RequestWarning::create(['distribution_request_id' => $request->id, 'code' => 'ERP_DOCUMENT_CANCELLED', 'severity' => 'info', 'status' => 'open', 'raised_at' => now(), 'data' => ['field' => 'qty']]);
        $this->assertSame(['field' => 'qty'], $request->warnings()->first()->data);

        $request->delete();

        $this->assertSame(0, DB::table('request_warnings')->count());
    }

    public function test_model_columns_round_trip(): void
    {
        $user = User::factory()->create();
        $request = DistributionRequest::factory()->create([
            'entered_by' => $user->id, 'submitted_by' => $user->id, 'requester_name' => 'Bu Sari', 'channel' => 'memo', 'channel_ref' => 'MEMO/12',
            'urgent_reason' => 'Pelanggan menunggu', 'last_human_edit_at' => '2026-12-01 10:00:00',
        ]);
        $erp = DistributionRequest::factory()->create([
            'source' => 'erp', 'entered_by' => null, 'completed_by' => $user->id, 'erp_system' => 'SAP', 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-9',
            'erp_revision' => 2, 'erp_snapshot' => ['lines' => 3],
        ]);

        $fresh = $request->fresh();
        $this->assertSame('manual', DB::table('distribution_requests')->where('id', $request->id)->value('source'));
        $this->assertSame(2, $erp->fresh()->erp_revision);
        $this->assertSame(['lines' => 3], $erp->fresh()->erp_snapshot);
        $this->assertSame($user->id, $erp->fresh()->completedBy->id);
        $this->assertSame('Bu Sari', $fresh->requester_name);
        $this->assertSame($user->id, $fresh->enteredBy->id);
        $this->assertSame('2026-12-01', $fresh->last_human_edit_at->toDateString());
    }

    public function test_backfill_sets_entered_by_and_submitted_by_and_is_repeatable(): void
    {
        $migration = $this->migration();
        $migration->down();
        try {
            $user = User::factory()->create();
            $department = Department::firstOrCreate(['code' => 'SALES'], ['name' => 'Sales'])->id;
            $legacy = fn (string $code, ?string $submittedAt) => [
                'id' => (string) Str::uuid(), 'code' => $code, 'request_type_id' => $this->typeId(), 'requester_user_id' => $user->id,
                'department_id' => $department, 'priority' => 'normal', 'status' => 'submitted', 'submitted_at' => $submittedAt,
                'created_at' => '2026-11-01 10:00:00', 'updated_at' => '2026-11-01 10:00:00',
            ];
            $submitted = $legacy('DR-1', '2026-11-01 10:00:00');
            $notSubmitted = $legacy('DR-2', null);
            DB::table('distribution_requests')->insert([$submitted, $notSubmitted]);

            $migration->up();

            $a = DB::table('distribution_requests')->where('id', $submitted['id'])->first();
            $b = DB::table('distribution_requests')->where('id', $notSubmitted['id'])->first();
            $this->assertSame($user->id, $a->entered_by);
            $this->assertSame($user->id, $a->submitted_by);
            $this->assertSame($user->id, $b->entered_by);
            $this->assertNull($b->submitted_by, 'submitted_by only where submitted_at is set');
            $this->assertSame('manual', $a->source);
            $this->assertNull($a->completed_by);
            $this->assertSame('submitted', $a->status, 'existing statuses are not changed by 014');
        } finally {
            $this->assertTrue(Schema::hasColumn('distribution_requests', 'entered_by'), 'the schema is left as found');
        }
    }

    public function test_down_restores_the_old_shape_and_up_runs_again(): void
    {
        $migration = $this->migration();
        $request = DistributionRequest::factory()->create(['status' => 'submitted']);
        $locationColumn = Schema::hasColumn('request_locations', 'location_id');

        $migration->down();

        foreach (self::NEW_COLUMNS as $column) {
            $this->assertFalse(Schema::hasColumn('distribution_requests', $column), $column);
        }
        $this->assertFalse(Schema::hasColumn('request_attachments', 'purpose'));
        $this->assertFalse(Schema::hasTable('request_warnings'));
        $this->assertSame($locationColumn, Schema::hasColumn('request_locations', 'location_id'), '014 never touches 013\'s column');
        $this->assertTrue(Schema::hasColumn('request_locations', 'location_id'));
        $names = array_column(Schema::getIndexes('distribution_requests'), 'name');
        foreach (['uq_dr_erp_key', 'idx_dr_source_status', 'idx_dr_dept_created', 'idx_dr_entered_created', 'idx_dr_created_at', 'idx_dr_business_ref'] as $index) {
            $this->assertNotContains($index, $names);
        }
        $columns = collect(Schema::getColumns('distribution_requests'))->keyBy('name');
        $this->assertFalse($columns['requester_user_id']['nullable']);
        $this->assertFalse($columns['department_id']['nullable']);
        $this->assertStringContainsString('submitted', (string) $columns['status']['default']);
        $this->assertSame('submitted', DB::table('distribution_requests')->where('id', $request->id)->value('status'));
        $this->assertSame(1, DB::table('distribution_requests')->count(), 'rows survive');
        $this->assertSame(['status', 'priority', 'needed_by'], collect(Schema::getIndexes('distribution_requests'))->firstWhere(fn ($i) => $i['columns'] === ['status', 'priority', 'needed_by'])['columns'], 'old indexes are kept');

        $migration->up();

        $this->assertTrue(Schema::hasColumn('distribution_requests', 'erp_snapshot'));
        $this->assertSame($request->requester_user_id, DB::table('distribution_requests')->where('id', $request->id)->value('entered_by'));
        $this->assertContains('uq_dr_erp_key', array_column(Schema::getIndexes('distribution_requests'), 'name'));
        $raw = $this->manual(['entered_by' => $request->requester_user_id]);
        unset($raw['status']);
        DB::table('distribution_requests')->insert($raw);
        $this->assertSame('draft', DB::table('distribution_requests')->where('id', $raw['id'])->value('status'));
    }

    public function test_down_stops_when_the_old_shape_cannot_be_restored(): void
    {
        $migration = $this->migration();
        $guarded = function (string $expected) use ($migration) {
            try {
                $migration->down();
                $this->fail('down() must refuse');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($expected, $e->getMessage());
            }
            // Nothing changed: the new columns are all still there.
            $this->assertTrue(Schema::hasColumn('distribution_requests', 'erp_snapshot'));
            $this->assertTrue(Schema::hasTable('request_warnings'));
        };

        // 1. ERP rows (they also have NULL requester and department).
        $erp = $this->erp();
        DB::table('distribution_requests')->insert($erp);
        $guarded('ERP requests exist');

        // 2. No ERP rows but a NULL requester.
        DB::table('distribution_requests')->where('id', $erp['id'])->update(['source' => 'manual', 'entered_by' => User::factory()->create()->id, 'erp_system' => null, 'erp_doc_type' => null, 'erp_doc_no' => null, 'erp_revision' => null]);
        $guarded('NULL requester_user_id or department_id');
        DB::table('distribution_requests')->where('id', $erp['id'])->delete();

        // 3. Warnings that would be lost.
        $request = DistributionRequest::factory()->create();
        DB::table('request_warnings')->insert(['id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'code' => 'ERP_NEEDS_COMPLETION', 'severity' => 'info', 'status' => 'open', 'raised_at' => now()]);
        $guarded('request_warnings holds rows');
        DB::table('request_warnings')->delete();

        // 4. A live 015 log (its rollback needs urgent_reason).
        $request->update(['status' => 'submitted']);
        $this->dataMigration()->migrate();
        $guarded('dms:migration-015-rollback');
    }
}
