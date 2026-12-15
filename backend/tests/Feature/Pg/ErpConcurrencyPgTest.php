<?php

namespace Tests\Feature\Pg;

use App\Domain\Integrations\Erp\Exceptions\ErpSyncInProgress;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ErpSyncFixtures;
use Tests\Support\PgTestCase;

/** T-070: the ERP pull on PostgreSQL: the unique key race, the partial unique run index and takeover (ADR-0005 D3, D5). */
#[Group('pgsql')]
class ErpConcurrencyPgTest extends PgTestCase
{
    use DatabaseTransactions, ErpSyncFixtures;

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

    public function test_two_workers_same_key(): void
    {
        // The other worker commits the same key after our read and before our insert. PostgreSQL aborts the
        // transaction on the unique violation, so the insert runs in a savepoint and the loser re-reads the winner.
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
        $this->assertSame('succeeded', $run->status);
        $this->assertSame(1, $run->docs_skipped);
    }

    public function test_full_run_on_postgresql(): void
    {
        $run = $this->sync($this->erpMock('run1'));

        $this->assertSame('partial', $run->status);
        $this->assertSame(5, DistributionRequest::where('source', 'erp')->count());
        $this->assertSame(5, $run->docs_created);
        $this->assertSame(1, $run->docs_failed);
        $this->assertSame('2026-12-15 08:00:00', DB::table('erp_sync_cursors')->value('last_changed_at'));
        $this->assertSame(0, $this->sync($this->erpMock('run1'))->docs_created);
    }

    public function test_active_run_index_and_takeover(): void
    {
        $live = ErpSyncRun::forceCreate(['system' => 'ERP-A', 'trigger' => 'manual', 'status' => 'running', 'queued_at' => now(), 'started_at' => now(), 'heartbeat_at' => now()]);
        try {
            $this->sync($this->erpMock('run1'));
            $this->fail('expected ErpSyncInProgress');
        } catch (ErpSyncInProgress) {
            $this->assertSame('running', $live->refresh()->status);
        }

        DB::table('erp_sync_runs')->where('id', $live->id)->update(['heartbeat_at' => now()->subMinutes(20)]);
        $run = $this->sync($this->erpMock('run1'));

        $this->assertSame('RUN_ABANDONED', $live->refresh()->error_code);
        $this->assertSame('failed', $live->status);
        $this->assertSame(0, ErpSyncRun::active()->count());
    }
}
