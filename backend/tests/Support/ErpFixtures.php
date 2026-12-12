<?php

namespace Tests\Support;

use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncCursor;
use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Integrations\Models\ErpSyncRunItem;
use Illuminate\Support\Str;

/** Deterministic rows for the ERP tables (T-043). The models have empty $fillable, so rows go in through forceCreate like the services. */
trait ErpFixtures
{
    private function erpConnection(string $system = 'ERP-A', array $override = []): ErpConnection
    {
        return ErpConnection::forceCreate(array_merge([
            'system' => $system, 'base_url' => 'https://erp.example.test', 'auth_type' => 'api_key',
            'is_active' => true, 'interval_minutes' => 15,
        ], $override));
    }

    private function erpRun(string $system = 'ERP-A', string $status = 'succeeded', array $override = []): ErpSyncRun
    {
        return ErpSyncRun::forceCreate(array_merge([
            'system' => $system, 'trigger' => 'schedule', 'status' => $status, 'queued_at' => now(),
        ], $override));
    }

    private function erpCursor(string $system, ?string $ownerRunId): ErpSyncCursor
    {
        return ErpSyncCursor::forceCreate(['system' => $system, 'owner_run_id' => $ownerRunId, 'updated_at' => now()]);
    }

    private function erpItem(string $runId, array $override = []): ErpSyncRunItem
    {
        return ErpSyncRunItem::forceCreate(array_merge([
            'run_id' => $runId, 'doc_type' => 'SO', 'doc_no' => 'SO-'.Str::random(6), 'outcome' => 'created',
        ], $override));
    }

    private function erpFailure(string $system = 'ERP-A', array $override = []): ErpSyncFailure
    {
        return ErpSyncFailure::forceCreate(array_merge([
            'system' => $system, 'doc_type' => 'SO', 'doc_no' => 'SO-1', 'consecutive_failures' => 1,
            'reason_code' => 'PAYLOAD_INVALID', 'first_failed_at' => now(), 'last_failed_at' => now(),
        ], $override));
    }
}
