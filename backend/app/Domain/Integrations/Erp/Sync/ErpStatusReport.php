<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Erp\DeliveryStatus\DeliveryReporter;
use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Integrations\Models\ErpSyncRunItem;
use App\Support\Language\Language;
use Carbon\CarbonImmutable;

/**
 * The status banner (API-SPEC 5.8, SECURITY-PLAN AL-09): a warning when the latest finished run failed or was partial,
 * when documents are quarantined, or when an active connection has had no successful run for two hours. Also says
 * how many payloads of the latest run could not even be identified (T-070 review F3: they hold no cursor, so the
 * operator must reconcile them by hand) and whether the mock driver is active ("data contoh").
 */
class ErpStatusReport
{
    private const STALE_SUCCESS_HOURS = 2;

    public function __construct(private readonly ErpSyncSchedule $schedule, private readonly DeliveryReporter $deliveries) {}

    /** @return array<string, mixed> */
    public function build(): array
    {
        $system = $this->schedule->system();
        $configured = $this->schedule->isConfigured();
        $last = ErpSyncRun::query()->where('system', $system)->orderByDesc('queued_at')->orderByDesc('id')->first();
        $finished = ErpSyncRun::query()->where('system', $system)->whereNotNull('finished_at')->orderByDesc('finished_at')->orderByDesc('id')->first();
        $quarantined = ErpSyncFailure::query()->where('system', $system)->whereNotNull('quarantined_at')->whereNull('retried_at')->count();
        $unidentified = $finished === null ? 0 : ErpSyncRunItem::query()->where('run_id', $finished->id)
            ->where('outcome', 'failed')->where('reason_code', 'PAYLOAD_INVALID')->where('doc_no', 'UNKNOWN')->count();

        return [
            'connected' => $configured,
            'erpDriver' => (string) config('erp.driver'),
            'mock' => config('erp.driver') === 'mock',
            'lastRun' => $last === null ? null : [
                'id' => $last->id, 'status' => $last->status, 'finishedAt' => $last->finished_at?->toIso8601String(),
            ],
            'banner' => $this->banner($configured, $finished, $quarantined, $unidentified, $system),
            'quarantined' => $quarantined,
            'unidentifiedPayloads' => $unidentified,
            'deliveryUpdates' => $this->deliveries->report(),
            'nextRunAt' => $this->schedule->nextRunAt()?->toIso8601String(),
        ];
    }

    /** @return array{code: string, message: string}|null */
    private function banner(bool $configured, ?ErpSyncRun $finished, int $quarantined, int $unidentified, string $system): ?array
    {
        $message = match (true) {
            $finished !== null && in_array($finished->status, ['failed', 'partial'], true) => Language::pick('Sinkronisasi ERP terakhir gagal atau hanya sebagian berhasil.', 'The last ERP sync failed or only partly succeeded.'),
            $quarantined > 0 => Language::pick("{$quarantined} dokumen ERP dikarantina dan perlu ditinjau.", "{$quarantined} ERP documents are quarantined and need a review."),
            $unidentified > 0 => Language::pick("{$unidentified} dokumen ERP tidak dapat diidentifikasi dan perlu direkonsiliasi manual.", "{$unidentified} ERP documents cannot be identified and need manual reconciliation."),
            $configured && ! $this->hasRecentSuccess($system) => Language::pick('Belum ada sinkronisasi ERP yang berhasil dalam 2 jam terakhir.', 'No ERP sync has succeeded in the last 2 hours.'),
            default => null,
        };

        return $message === null ? null : ['code' => 'ERP_SYNC_FAILED', 'message' => $message];
    }

    private function hasRecentSuccess(string $system): bool
    {
        $since = CarbonImmutable::now()->subHours(self::STALE_SUCCESS_HOURS);

        return ErpSyncRun::query()->where('system', $system)->where('status', 'succeeded')->where('finished_at', '>=', $since)->exists()
            // A connection saved a moment ago has had no chance to run yet.
            || $this->schedule->connection()?->updated_at?->greaterThan($since) === true;
    }
}
