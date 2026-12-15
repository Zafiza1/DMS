<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;

/**
 * Consecutive-failure counter and quarantine per document (ADR-0005 D3). A document that fails in
 * `ErpSyncFailure::QUARANTINE_AFTER` consecutive runs is quarantined and stops holding the cursor back; a new
 * revision resets the counter. `dms_app` has no DELETE on `erp_sync_failures` (grants.sql: history), so a row is never
 * removed: a success (or the audited retry of T-072) marks it cleared with `retried_at` and drops the quarantine; the
 * next failure of that document starts again at 1. Runs of one system are serialised by the run registry, so there is
 * one writer per row (the unique key is the backstop).
 */
class ErpFailureTracker
{
    public function find(string $system, string $docType, string $docNo): ?ErpSyncFailure
    {
        return ErpSyncFailure::query()->where('system', $system)->where('doc_type', $docType)->where('doc_no', $docNo)->first();
    }

    /** Quarantined and the document has not changed since (same or lower revision). */
    public function isQuarantined(string $system, string $docType, string $docNo, ?int $revision): bool
    {
        $failure = $this->find($system, $docType, $docNo);
        if ($failure === null || $failure->retried_at !== null || $failure->quarantined_at === null) {
            return false;
        }

        // An unknown stored revision (a payload that never validated) cannot block a document that carries one (review F1).
        return $revision === null || ($failure->last_revision !== null && $revision <= $failure->last_revision);
    }

    /**
     * Count one failed run for the document.
     *
     * @return bool true when this failure quarantined the document (it no longer holds the cursor)
     */
    public function record(ErpSyncRun $run, string $docType, string $docNo, string $reason, ?int $revision): bool
    {
        $failure = $this->find($run->system, $docType, $docNo);
        $cleared = $failure !== null && $failure->retried_at !== null;
        $newRevision = $failure !== null && $revision !== null && $failure->last_revision !== null && $revision > $failure->last_revision;

        if ($failure === null || $cleared || $newRevision) {
            $failure ??= new ErpSyncFailure;
            $count = 1;
            $first = now();
        } elseif ($failure->last_run_id === $run->id) {
            return $failure->quarantined_at !== null; // already counted in this run
        } else {
            $count = $failure->consecutive_failures + 1;
            $first = $failure->first_failed_at;
        }

        $failure->forceFill([
            'system' => $run->system, 'doc_type' => $docType, 'doc_no' => $docNo,
            'consecutive_failures' => min($count, 32000), 'reason_code' => $reason,
            'first_failed_at' => $first, 'last_failed_at' => now(), 'last_run_id' => $run->id,
            'last_revision' => $revision ?? $failure->last_revision,
            'quarantined_at' => $count >= ErpSyncFailure::QUARANTINE_AFTER ? ($failure->quarantined_at ?? now()) : null,
            'retried_by' => $count === 1 ? null : $failure->retried_by, 'retried_at' => $count === 1 ? null : $failure->retried_at,
        ])->save();

        return $failure->quarantined_at !== null;
    }

    /** The document was processed: close its open failure record without deleting it. */
    public function clear(string $system, string $docType, string $docNo): void
    {
        ErpSyncFailure::query()->where('system', $system)->where('doc_type', $docType)->where('doc_no', $docNo)
            ->whereNull('retried_at')->update(['quarantined_at' => null, 'retried_at' => now()]);
    }
}
