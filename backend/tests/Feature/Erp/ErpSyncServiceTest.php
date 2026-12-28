<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Exceptions\ErpSyncInProgress;
use App\Domain\Integrations\Erp\Mapping\ErpPayloadMapper;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Integrations\Erp\Sync\ErpRunRegistry;
use App\Domain\Integrations\Erp\Sync\ErpSyncService;
use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Integrations\Models\ErpSyncRunItem;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-070: the ERP pull engine against the fixture-based mock (ADR-0005 D3, D5-D8). */
class ErpSyncServiceTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function request(string $docNo): DistributionRequest
    {
        return DistributionRequest::query()->where('source', 'erp')->where('erp_doc_no', $docNo)->firstOrFail();
    }

    private function item(ErpSyncRun $run, string $docNo): ErpSyncRunItem
    {
        return ErpSyncRunItem::query()->where('run_id', $run->id)->where('doc_no', $docNo)->firstOrFail();
    }

    public function test_creates_in_review(): void
    {
        $run = $this->sync($this->erpMock('run1'));

        $so = $this->request('SO-1001');
        $this->assertSame(RequestStatus::InReview, $so->status);
        $this->assertSame('erp', $so->source);
        $this->assertNull($so->entered_by);
        $this->assertSame('ERP-A', $so->erp_system);
        $this->assertSame(1, $so->erp_revision);
        $this->assertSame(64, strlen($so->erp_payload_hash));
        $this->assertSame('DLV', $so->requestType->code);
        $this->assertSame('PUP', $this->request('PO-2001')->requestType->code);
        $this->assertSame(['pickup', 'delivery'], $so->locations()->orderBy('seq')->pluck('role')->all());
        $this->assertSame('created', $this->item($run, 'SO-1001')->outcome);
        $this->assertNotNull($so->submitted_at);
    }

    public function test_incomplete_becomes_draft_with_warnings(): void
    {
        $run = $this->sync($this->erpMock('run1'));

        $draft = $this->request('SO-1002');
        $this->assertSame(RequestStatus::Draft, $draft->status);
        $warning = $draft->warnings()->where('code', 'ERP_NEEDS_COMPLETION')->firstOrFail();
        $this->assertSame('open', $warning->status);
        $this->assertSame($run->id, $warning->raised_by_run_id);
        $this->assertContains('locations.1.location_id', $warning->data['fields']);
        $item = $this->item($run, 'SO-1002');
        $this->assertSame('created', $item->outcome);
        $this->assertContains('locations.1.location_id', $item->field_names);

        // Complete document with a missing line weight: in_review plus the weight warning, not a draft.
        $weightless = $this->request('SO-1003');
        $this->assertSame(RequestStatus::InReview, $weightless->status);
        $this->assertTrue($weightless->warnings()->where('code', 'WEIGHT_MISSING_ENTRY')->where('status', 'open')->exists());

        $this->assertSame(5, $run->docs_created);
        // Two documents with warnings of their own plus the PC-07 hints (first document of a partner, partner not in the master).
        $this->assertSame(4, $run->docs_warned);
    }

    public function test_the_completion_warning_names_the_stop_instead_of_the_field(): void
    {
        $this->sync($this->erpMock('run1'));
        $draft = $this->request('SO-1002');
        $stop = $draft->locations()->where('seq', 2)->firstOrFail();
        $this->seed(DmsSeeder::class);
        $this->actingAs(User::query()->where('email', 'distadmin@dms.local')->firstOrFail());

        foreach (["/api/v1/requests/{$draft->id}" => 'data.warnings', "/api/v1/requests/{$draft->id}/warnings" => 'data'] as $url => $path) {
            $message = collect($this->getJson($url)->assertOk()->json($path))->firstWhere('code', 'ERP_NEEDS_COMPLETION')['message'];
            $this->assertStringContainsString("lokasi titik 2 (kirim ke {$stop->location_name})", $message);
            $this->assertStringNotContainsString('location_id', $message);
        }
    }

    public function test_run_counts_status_and_cursor(): void
    {
        $run = $this->sync($this->erpMock('run1'));

        $this->assertSame('partial', $run->status); // one malformed document
        $this->assertSame(8, $run->docs_read);
        $this->assertSame(5, $run->docs_created);
        $this->assertSame(2, $run->docs_skipped); // duplicate key, unmapped type
        $this->assertSame(1, $run->docs_failed);
        $this->assertSame('PAYLOAD_INVALID', $run->error_code); // the unidentifiable payload is surfaced on the run (review F3)
        $this->assertSame('2026-12-15 08:00:00', DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at'));
        $this->assertNull(DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('owner_run_id'));
        $this->assertSame('2026-12-15 08:00:00', $run->cursor_after->format('Y-m-d H:i:s'));
    }

    public function test_duplicate_and_unmapped_are_skipped_with_reason(): void
    {
        $run = $this->sync($this->erpMock('run1'));

        // "so-1001 " normalises to the key of SO-1001 (D5): same request, stale revision.
        $this->assertSame(1, DistributionRequest::where('source', 'erp')->where('erp_doc_no', 'SO-1001')->count());
        $skipped = ErpSyncRunItem::where('run_id', $run->id)->where('outcome', 'skipped')->pluck('reason_code', 'doc_no')->all();
        $this->assertSame('STALE_REVISION', $skipped['SO-1001']);
        $this->assertSame('UNMAPPED_DOC_TYPE', $skipped['ZZ-1']);
    }

    public function test_erp_never_sets_cargo_dimensions_and_a_revision_keeps_them(): void
    {
        $adapter = $this->erpMock('run1');
        $this->sync($adapter);
        $so = $this->request('SO-1004');
        $this->assertNull($so->cargo_weight_kg);
        $this->assertNull($so->cargo_volume_m3);
        $this->assertNull($so->cargo_area_m2);

        // T-091 (CR-0002): Distribution fills them; a later ERP revision must not wipe them.
        $so->update(['cargo_weight_kg' => 700, 'cargo_volume_m3' => 3, 'cargo_area_m2' => 2]);
        $adapter->load(base_path('tests/Fixtures/erp/revision-run2.json'));
        $this->sync($adapter);

        $updated = $this->request('SO-1004');
        $this->assertSame(2, $updated->erp_revision);
        $this->assertSame('700.00', $updated->cargo_weight_kg);
        $this->assertSame('3.000', $updated->cargo_volume_m3);
        $this->assertSame('2.00', $updated->cargo_area_m2);
    }

    public function test_revision_rules(): void
    {
        $adapter = $this->erpMock('run1');
        $this->sync($adapter);
        $adapter->load(base_path('tests/Fixtures/erp/revision-run2.json'));
        $run2 = $this->sync($adapter);

        // Higher revision, nobody edited: the request follows the ERP.
        $updated = $this->request('SO-1004');
        $this->assertSame(2, $updated->erp_revision);
        $this->assertSame('20.000', $updated->items()->first()->qty);
        $this->assertSame('updated', $this->item($run2, 'SO-1004')->outcome);

        // Cancelled in the ERP: no automatic change, a warning for Distribution.
        $cancelled = $this->request('SO-1001');
        $this->assertSame(RequestStatus::InReview, $cancelled->status);
        $this->assertTrue($cancelled->warnings()->where('code', 'ERP_DOCUMENT_CANCELLED')->where('status', 'open')->exists());
        $this->assertSame('warning', $this->item($run2, 'SO-1001')->outcome);

        // Same cancelled document again: nothing new.
        $run3 = $this->sync($adapter);
        $this->assertSame('skipped', $this->item($run3, 'SO-1001')->outcome);
        $this->assertSame(1, $cancelled->warnings()->where('code', 'ERP_DOCUMENT_CANCELLED')->count());
    }

    public function test_stale_and_terminal_and_after_validation(): void
    {
        $adapter = $this->erpMock('run1');
        $this->sync($adapter);

        $this->request('SO-1004')->forceFill(['status' => RequestStatus::Validated])->save();
        $this->request('SO-1003')->forceFill(['status' => RequestStatus::Cancelled])->save();
        $run = $this->sync($this->setOf(
            $adapter,
            $this->erpDoc('SO', 'SO-1001', 0, '2026-12-15T09:00:00+00:00'),
            $this->erpDoc('SO', 'SO-1003', 5, '2026-12-15T09:01:00+00:00'),
            $this->erpDoc('SO', 'SO-1004', 3, '2026-12-15T09:02:00+00:00'),
        ));

        $this->assertSame('STALE_REVISION', $this->item($run, 'SO-1001')->reason_code);
        $this->assertSame('REQUEST_TERMINAL', $this->item($run, 'SO-1003')->reason_code);
        $this->assertSame('ERP_REVISION_AFTER_VALIDATION', $this->item($run, 'SO-1004')->reason_code);
        $this->assertSame(RequestStatus::Validated, $this->request('SO-1004')->status);
        $this->assertSame(1, $this->request('SO-1004')->erp_revision);
    }

    public function test_human_edit_preserved(): void
    {
        $adapter = $this->erpMock('run1');
        $this->sync($adapter);
        $request = $this->request('SO-1004');
        $request->forceFill(['description' => 'Edit manusia', 'last_human_edit_at' => now()])->save();

        $at = '2026-12-15T09:00:00+00:00';
        $run = $this->sync($this->setOf($adapter, $this->erpDoc('SO', 'SO-1004', 2, $at, ['remarks' => 'dari ERP', 'lines' => [['description' => 'Baru', 'qty' => 99, 'uom' => 'bag']]])));

        $request->refresh();
        $this->assertSame('Edit manusia', $request->description);
        $this->assertSame(1, $request->erp_revision); // the revision waits in the warning
        $this->assertSame('10.000', $request->items()->first()->qty);
        $warning = $request->warnings()->where('code', 'ERP_REVISION_AVAILABLE')->firstOrFail();
        $this->assertSame(2, $warning->data['revision']);
        $this->assertSame('warning', $this->item($run, 'SO-1004')->outcome);

        // The same pending revision on the next run is not raised again.
        $again = $this->sync($adapter);
        $this->assertSame('skipped', $this->item($again, 'SO-1004')->outcome);
        $this->assertSame(1, $request->warnings()->where('code', 'ERP_REVISION_AVAILABLE')->count());
    }

    public function test_draft_completed_by_new_revision_moves_to_in_review(): void
    {
        $adapter = $this->erpMock('run1');
        $this->sync($adapter);
        $this->assertSame(RequestStatus::Draft, $this->request('SO-1002')->status);

        $this->sync($this->setOf($adapter, $this->erpDoc('SO', 'SO-1002', 2, '2026-12-15T09:00:00+00:00')));

        $request = $this->request('SO-1002');
        $this->assertSame(RequestStatus::InReview, $request->status);
        $this->assertSame('resolved', $request->warnings()->where('code', 'ERP_NEEDS_COMPLETION')->firstOrFail()->status);
    }

    public function test_rerun_is_idempotent(): void
    {
        $adapter = $this->erpMock('run1');
        $this->sync($adapter);
        $before = DistributionRequest::count();
        $snapshot = DistributionRequest::query()->orderBy('code')->pluck('updated_at', 'code')->map->toDateTimeString()->all();

        $second = $this->sync($adapter);

        $this->assertSame($before, DistributionRequest::count());
        $this->assertSame(0, $second->docs_created + $second->docs_updated);
        $this->assertSame($snapshot, DistributionRequest::query()->orderBy('code')->pluck('updated_at', 'code')->map->toDateTimeString()->all());
    }

    public function test_one_failure_does_not_stop_run(): void
    {
        $run = $this->sync($this->erpMock('mixed-page'));

        $this->assertSame('partial', $run->status);
        $this->assertSame(2, $run->docs_created);
        $this->assertSame(1, $run->docs_failed);
        $failed = $this->item($run, 'SO-3002');
        $this->assertSame('failed', $failed->outcome);
        $this->assertSame('PAYLOAD_INVALID', $failed->reason_code);
        $this->assertContains('revision', $failed->field_names);
        $this->assertNotNull($this->request('SO-3003'));
    }

    public function test_failed_document_holds_the_cursor_until_quarantine(): void
    {
        $adapter = $this->erpMock('mixed-page');
        $cursor = fn () => DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at');

        for ($n = 1; $n <= 4; $n++) {
            $this->sync($adapter);
            $this->assertSame('2026-12-15 01:00:00', $cursor(), "run $n holds the cursor at the last contiguous success");
            $this->assertSame($n, ErpSyncFailure::firstOrFail()->consecutive_failures);
        }

        $fifth = $this->sync($adapter);
        $failure = ErpSyncFailure::firstOrFail();
        $this->assertNotNull($failure->quarantined_at);
        $this->assertSame('2026-12-15 03:00:00', $cursor(), 'quarantine releases the cursor');
        $this->assertSame('failed', $this->item($fifth, 'SO-3002')->outcome);

        // The cursor is past it now; rewind to prove a quarantined document is skipped, not retried.
        DB::table('erp_sync_cursors')->update(['last_changed_at' => null, 'last_doc_key' => null]);
        $sixth = $this->sync($adapter);
        $this->assertSame('QUARANTINED', $this->item($sixth, 'SO-3002')->reason_code);
        $this->assertSame('succeeded', $sixth->status);
    }

    public function test_success_clears_the_failure_counter_and_a_new_revision_resets_it(): void
    {
        $adapter = $this->erpMock('mixed-page');
        $this->sync($adapter);
        $this->assertSame(1, ErpSyncFailure::count());
        $this->assertNull(ErpSyncFailure::first()->retried_at);

        $this->sync($this->setOf($adapter, $this->erpDoc('SO', 'SO-3002', 2, '2026-12-15T02:00:00+00:00')));

        $failure = ErpSyncFailure::firstOrFail(); // never deleted (no DELETE grant), closed by a retried_at stamp
        $this->assertNotNull($failure->retried_at);
        $this->assertNull($failure->retried_by);
        $this->assertNull($failure->quarantined_at);

        // A later failure of the same document starts counting again from 1.
        $this->sync($this->setOf($adapter, $this->erpDoc('SO', 'SO-3002', 3, '2026-12-15T02:30:00+00:00', ['revision' => -1])));
        $failure->refresh();
        $this->assertSame(1, $failure->consecutive_failures);
        $this->assertNull($failure->retried_at);
    }

    public function test_erp_down_fails_the_run_without_touching_anything(): void
    {
        $run = $this->sync($this->erpMock('unreachable'));

        $this->assertSame('failed', $run->status);
        $this->assertSame('ERP_UNREACHABLE', $run->error_code);
        $this->assertSame(ErpRunRegistry::MESSAGES['ERP_UNREACHABLE'], $run->error_message);
        $this->assertSame(0, DistributionRequest::count());
        $this->assertNull(DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at'));
    }

    public function test_out_of_order_page_fails_the_run_without_moving_the_cursor(): void
    {
        $adapter = $this->setOf(
            new MockErpAdapter('ERP-A'),
            $this->erpDoc('SO', 'SO-9001', 1, '2026-12-15T05:00:00+00:00'),
            $this->erpDoc('SO', 'SO-9002', 1, '2026-12-15T04:00:00+00:00'),
        );

        $run = $this->sync($adapter);

        $this->assertSame('failed', $run->status);
        $this->assertSame('ERP_ORDER_VIOLATION', $run->error_code);
        $this->assertSame(0, DistributionRequest::count());
        $this->assertNull(DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at'));
    }

    public function test_changed_at_in_the_future_is_failed_and_never_moves_the_cursor(): void
    {
        $adapter = $this->setOf(
            new MockErpAdapter('ERP-A'),
            $this->erpDoc('SO', 'SO-9001', 1, '2026-12-15T11:00:00+00:00'),
            $this->erpDoc('SO', 'SO-9002', 1, '2026-12-16T11:00:00+00:00'),
        );

        $run = $this->sync($adapter);

        $this->assertSame('CHANGED_AT_IN_FUTURE', $this->item($run, 'SO-9002')->reason_code);
        $this->assertSame(1, DistributionRequest::count());
        $this->assertSame('2026-12-15 11:00:00', DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at'));
    }

    public function test_page_caps_end_the_run_partial_and_the_next_run_continues(): void
    {
        config(['erp.page_size' => 3, 'erp.max_pages' => 1]);
        $adapter = $this->erpMock('run1');

        $first = $this->sync($adapter);
        $this->assertSame('partial', $first->status);
        $this->assertSame('RUN_CAP_REACHED', $first->error_code);
        $this->assertSame(3, $first->docs_read);
        $this->assertSame('2026-12-15 03:00:00', DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at'));

        config(['erp.max_pages' => 20]);
        $second = $this->sync($adapter);
        $this->assertSame(5, DistributionRequest::count());
        $this->assertSame('PAYLOAD_INVALID', $second->error_code);
    }

    public function test_cancelled_before_import_is_skipped(): void
    {
        $run = $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-9001', 1, '2026-12-15T05:00:00+00:00', ['cancelled' => true])));

        $this->assertSame('CANCELLED_BEFORE_IMPORT', $this->item($run, 'SO-9001')->reason_code);
        $this->assertSame(0, DistributionRequest::count());
    }

    public function test_the_race_on_the_unique_key_is_treated_as_existing(): void
    {
        // Another worker commits the same key right after our read found nothing and before our insert: the read is
        // the only statement outside the create savepoint, so the competing row goes in when that read has run.
        $armed = true;
        DB::listen(function ($query) use (&$armed) {
            if ($armed && str_contains($query->sql, 'distribution_requests') && in_array('SO-9001', $query->bindings, true)) {
                $armed = false;
                DistributionRequest::factory()->create([
                    'source' => 'erp', 'entered_by' => null, 'requester_user_id' => null, 'erp_system' => 'ERP-A', 'erp_doc_type' => 'SO',
                    'erp_doc_no' => 'SO-9001', 'erp_revision' => 1, 'status' => RequestStatus::InReview,
                ]);
            }
        });

        $run = $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-9001', 1, '2026-12-15T05:00:00+00:00')));

        $this->assertSame(1, DistributionRequest::where('erp_doc_no', 'SO-9001')->count());
        $this->assertSame('STALE_REVISION', $this->item($run, 'SO-9001')->reason_code);
        $this->assertSame('succeeded', $run->status);
    }

    // ---- run takeover and fencing (T-043 review F7) -------------------------------------------------------------

    public function test_stale_running_run_is_taken_over_and_closed_as_abandoned(): void
    {
        $dead = ErpSyncRun::forceCreate(['system' => 'ERP-A', 'trigger' => 'schedule', 'status' => 'running', 'queued_at' => now()->subHour(), 'started_at' => now()->subHour(), 'heartbeat_at' => now()->subMinutes(30)]);
        DB::table('erp_sync_cursors')->insert(['system' => 'ERP-A', 'owner_run_id' => $dead->id, 'updated_at' => now()]);

        $run = $this->sync($this->erpMock('run1'));

        $dead->refresh();
        $this->assertSame('failed', $dead->status);
        $this->assertSame('RUN_ABANDONED', $dead->error_code);
        $this->assertNotNull($dead->finished_at);
        $this->assertNotSame($dead->id, $run->id);
        $this->assertSame('partial', $run->status);
        $this->assertSame(0, ErpSyncRun::active()->count());
    }

    public function test_a_live_run_is_not_taken_over(): void
    {
        $live = ErpSyncRun::forceCreate(['system' => 'ERP-A', 'trigger' => 'manual', 'status' => 'running', 'queued_at' => now(), 'started_at' => now()->subMinutes(2), 'heartbeat_at' => now()->subMinute()]);

        try {
            $this->sync($this->erpMock('run1'));
            $this->fail('expected ErpSyncInProgress');
        } catch (ErpSyncInProgress) {
            $this->assertSame('running', $live->refresh()->status);
            $this->assertSame(0, DistributionRequest::count());
        }
    }

    public function test_a_queued_run_row_is_promoted_not_duplicated(): void
    {
        $queued = ErpSyncRun::forceCreate(['system' => 'ERP-A', 'trigger' => 'manual', 'status' => 'queued', 'queued_at' => now()]);

        $run = app(ErpSyncService::class)->run('ERP-A', 'manual', null, $queued->id, $this->erpMock('run1'));

        $this->assertSame($queued->id, $run->id);
        $this->assertSame(1, ErpSyncRun::count());
        $this->assertSame('manual', $run->trigger);
    }

    public function test_a_worker_that_lost_ownership_writes_nothing_more(): void
    {
        $inner = $this->erpMock('run1');
        $adapter = new class($inner) implements ErpSourceAdapter
        {
            public function __construct(private readonly MockErpAdapter $inner) {}

            public function ping(): void {}

            public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
            {
                // Takeover while the page is in flight: another worker closes this run and clears the fence.
                DB::table('erp_sync_runs')->update(['status' => 'failed', 'finished_at' => now(), 'error_code' => 'RUN_ABANDONED']);
                DB::table('erp_sync_cursors')->update(['owner_run_id' => null]);

                return $this->inner->fetchChanges($since, $limit);
            }
        };

        $run = $this->sync($adapter);

        $this->assertSame(0, DistributionRequest::count());
        $this->assertSame(0, ErpSyncRunItem::count());
        $this->assertSame('RUN_ABANDONED', $run->error_code);
        $this->assertNull(DB::table('erp_sync_cursors')->value('last_changed_at'));
    }

    public function test_cursor_writes_are_fenced_and_never_go_backwards(): void
    {
        $registry = app(ErpRunRegistry::class);
        $run = $registry->start('ERP-A', 'schedule');
        $at = CarbonImmutable::parse('2026-12-15 05:00:00');

        $this->assertTrue($registry->advance($run, new ErpCursor($at, 'SO:B')));
        $this->assertFalse($registry->advance($run, new ErpCursor($at->subHour(), 'SO:Z')), 'older time');
        $this->assertFalse($registry->advance($run, new ErpCursor($at, 'SO:A')), 'same time, smaller key');
        $this->assertTrue($registry->advance($run, new ErpCursor($at, 'SO:C')));
        $this->assertSame('SO:C', DB::table('erp_sync_cursors')->value('last_doc_key'));

        $stranger = new ErpSyncRun;
        $stranger->forceFill(['id' => (string) Str::uuid(), 'system' => 'ERP-A']);
        $this->assertFalse($registry->advance($stranger, new ErpCursor($at->addHour(), 'SO:D')), 'not the owner');
        $this->assertSame('2026-12-15 05:00:00', DB::table('erp_sync_cursors')->value('last_changed_at'));
    }

    // ---- security review T-070 ----------------------------------------------------------------------------------

    public function test_a_valid_higher_revision_is_imported_after_a_payload_invalid_quarantine(): void
    {
        $adapter = $this->erpMock('mixed-page'); // SO-3002 is invalid and carries no usable revision
        for ($n = 1; $n <= 5; $n++) {
            $this->sync($adapter);
        }
        $this->assertNotNull(ErpSyncFailure::firstOrFail()->quarantined_at);

        $run = $this->sync($this->setOf($adapter, $this->erpDoc('SO', 'SO-3002', 1, '2026-12-15T04:00:00+00:00')));

        $this->assertSame('created', $this->item($run, 'SO-3002')->outcome);
        $this->assertNotNull(ErpSyncFailure::firstOrFail()->retried_at);
    }

    public function test_doc_no_longer_than_the_request_column_is_a_clear_per_document_failure(): void
    {
        $run = $this->sync($this->setOf(
            new MockErpAdapter('ERP-A'),
            $this->erpDoc('SO', str_repeat('9', 61), 1, '2026-12-15T04:00:00+00:00'),
            $this->erpDoc('SO', str_repeat('8', 60), 1, '2026-12-15T04:01:00+00:00'),
        ));

        $failed = ErpSyncRunItem::where('run_id', $run->id)->where('outcome', 'failed')->firstOrFail();
        $this->assertSame('PAYLOAD_INVALID', $failed->reason_code);
        $this->assertSame(['doc_no'], $failed->field_names);
        $this->assertSame(1, DistributionRequest::count());
        $this->assertSame(60, mb_strlen(DistributionRequest::first()->business_ref_no));
    }

    public function test_unknown_or_hostile_system_name_never_reaches_a_file_path(): void
    {
        $resolver = app(ErpAdapterResolver::class);
        foreach (['../x', 'a/b', "a\b", '', str_repeat('a', 41), 'x..y'] as $system) {
            try {
                $resolver->make($system);
                $this->fail("accepted: $system");
            } catch (ErpAdapterException) {
                $this->assertTrue(true);
            }
        }
        $this->assertInstanceOf(MockErpAdapter::class, $resolver->make('ERP-A'));
    }

    public function test_invisible_characters_are_stripped_from_the_document_number(): void
    {
        $doc = (new ErpPayloadMapper)->map('ERP-A', $this->erpDoc('SO', "SO\u{200B}-10\u{202E}01", 1, '2026-12-15T04:00:00+00:00'));

        $this->assertSame('SO-1001', $doc->docNo);
    }
}
