<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpOutcome;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Exceptions\ErpOwnershipLost;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Integrations\Models\ErpSyncRunItem;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One ERP pull run (ADR-0005 D3, D5-D8): read pages from the adapter, process every document in its own
 * transaction, log one item per document (codes and field names, never payload) and move the cursor only over the
 * contiguous successful prefix. A document that fails holds the cursor back until it is quarantined; one bad
 * document never stops the run. Locking of scheduled versus manual runs and the endpoints are T-072; the stale-run
 * takeover and the cursor fence are here.
 */
class ErpSyncService
{
    public function __construct(
        private readonly ErpRunRegistry $registry,
        private readonly ErpDocumentProcessor $processor,
        private readonly ErpFailureTracker $failures,
        private readonly ErpAdapterResolver $adapters,
        private readonly ErpCustomerImport $customers,
    ) {}

    /**
     * @throws Exceptions\ErpSyncInProgress when a live run exists for the system
     */
    public function run(string $system, string $trigger = 'schedule', ?string $userId = null, ?string $queuedRunId = null, ?ErpSourceAdapter $adapter = null): ErpSyncRun
    {
        $run = $this->registry->start($system, $trigger, $userId, $queuedRunId);
        $counts = ['read' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'warned' => 0, 'unidentified' => 0];
        $errorCode = null;
        $detail = null;

        try {
            $adapter ??= $this->adapters->make($system);
            $capped = $this->pull($run, $adapter, $counts);
            $errorCode = $capped ? 'RUN_CAP_REACHED' : null;
        } catch (ErpOwnershipLost) {
            return $run->refresh(); // taken over and closed as RUN_ABANDONED: write nothing more
        } catch (ErpAdapterException $e) {
            $errorCode = $e->reason;
            $detail = $e->detail;
            $aborted = true;
        } catch (Throwable $e) {
            Log::warning('ERP run aborted', ['system' => $system, 'exception' => $e::class]); // class only: no message, no payload (SR-33)
            $errorCode = 'ERP_SYNC_FAILED';
            $aborted = true;
        }

        $processed = $counts['created'] + $counts['updated'] + $counts['skipped'] + $counts['warned'];
        $status = match (true) {
            isset($aborted) => 'failed',
            $counts['failed'] > 0 => $processed > 0 ? 'partial' : 'failed',
            $errorCode === 'RUN_CAP_REACHED' => 'partial',
            default => 'succeeded',
        };
        // Payloads that could not even be identified are not silent: the run says so (review F3).
        $errorCode ??= $counts['unidentified'] > 0 ? 'PAYLOAD_INVALID' : null;
        $this->registry->finish($run, $status, $counts, $errorCode, $detail);

        return $run->refresh();
    }

    /** @return bool true when a per-run cap ended the run before the ERP had nothing more */
    private function pull(ErpSyncRun $run, ErpSourceAdapter $adapter, array &$counts): bool
    {
        $stored = $this->registry->cursor($run->system);
        $since = $stored === null ? null : new ErpCursor($stored->changedAt->subMinutes((int) config('erp.overlap_minutes', 5)), '');
        $readAll = 'erp:item-warehouses-read:'.$run->system;
        if ($since === null) {
            Cache::add($readAll, true, now()->addYears(5)); // the first run reads everything anyway
        } elseif ($this->pickupsUnknown($run->system) && Cache::add($readAll, true, now()->addYears(5))) {
            $since = null; // once: orders taken before the DMS kept the warehouse steps (or their ready time), or took the warehouse of a line from the order, are read again
        }
        $pageSize = min((int) config('erp.page_size', 100), 100);
        $maxPages = (int) config('erp.max_pages', 20);
        $maxDocuments = (int) config('erp.max_documents', 2000);

        $pages = 0;
        $lastAt = null;
        $holding = false;

        while (true) {
            $this->registry->fence($run);
            $page = $adapter->fetchChanges($since, $pageSize);
            $pages++;

            // Order is verified before anything is written: an out-of-order page fails the run without moving the cursor.
            foreach ($page->entries as $entry) {
                if ($entry->changedAt === null) {
                    continue;
                }
                if ($lastAt !== null && $entry->changedAt->lessThan($lastAt)) {
                    throw ErpAdapterException::because(ErpAdapterException::ORDER_VIOLATION);
                }
                $lastAt = $entry->changedAt;
            }

            $this->customers->copyMissing($adapter, $page->entries);

            $advanceTo = null;
            foreach ($page->entries as $entry) {
                $counts['read']++;
                $holds = $this->handle($run, $entry, $counts);
                if ($holds) {
                    $holding = true;
                }
                if (! $holding && $entry->changedAt !== null) {
                    $advanceTo = new ErpCursor($entry->changedAt, $entry->key());
                }
            }
            if ($advanceTo !== null) {
                $this->registry->advance($run, $advanceTo);
            }

            if (! $page->hasMore || $page->entries === [] || $page->nextCursor === null) {
                return false;
            }
            if ($pages >= $maxPages || $counts['read'] >= $maxDocuments) {
                return true;
            }
            $since = $page->nextCursor;
        }
    }

    private function pickupsUnknown(string $system): bool
    {
        return config('erp.driver') === 'http'
            && DistributionRequest::query()->where('source', 'erp')->where('erp_system', $system)->where('erp_doc_type', 'SO')
                ->where(fn ($q) => $q->whereNull('erp_pickups')
                    ->orWhereRaw("CAST(erp_pickups AS TEXT) = '[]'")
                    ->orWhereRaw("CAST(erp_pickups AS TEXT) LIKE '%\"status\"%' AND CAST(erp_pickups AS TEXT) NOT LIKE '%\"readyAt\"%'"))
                ->exists();
    }

    /** @return bool true when the document holds the cursor back (a failure that is not quarantined) */
    private function handle(ErpSyncRun $run, ErpDocument|ErpRejectedDocument $entry, array &$counts): bool
    {
        if ($entry instanceof ErpRejectedDocument) {
            $docType = $entry->docType ?? 'UNKNOWN';
            $docNo = $entry->isIdentifiable() ? ErpDocument::normaliseDocNo((string) $entry->docNo) : 'UNKNOWN';

            return $this->fail($run, $docType, $docNo, null, 'PAYLOAD_INVALID', $entry->fieldNames, $counts, $entry->isIdentifiable());
        }

        $key = $entry->docNoKey();
        $tolerance = (int) config('erp.future_tolerance_minutes', 10);
        if ($entry->changedAt->greaterThan(now()->addMinutes($tolerance))) {
            return $this->fail($run, $entry->docType, $key, $entry->revision, 'CHANGED_AT_IN_FUTURE', ['changed_at'], $counts, true);
        }
        if ($this->failures->isQuarantined($run->system, $entry->docType, $key, $entry->revision)) {
            $this->logOnly($run, $entry->docType, $key, $entry->revision, ErpOutcome::skipped('QUARANTINED'), $counts);

            return false;
        }

        try {
            $outcome = DB::transaction(function () use ($run, $entry, $key) {
                $this->registry->fence($run); // first statement: ownership check and cursor row lock
                $outcome = $this->processor->process($run, $entry);
                $this->writeItem($run, $entry->docType, $key, $entry->revision, $outcome);
                $this->failures->clear($run->system, $entry->docType, $key);

                return $outcome;
            });
        } catch (ErpOwnershipLost $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('ERP document failed', ['system' => $run->system, 'doc' => $entry->key(), 'exception' => $e::class]);

            return $this->fail($run, $entry->docType, $key, $entry->revision, 'ERP_SYNC_FAILED', null, $counts, true);
        }

        $this->count($counts, $outcome);

        return false;
    }

    /**
     * Count and log a failed document. An identifiable one is counted toward quarantine and holds the cursor until
     * quarantined; a payload that cannot even be identified cannot be retried by key, so it is logged but does not hold.
     *
     * @param  list<string>|null  $fieldNames
     */
    private function fail(ErpSyncRun $run, string $docType, string $docNo, ?int $revision, string $reason, ?array $fieldNames, array &$counts, bool $identifiable): bool
    {
        $holds = false;
        if (! $identifiable) {
            $counts['unidentified']++;
        }
        DB::transaction(function () use ($run, $docType, $docNo, $revision, $reason, $fieldNames, $identifiable, &$holds, &$counts) {
            $this->registry->fence($run);
            $outcome = ErpOutcome::failed($reason, $fieldNames);
            if ($identifiable) {
                if ($this->failures->isQuarantined($run->system, $docType, $docNo, $revision)) {
                    $outcome = ErpOutcome::skipped('QUARANTINED');
                } else {
                    $holds = ! $this->failures->record($run, $docType, $docNo, $reason, $revision);
                }
            }
            $this->writeItem($run, $docType, $docNo, $revision, $outcome);
            $this->count($counts, $outcome);
        });

        return $holds;
    }

    private function logOnly(ErpSyncRun $run, string $docType, string $docNo, ?int $revision, ErpOutcome $outcome, array &$counts): void
    {
        DB::transaction(function () use ($run, $docType, $docNo, $revision, $outcome) {
            $this->registry->fence($run);
            $this->writeItem($run, $docType, $docNo, $revision, $outcome);
        });
        $this->count($counts, $outcome);
    }

    private function writeItem(ErpSyncRun $run, string $docType, string $docNo, ?int $revision, ErpOutcome $outcome): void
    {
        ErpSyncRunItem::forceCreate([
            'run_id' => $run->id, 'doc_type' => mb_substr($docType, 0, 20), 'doc_no' => mb_substr($docNo, 0, 100),
            'revision' => $revision, 'outcome' => $outcome->outcome, 'reason_code' => $outcome->reasonCode,
            'field_names' => $outcome->fieldNames, 'distribution_request_id' => $outcome->requestId,
        ]);
    }

    /** @param  array<string, int>  $counts */
    private function count(array &$counts, ErpOutcome $outcome): void
    {
        $key = ['created' => 'created', 'updated' => 'updated', 'skipped' => 'skipped', 'failed' => 'failed'][$outcome->outcome] ?? null;
        if ($key !== null) {
            $counts[$key]++;
        }
        if ($outcome->warned) {
            $counts['warned']++;
        }
    }
}
