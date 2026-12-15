<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;

/**
 * Consecutive-failure counter and quarantine per document (ADR-0005 D3). A document that fails in
 * `ErpSyncFailure::QUARANTINE_AFTER` consecutive runs is quarantined and stops holding the cursor back; a new
 * revision resets the counter and a success removes the row. Runs of one system are serialised by the run registry,
 * so there is one writer per row (the unique key is the backstop).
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
        if ($failure === null || $failure->quarantined_at === null) {
            return false;
        }

        return $revision === null || $failure->last_revision === null || $revision <= $failure->last_revision;
    }

    /**
     * Count one failed run for the document.
     *
     * @return bool true when this failure quarantined the document (it no longer holds the cursor)
     */
    public function record(ErpSyncRun $run, string $docType, string $docNo, string $reason, ?int $revision): bool
    {
        $failure = $this->find($run->system, $docType, $docNo);
        $newRevision = $failure !== null && $revision !== null && $failure->last_revision !== null && $revision > $failure->last_revision;

        if ($failure === null || $newRevision) {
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
        ])->save();

        return $failure->quarantined_at !== null;
    }

    public function clear(string $system, string $docType, string $docNo): void
    {
        ErpSyncFailure::query()->where('system', $system)->where('doc_type', $docType)->where('doc_no', $docNo)->delete();
    }
}
