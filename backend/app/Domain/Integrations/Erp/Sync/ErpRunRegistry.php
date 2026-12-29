<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Exceptions\ErpOwnershipLost;
use App\Domain\Integrations\Erp\Exceptions\ErpSyncInProgress;
use App\Domain\Integrations\Models\ErpSyncRun;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Run lifecycle and cursor fencing (ADR-0005 D3, T-043 review F7). `erp_sync_cursors.owner_run_id` is the fence:
 * every write of a running worker is conditional on it, so a worker whose run was taken over cannot move the cursor
 * or write the log. All of it is query-builder SQL (the cursor model is deliberately not fillable).
 */
class ErpRunRegistry
{
    /** Closed list of run error texts (ADR-0005 D8): never exception or ERP-supplied text. */
    public const MESSAGES = [
        'RUN_ABANDONED' => 'Sinkronisasi dihentikan karena tidak ada aktivitas.',
        'ERP_UNREACHABLE' => 'ERP tidak dapat dihubungi.',
        'ERP_TIMEOUT' => 'ERP tidak merespons tepat waktu.',
        'ERP_AUTH_FAILED' => 'Autentikasi ke ERP ditolak.',
        'PAYLOAD_INVALID' => 'Respons ERP tidak valid.',
        'ERP_ORDER_VIOLATION' => 'Urutan dokumen dari ERP tidak valid.',
        'RUN_CAP_REACHED' => 'Batas dokumen per sinkronisasi tercapai; dilanjutkan pada sinkronisasi berikutnya.',
        'ERP_SYNC_FAILED' => 'Sinkronisasi gagal.',
    ];

    /**
     * Start a run: close a stale active run as `RUN_ABANDONED`, refuse when a live one exists, insert (or promote the
     * given queued row to) the `running` row and take the cursor fence, all in one transaction. The partial unique
     * index `uq_erp_run_active` is the backstop for a race the row locks do not cover.
     *
     * @throws ErpSyncInProgress
     */
    public function start(string $system, string $trigger, ?string $userId = null, ?string $queuedRunId = null): ErpSyncRun
    {
        try {
            return DB::transaction(fn () => $this->begin($system, $trigger, $userId, $queuedRunId));
        } catch (UniqueConstraintViolationException) {
            throw new ErpSyncInProgress;
        }
    }

    private function begin(string $system, string $trigger, ?string $userId, ?string $queuedRunId): ErpSyncRun
    {
        DB::table('erp_sync_cursors')->insertOrIgnore(['system' => $system, 'updated_at' => now()]);
        // Serialises concurrent starts of one system (PostgreSQL row lock; SQLite is single-writer).
        $cursor = DB::table('erp_sync_cursors')->where('system', $system)->lockForUpdate()->first();

        $promote = null;
        foreach (ErpSyncRun::active()->where('system', $system)->lockForUpdate()->get() as $active) {
            if ($queuedRunId !== null && $active->id === $queuedRunId && $active->status === ErpSyncRun::STATUS_QUEUED) {
                $promote = $active;

                continue;
            }
            if (! $this->isStale($active)) {
                throw new ErpSyncInProgress;
            }
            $this->abandon($active);
        }

        $attributes = [
            'system' => $system, 'trigger' => $trigger, 'triggered_by' => $userId, 'status' => ErpSyncRun::STATUS_RUNNING,
            'started_at' => now(), 'heartbeat_at' => now(),
            'cursor_before' => $cursor->last_changed_at,
        ];
        if ($promote !== null) {
            $promote->forceFill($attributes)->save();
            $run = $promote;
        } else {
            $run = ErpSyncRun::forceCreate($attributes + ['queued_at' => now()]);
        }

        DB::table('erp_sync_cursors')->where('system', $system)
            ->update(['owner_run_id' => $run->id, 'heartbeat_at' => now(), 'updated_at' => now()]);

        return $run->refresh();
    }

    /**
     * Sync now (T-072): insert the `queued` run in the same serialised section as `start()`, so "queued or running" is
     * decided by the cursor row lock and, as a backstop, by `uq_erp_run_active`. A queued run nobody picked up within
     * the stale window (no queue worker) is abandoned like a dead running one, so it cannot wedge the endpoint.
     *
     * @throws ErpSyncInProgress
     */
    public function enqueue(string $system, string $userId): ErpSyncRun
    {
        try {
            return DB::transaction(function () use ($system, $userId) {
                DB::table('erp_sync_cursors')->insertOrIgnore(['system' => $system, 'updated_at' => now()]);
                DB::table('erp_sync_cursors')->where('system', $system)->lockForUpdate()->first();

                foreach (ErpSyncRun::active()->where('system', $system)->lockForUpdate()->get() as $active) {
                    if (! $this->isStale($active)) {
                        throw new ErpSyncInProgress;
                    }
                    $this->abandon($active);
                }

                return ErpSyncRun::forceCreate([
                    'system' => $system, 'trigger' => 'manual', 'triggered_by' => $userId,
                    'status' => ErpSyncRun::STATUS_QUEUED, 'queued_at' => now(),
                ])->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw new ErpSyncInProgress;
        }
    }

    /** The queue gave up on a run that never started: close it so the endpoint is free again. */
    public function failQueued(string $runId, string $errorCode = 'ERP_SYNC_FAILED'): void
    {
        DB::table('erp_sync_runs')->where('id', $runId)->where('status', ErpSyncRun::STATUS_QUEUED)->update([
            'status' => 'failed', 'finished_at' => now(),
            'error_code' => $errorCode, 'error_message' => self::MESSAGES[$errorCode] ?? self::MESSAGES['ERP_SYNC_FAILED'],
        ]);
    }

    /**
     * Move the cursor back to `$to` (quarantine retry), only while no run owns it. Never forwards. Returns false when a
     * run is active (the caller answers 409): a rewind under a running worker would break the fence.
     */
    public function rewind(string $system, ?CarbonImmutable $to): bool
    {
        DB::table('erp_sync_cursors')->insertOrIgnore(['system' => $system, 'updated_at' => now()]);
        $cursor = DB::table('erp_sync_cursors')->where('system', $system)->lockForUpdate()->first();
        if ($cursor->owner_run_id !== null || ErpSyncRun::active()->where('system', $system)->exists()) {
            return false;
        }
        if ($cursor->last_changed_at !== null && ($to === null || $to->lessThan(CarbonImmutable::parse($cursor->last_changed_at, config('app.timezone'))))) {
            DB::table('erp_sync_cursors')->where('system', $system)->update([
                'last_changed_at' => $to, 'last_doc_key' => null, 'updated_at' => now(),
            ]);
        }

        return true;
    }

    private function isStale(ErpSyncRun $run): bool
    {
        $last = $run->heartbeat_at ?? $run->started_at ?? $run->queued_at;

        return $last === null || $last->lessThan(now()->subSeconds((int) config('erp.stale_run_seconds', 900)));
    }

    /** Close a dead run; it never ran to the end, so it is `failed` with the stable reason. */
    private function abandon(ErpSyncRun $run): void
    {
        DB::table('erp_sync_runs')->where('id', $run->id)->whereIn('status', ErpSyncRun::ACTIVE_STATUSES)->update([
            'status' => 'failed', 'finished_at' => now(),
            'error_code' => 'RUN_ABANDONED', 'error_message' => self::MESSAGES['RUN_ABANDONED'],
        ]);
    }

    /** The stored cursor (null before the first successful page). */
    public function cursor(string $system): ?ErpCursor
    {
        $row = DB::table('erp_sync_cursors')->where('system', $system)->first();
        if ($row === null || $row->last_changed_at === null) {
            return null;
        }

        return new ErpCursor(CarbonImmutable::parse($row->last_changed_at, config('app.timezone')), (string) $row->last_doc_key);
    }

    /**
     * Heartbeat and ownership check in one conditional UPDATE. Call it first inside every per-document transaction:
     * it also takes the cursor row lock, so a takeover cannot interleave with a document write.
     *
     * @throws ErpOwnershipLost
     */
    public function fence(ErpSyncRun $run): void
    {
        $owned = DB::table('erp_sync_cursors')->where('system', $run->system)->where('owner_run_id', $run->id)
            ->update(['heartbeat_at' => now(), 'updated_at' => now()]);
        if ($owned === 0) {
            throw new ErpOwnershipLost;
        }
        DB::table('erp_sync_runs')->where('id', $run->id)->where('status', ErpSyncRun::STATUS_RUNNING)->update(['heartbeat_at' => now()]);
    }

    /**
     * Move the cursor forward: `UPDATE ... WHERE system = ? AND owner_run_id = ?` and never backwards, in one
     * statement. Zero rows means "not newer" here (ownership is checked by `fence()`), so it is not an error.
     */
    public function advance(ErpSyncRun $run, ErpCursor $to): bool
    {
        $at = $to->changedAt->startOfSecond();

        return DB::table('erp_sync_cursors')
            ->where('system', $run->system)->where('owner_run_id', $run->id)
            ->where(fn ($q) => $q->whereNull('last_changed_at')->orWhere('last_changed_at', '<', $at)
                ->orWhere(fn ($q) => $q->where('last_changed_at', $at)
                    ->where(fn ($q) => $q->whereNull('last_doc_key')->orWhere('last_doc_key', '<=', $to->docKey))))
            ->update(['last_changed_at' => $at, 'last_doc_key' => $to->docKey, 'heartbeat_at' => now(), 'updated_at' => now()]) === 1;
    }

    /**
     * Close the run and release the fence. Conditional on `running`: a run already closed by a takeover stays as the
     * takeover wrote it (returns false). `$detail` follows the catalogue text of the code: our own words only.
     *
     * @param  array<string, int>  $counts
     */
    public function finish(ErpSyncRun $run, string $status, array $counts, ?string $errorCode, ?string $detail = null): bool
    {
        $cursor = DB::table('erp_sync_cursors')->where('system', $run->system)->first();
        $closed = DB::table('erp_sync_runs')->where('id', $run->id)->where('status', ErpSyncRun::STATUS_RUNNING)->update([
            'status' => $status, 'finished_at' => now(), 'heartbeat_at' => now(),
            'docs_read' => $counts['read'], 'docs_created' => $counts['created'], 'docs_updated' => $counts['updated'],
            'docs_skipped' => $counts['skipped'], 'docs_failed' => $counts['failed'], 'docs_warned' => $counts['warned'],
            'error_code' => $errorCode, 'error_message' => $errorCode === null ? null : mb_substr(trim((self::MESSAGES[$errorCode] ?? self::MESSAGES['ERP_SYNC_FAILED']).' '.$detail), 0, 255),
            'cursor_after' => $cursor?->owner_run_id === $run->id ? $cursor->last_changed_at : null,
        ]) === 1;

        DB::table('erp_sync_cursors')->where('system', $run->system)->where('owner_run_id', $run->id)
            ->update(['owner_run_id' => null, 'updated_at' => now()]);

        return $closed;
    }
}
