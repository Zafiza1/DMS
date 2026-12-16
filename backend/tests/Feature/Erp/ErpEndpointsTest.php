<?php

namespace Tests\Feature\Erp;

use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Sync\ErpSyncJob;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-072 (API-SPEC 5.8): Sync now, the run log, the status banner and the quarantine list and retry. */
class ErpEndpointsTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
        Queue::fake();
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', $role)->firstOrFail());
        $this->app['auth']->forgetGuards();
        $this->withToken(TokenIssuer::issueWeb($user, 'test')->plainTextToken);

        return $user;
    }

    private function syncRun(string $status, array $over = []): ErpSyncRun
    {
        return ErpSyncRun::forceCreate($over + [
            'system' => 'ERP-A', 'trigger' => 'schedule', 'status' => $status, 'queued_at' => now(), 'started_at' => now(), 'heartbeat_at' => now(),
            'finished_at' => in_array($status, ErpSyncRun::ACTIVE_STATUSES, true) ? null : now(),
        ]);
    }

    private function quarantine(string $docNo = 'SO-Q1', array $over = []): ErpSyncFailure
    {
        $run = $this->syncRun('partial', ['cursor_before' => '2026-12-15 06:00:00']);

        return ErpSyncFailure::query()->forceCreate($over + [
            'system' => 'ERP-A', 'doc_type' => 'SO', 'doc_no' => $docNo, 'consecutive_failures' => 5, 'reason_code' => 'ERP_SYNC_FAILED',
            'first_failed_at' => now()->subHour(), 'last_failed_at' => now(), 'last_run_id' => $run->id, 'last_revision' => 1, 'quarantined_at' => now(),
        ])->refresh();
    }

    public function test_sync_now_roles(): void
    {
        // dms_app has no DELETE on erp_sync_runs (PostgreSQL): each role's run is rolled back to a savepoint instead.
        foreach ([Role::MANAGER, Role::DIST_ADMIN] as $role) {
            DB::beginTransaction();
            $user = $this->signIn($role);
            $response = $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(202)->assertJsonPath('data.status', 'queued');
            $run = ErpSyncRun::findOrFail($response->json('data.runId'));
            $this->assertSame('manual', $run->trigger);
            $this->assertSame($user->id, $run->triggered_by);
            $this->assertSame('queued', $run->status);
            DB::rollBack();
        }
        Queue::assertPushed(ErpSyncJob::class, 2);
        Queue::assertPushedOn(ErpSyncJob::QUEUE, ErpSyncJob::class); // T-072 QA F2: the ERP queue of ADR-0005

        foreach ([Role::SUPERVISOR, Role::SUPER_ADMIN] as $role) {
            $this->signIn($role);
            $this->postJson('/api/v1/integrations/erp/sync')->assertForbidden();
        }
    }

    public function test_sync_in_progress_409(): void
    {
        $this->signIn(Role::MANAGER);
        $this->syncRun('running');

        $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(409)->assertJsonPath('error.code', 'SYNC_IN_PROGRESS');
        Queue::assertNothingPushed();
        $this->assertSame(1, ErpSyncRun::count());
    }

    public function test_a_queued_run_nobody_picked_up_does_not_block_forever(): void
    {
        $this->signIn(Role::MANAGER);
        $old = $this->syncRun('queued', ['started_at' => null, 'heartbeat_at' => null, 'queued_at' => now()->subMinutes(30)]);

        $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(202);
        $this->assertSame('failed', $old->refresh()->status);
        $this->assertSame('RUN_ABANDONED', $old->error_code);
    }

    public function test_not_configured_422(): void
    {
        $this->signIn(Role::MANAGER);
        ErpConnection::query()->update(['is_active' => false]);
        $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(422)->assertJsonPath('error.code', 'ERP_NOT_CONFIGURED');

        config(['erp.system' => 'ERP-NONE']); // no connection row at all (dms_app may not delete one)
        $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(422)->assertJsonPath('error.code', 'ERP_NOT_CONFIGURED');
        $this->assertSame(0, ErpSyncRun::count());
    }

    public function test_mock_in_production_is_refused(): void
    {
        $this->signIn(Role::MANAGER);
        $this->app['env'] = 'production';
        config(['erp.driver' => 'mock', 'erp.allow_mock_in_production' => false]);

        $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(403)->assertJsonPath('error.code', 'ERP_MOCK_IN_PRODUCTION');
    }

    public function test_rate_limit(): void
    {
        $this->signIn(Role::MANAGER);
        Cache::flush();
        // Each queued run is rolled back to a savepoint (no DELETE as dms_app); the limiter lives in the cache.
        for ($i = 0; $i < 6; $i++) {
            DB::beginTransaction();
            $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(202);
            DB::rollBack();
        }
        $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(429);
    }

    public function test_runs_list_and_detail(): void
    {
        $manual = $this->syncRun('succeeded', ['trigger' => 'manual', 'queued_at' => now()->subMinutes(5)]);
        $failed = $this->syncRun('failed', ['error_code' => 'ERP_UNREACHABLE', 'error_message' => 'ERP tidak dapat dihubungi.']);
        DB::table('erp_sync_run_items')->insert([
            'id' => (string) Str::uuid(), 'run_id' => $manual->id, 'doc_type' => 'SO', 'doc_no' => 'SO-1', 'revision' => 2,
            'outcome' => 'created', 'reason_code' => null, 'field_names' => null, 'created_at' => now(),
        ]);

        foreach ([Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN] as $role) {
            $this->signIn($role);
            $list = $this->getJson('/api/v1/integrations/erp/sync-runs')->assertOk();
            $this->assertSame([$failed->id, $manual->id], collect($list->json('data'))->pluck('id')->all());
        }

        $this->getJson('/api/v1/integrations/erp/sync-runs?status=failed')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.errorCode', 'ERP_UNREACHABLE');
        $this->getJson('/api/v1/integrations/erp/sync-runs?trigger=manual')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/integrations/erp/sync-runs?status=bogus')->assertStatus(422);

        $detail = $this->getJson("/api/v1/integrations/erp/sync-runs/{$manual->id}")->assertOk();
        $detail->assertJsonPath('data.items.0.docNo', 'SO-1')->assertJsonPath('data.items.0.outcome', 'created')->assertJsonPath('data.trigger', 'manual');
        $this->assertArrayNotHasKey('payload', $detail->json('data.items.0'));
        $this->getJson('/api/v1/integrations/erp/sync-runs/'.Str::uuid())->assertNotFound();
        $this->getJson('/api/v1/integrations/erp/sync-runs/not-a-uuid')->assertNotFound();
    }

    public function test_status_banner_shape(): void
    {
        $this->signIn(Role::DIST_ADMIN);
        $this->syncRun('succeeded', ['finished_at' => now()->subMinutes(10)]);
        $ok = $this->getJson('/api/v1/integrations/erp/status')->assertOk();
        $ok->assertJsonStructure(['data' => ['connected', 'erpDriver', 'mock', 'lastRun' => ['id', 'status', 'finishedAt'], 'banner', 'quarantined', 'unidentifiedPayloads', 'nextRunAt']]);
        $this->assertTrue($ok->json('data.connected'));
        $this->assertTrue($ok->json('data.mock'));
        $this->assertNull($ok->json('data.banner'));

        $this->syncRun('failed', ['finished_at' => now(), 'queued_at' => now()->addSecond()]);
        $this->getJson('/api/v1/integrations/erp/status')->assertOk()
            ->assertJsonPath('data.banner.code', 'ERP_SYNC_FAILED');
    }

    public function test_status_banner_for_quarantine_and_silence(): void
    {
        $this->signIn(Role::MANAGER);
        DB::beginTransaction(); // the quarantine part is rolled back below (dms_app has no DELETE on these tables)
        $this->syncRun('succeeded');
        $this->quarantine();
        $this->syncRun('succeeded', ['queued_at' => now()->addSecond()]);
        $status = $this->getJson('/api/v1/integrations/erp/status')->assertOk();
        $this->assertSame(1, $status->json('data.quarantined'));
        $this->assertSame('ERP_SYNC_FAILED', $status->json('data.banner.code'));

        // No successful run for over two hours on an active connection (AL-09), once the connection itself is old.
        DB::rollBack();
        DB::table('erp_connections')->update(['updated_at' => now()->subHours(5)]);
        $this->syncRun('succeeded', ['finished_at' => now()->subHours(3), 'queued_at' => now()->subHours(3)]);
        $this->assertSame('ERP_SYNC_FAILED', $this->getJson('/api/v1/integrations/erp/status')->json('data.banner.code'));
    }

    public function test_status_counts_unidentifiable_payloads(): void
    {
        $this->signIn(Role::MANAGER);
        $run = $this->syncRun('partial');
        DB::table('erp_sync_run_items')->insert([
            'id' => (string) Str::uuid(), 'run_id' => $run->id, 'doc_type' => 'UNKNOWN', 'doc_no' => 'UNKNOWN', 'revision' => null,
            'outcome' => 'failed', 'reason_code' => 'PAYLOAD_INVALID', 'field_names' => null, 'created_at' => now(),
        ]);
        $this->assertSame(1, $this->getJson('/api/v1/integrations/erp/status')->json('data.unidentifiedPayloads'));
    }

    public function test_quarantine_list(): void
    {
        $failure = $this->quarantine();
        ErpSyncFailure::query()->forceCreate([
            'system' => 'ERP-A', 'doc_type' => 'SO', 'doc_no' => 'SO-OLD', 'consecutive_failures' => 5, 'reason_code' => 'PAYLOAD_INVALID',
            'first_failed_at' => now(), 'last_failed_at' => now(), 'quarantined_at' => null, 'retried_at' => now(),
        ]);

        foreach ([Role::SUPER_ADMIN, Role::MANAGER, Role::SUPERVISOR, Role::DIST_ADMIN] as $role) {
            $this->signIn($role);
            $this->getJson('/api/v1/integrations/erp/quarantine')->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $failure->id)->assertJsonPath('data.0.docNo', 'SO-Q1')->assertJsonPath('data.0.reasonCode', 'ERP_SYNC_FAILED');
        }
    }

    public function test_quarantine_retry_roles(): void
    {
        $failure = $this->quarantine();

        foreach ([Role::SUPERVISOR, Role::DIST_ADMIN] as $role) {
            $this->signIn($role);
            $this->postJson("/api/v1/integrations/erp/quarantine/{$failure->id}/retry")->assertForbidden();
        }
        $this->assertNotNull($failure->refresh()->quarantined_at);

        $user = $this->signIn(Role::MANAGER);
        $this->postJson("/api/v1/integrations/erp/quarantine/{$failure->id}/retry")->assertStatus(202);

        // Never deleted: the row stays, stamped (dms_app has no DELETE).
        $failure->refresh();
        $this->assertNull($failure->quarantined_at);
        $this->assertNotNull($failure->retried_at);
        $this->assertSame($user->id, $failure->retried_by);
        $this->assertSame(1, ErpSyncFailure::count());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'erp.quarantine.retried')->where('actor_user_id', $user->id)->exists());

        $this->postJson("/api/v1/integrations/erp/quarantine/{$failure->id}/retry")->assertStatus(404)->assertJsonPath('error.code', 'QUARANTINE_NOT_FOUND');

        $other = $this->quarantine('SO-Q2');
        $this->signIn(Role::SUPER_ADMIN);
        $this->postJson("/api/v1/integrations/erp/quarantine/{$other->id}/retry")->assertStatus(202);
    }

    public function test_retry_moves_the_cursor_back_and_the_document_is_read_again(): void
    {
        $this->signIn(Role::MANAGER);
        DB::table('erp_sync_cursors')->insertOrIgnore(['system' => 'ERP-A', 'updated_at' => now()]);
        DB::table('erp_sync_cursors')->where('system', 'ERP-A')->update(['last_changed_at' => '2026-12-15 11:00:00', 'last_doc_key' => 'SO:X']);
        $failure = $this->quarantine();

        $this->postJson("/api/v1/integrations/erp/quarantine/{$failure->id}/retry")->assertStatus(202);

        $this->assertSame('2026-12-15 06:00:00', DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('last_changed_at'));
    }

    public function test_retry_is_refused_while_a_run_is_active(): void
    {
        $this->signIn(Role::MANAGER);
        $failure = $this->quarantine();
        $this->syncRun('running', ['queued_at' => now()->addSecond()]);

        $this->postJson("/api/v1/integrations/erp/quarantine/{$failure->id}/retry")->assertStatus(409)->assertJsonPath('error.code', 'SYNC_IN_PROGRESS');
        $this->assertNotNull($failure->refresh()->quarantined_at);
        $this->assertNull($failure->retried_at);
    }

    public function test_the_job_is_dispatched_with_the_queued_run(): void
    {
        Bus::fake();
        $user = $this->signIn(Role::MANAGER);
        $runId = $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(202)->json('data.runId');

        Bus::assertDispatched(ErpSyncJob::class, fn (ErpSyncJob $job) => $job->runId === $runId && $job->userId === $user->id);
    }
}
