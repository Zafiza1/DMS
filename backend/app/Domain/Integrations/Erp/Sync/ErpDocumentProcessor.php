<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpOutcome;
use App\Domain\Integrations\Erp\Dto\ErpReceipt;
use App\Domain\Integrations\Erp\Dto\ErpRequestDraft;
use App\Domain\Integrations\Erp\Mapping\ErpRequestMapper;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestWarning;
use App\Domain\Requests\Services\IntakeService;
use App\Domain\Requests\Services\RequestService;
use App\Domain\Requests\Services\RequestWarnings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * One ERP document to one request, by the decision table of ADR-0005 D5. Call inside the document's own transaction
 * (the caller fences and logs). The database decides duplicates: the partial unique index `uq_dr_erp_key` is the
 * guarantee and a lost race is treated as "existing" and re-read (savepoint, so PostgreSQL keeps the transaction).
 * The ERP never sets priority (PC-08): a request starts `normal`.
 */
class ErpDocumentProcessor
{
    /** Pre-validation states where the ERP may still change the request. */
    private const EDITABLE = [RequestStatus::Draft, RequestStatus::Submitted, RequestStatus::InReview, RequestStatus::Revision];

    private const TERMINAL = [RequestStatus::Closed, RequestStatus::Rejected, RequestStatus::Cancelled];

    public const ANOMALY = 'ERP_ANOMALY';

    /** Warning by receipt state of a purchase order: the truck may have nothing left to collect. */
    public const RECEIPT_CODES = [ErpReceipt::PARTIAL => 'ERP_PO_PARTLY_RECEIVED', ErpReceipt::FULL => 'ERP_PO_RECEIVED', ErpReceipt::CLOSED => 'ERP_PO_CLOSED'];

    private const PENDING_CODES = ['ERP_REVISION_AVAILABLE', 'ERP_REVISION_AFTER_VALIDATION'];

    public function __construct(
        private readonly ErpRequestMapper $mapper,
        private readonly RequestService $requests,
        private readonly IntakeService $intake,
        private readonly RequestWarnings $warnings,
        private readonly ErpAnomalyDetector $anomalies,
        private readonly ErpNotifier $notifier,
    ) {}

    public function process(ErpSyncRun $run, ErpDocument $doc): ErpOutcome
    {
        if ($this->mapper->requestTypeCode($doc->docType) === null) {
            return ErpOutcome::skipped('UNMAPPED_DOC_TYPE');
        }

        $existing = $this->find($doc);
        if ($existing === null) {
            if ($doc->isCancelled) {
                return ErpOutcome::skipped('CANCELLED_BEFORE_IMPORT');
            }
            if ($doc->receipt !== null) {
                return ErpOutcome::skipped('GOODS_RECEIVED');
            }
            if ($doc->isHandedOver()) {
                return ErpOutcome::skipped('GOODS_HANDED_OVER');
            }
            try {
                return DB::transaction(function () use ($run, $doc): ErpOutcome {
                    $outcome = $this->create($run, $doc);
                    $this->keepPickups($doc, $outcome->requestId);

                    return $outcome;
                });
            } catch (UniqueConstraintViolationException) {
                $existing = $this->find($doc);
                if ($existing === null) {
                    throw new \LogicException('ERP key violation without an existing request');
                }
            }
        }

        $this->keepPickups($doc, $existing->id);
        $this->nameRequester($doc, $existing);
        if (! $doc->isCancelled && $doc->isHandedOver()) {
            return ErpOutcome::skipped('GOODS_HANDED_OVER', $existing->id);
        }

        return $this->apply($run, $doc, $existing);
    }

    /** Past the model on purpose: a step in the warehouse is no edit of the request, so nobody's open form goes stale. */
    private function keepPickups(ErpDocument $doc, ?string $requestId): void
    {
        if ($doc->pickups !== null && $requestId !== null) {
            DB::table('distribution_requests')->where('id', $requestId)->update(['erp_pickups' => json_encode($doc->pickups, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        }
    }

    /** A request made before the ERP account name was read still says "ERP"; a name a person typed is kept. */
    private function nameRequester(ErpDocument $doc, DistributionRequest $request): void
    {
        $placeholder = (string) config('erp.requester_name', 'ERP');
        if ($doc->createdBy !== null && $request->requester_name === $placeholder) {
            DB::table('distribution_requests')->where('id', $request->id)->where('requester_name', $placeholder)->update(['requester_name' => $doc->createdBy]);
            $request->requester_name = $doc->createdBy;
            $request->syncOriginalAttribute('requester_name');
        }
    }

    private function find(ErpDocument $doc): ?DistributionRequest
    {
        return DistributionRequest::query()
            ->where('source', 'erp')->where('erp_system', $doc->system)
            ->where('erp_doc_type', $doc->docType)->where('erp_doc_no', $doc->docNoKey())
            ->lockForUpdate()->first();
    }

    private function create(ErpSyncRun $run, ErpDocument $doc): ErpOutcome
    {
        $draft = $this->mapper->map($doc);
        $complete = $draft->isComplete();

        $request = DistributionRequest::create($draft->attributes + $this->erpColumns($doc) + [
            'code' => $this->requests->nextCode(),
            'status' => $complete ? RequestStatus::InReview : RequestStatus::Draft,
            'source' => 'erp',
            'entered_by' => null,
            'requester_user_id' => null,
            'requested_priority' => RequestPriority::Normal->value,
            'priority' => RequestPriority::Normal->value,
            'is_emergency' => false,
            'submitted_at' => $complete ? now() : null,
        ]);
        $this->replaceLines($request, $draft);
        $this->warnings->syncWeight($request);
        if (! $complete) {
            $this->raise($request, 'ERP_NEEDS_COMPLETION', ['fields' => $draft->missing], $run);
        }

        $this->flagAnomalies($request, $doc, $run);

        AuditLogger::record('request.created', $request, null, [
            'code' => $request->code, 'source' => 'erp', 'status' => $request->status->value, 'erpRevision' => $doc->revision,
        ]);

        return ErpOutcome::created($request->id, $complete ? null : $draft->missing, ! $complete || $this->hasOpenWarnings($request));
    }

    private function apply(ErpSyncRun $run, ErpDocument $doc, DistributionRequest $existing): ErpOutcome
    {
        if (in_array($existing->status, self::TERMINAL, true)) {
            return ErpOutcome::skipped('REQUEST_TERMINAL', $existing->id);
        }

        if ($doc->isCancelled) {
            // T-070 review F4: an older replay, or a revision already warned about (even after an Admin resolved it),
            // raises nothing again.
            if ($doc->revision < $this->storedRevision($existing) || $this->warnedRevision($existing, 'ERP_DOCUMENT_CANCELLED') >= $doc->revision) {
                return ErpOutcome::skipped('STALE_REVISION', $existing->id);
            }
            $this->raise($existing, 'ERP_DOCUMENT_CANCELLED', ['revision' => $doc->revision], $run);

            return ErpOutcome::warning('ERP_DOCUMENT_CANCELLED', $existing->id);
        }

        if ($doc->receipt !== null && ($outcome = $this->receive($run, $doc, $existing)) !== null) {
            return $outcome;
        }

        if ($doc->revision <= $this->storedRevision($existing)) {
            return $this->hasWrongWarehouse($doc, $existing)
                ? $this->update($run, $doc, $existing)
                : ErpOutcome::skipped('STALE_REVISION', $existing->id);
        }
        if ($doc->receipt === null) {
            foreach (self::RECEIPT_CODES as $code) {
                $this->resolve($existing, $code);
            }
        }

        if ($this->isUnchanged($doc, $existing)) {
            return ErpOutcome::skipped('UNCHANGED', $existing->id);
        }

        if (! in_array($existing->status, self::EDITABLE, true)) {
            $this->raise($existing, 'ERP_REVISION_AFTER_VALIDATION', ['revision' => $doc->revision], $run);

            return ErpOutcome::warning('ERP_REVISION_AFTER_VALIDATION', $existing->id);
        }

        if ($existing->last_human_edit_at !== null) {
            // Keep the human's edits; the new revision waits in the warning (UF-16 step 5, Q-5).
            $isNew = $this->raise($existing, 'ERP_REVISION_AVAILABLE', ['revision' => $doc->revision, 'snapshot' => $doc->snapshot()], $run);
            if ($isNew) {
                // T-070 review F5: tell the Admin in-app (codes and ids only).
                $this->notifyRevision($existing, $doc);
            }

            return ErpOutcome::warning('ERP_REVISION_AVAILABLE', $existing->id);
        }

        return $this->update($run, $doc, $existing);
    }

    /** Tell that the goods came in without this request. Null: a partial receipt of an order that changed as well, to be handled as a revision. */
    private function receive(ErpSyncRun $run, ErpDocument $doc, DistributionRequest $existing): ?ErpOutcome
    {
        // Once the truck has left, goods coming in is what the trip is for.
        if (! in_array($existing->status, [...self::EDITABLE, RequestStatus::Validated, RequestStatus::Planned], true)) {
            return ErpOutcome::skipped('GOODS_RECEIVED', $existing->id);
        }
        $code = self::RECEIPT_CODES[$doc->receipt->state];
        if ($doc->revision < $this->storedRevision($existing) || $this->warnedRevision($existing, $code) >= $doc->revision) {
            return ErpOutcome::skipped('STALE_REVISION', $existing->id);
        }
        foreach (array_diff(self::RECEIPT_CODES, [$code]) as $other) {
            $this->resolve($existing, $other);
        }
        $this->raise($existing, $code, ['revision' => $doc->revision, 'fields' => $doc->receipt->outstanding], $run);

        return $doc->receipt->state === ErpReceipt::PARTIAL && ! $this->isUnchanged($doc, $existing) ? null : ErpOutcome::warning($code, $existing->id);
    }

    /** The same order as last seen (on the request, or in a newer revision warning), leaving from warehouses the request already uses. */
    private function isUnchanged(ErpDocument $doc, DistributionRequest $existing): bool
    {
        $warned = RequestWarning::query()->where('distribution_request_id', $existing->id)->where('code', 'ERP_REVISION_AVAILABLE')->get()
            ->sortByDesc(fn (RequestWarning $w) => (int) ($w->data['revision'] ?? 0))->first();
        $seen = $warned !== null && (int) ($warned->data['revision'] ?? 0) > (int) $existing->erp_revision ? ($warned->data['snapshot'] ?? null) : $existing->erp_snapshot;
        if (! is_array($seen) || ! $doc->sameContentAs($seen)) {
            return false;
        }

        return $this->leavesFromItsWarehouses($doc, $existing);
    }

    /** The revision the request was made from, but an earlier release gave it a warehouse the ERP does not name. Only while nobody worked on it. */
    private function hasWrongWarehouse(ErpDocument $doc, DistributionRequest $existing): bool
    {
        return $doc->docType === 'SO' && $doc->revision === (int) $existing->erp_revision && $doc->revision === $this->storedRevision($existing)
            && $existing->last_human_edit_at === null && in_array($existing->status, self::EDITABLE, true)
            && ! $this->leavesFromItsWarehouses($doc, $existing);
    }

    private function leavesFromItsWarehouses(ErpDocument $doc, DistributionRequest $existing): bool
    {
        $stops = $existing->locations()->where('role', $this->mapper->requestTypeCode($doc->docType) === 'PUP' ? 'delivery' : 'pickup')->get();

        // A warehouse that is not linked is matched by name, until a person has filled in the stop.
        return $this->mapper->warehouses($doc)->every(fn (?Location $warehouse, string $code) => $warehouse !== null
            ? $stops->contains('location_id', $warehouse->id)
            : $existing->last_human_edit_at !== null || $stops->contains('location_name', $code));
    }

    private function update(ErpSyncRun $run, ErpDocument $doc, DistributionRequest $existing): ErpOutcome
    {
        $previous = $existing->updated_at->copy();
        $draft = $this->mapper->map($doc);
        $complete = $draft->isComplete();

        $columns = $draft->attributes + $this->erpColumns($doc);
        if ($complete && $existing->status === RequestStatus::Draft) {
            $columns += ['status' => RequestStatus::InReview, 'submitted_at' => now()];
        }
        $existing->update($columns);
        $this->replaceLines($existing, $draft);
        $this->warnings->syncWeight($existing);

        if ($complete) {
            $this->resolve($existing, 'ERP_NEEDS_COMPLETION');
        } else {
            $this->raise($existing, 'ERP_NEEDS_COMPLETION', ['fields' => $draft->missing], $run);
        }
        $this->flagAnomalies($existing, $doc, $run);
        $this->intake->bump($existing, $previous);

        AuditLogger::record('request.erp_updated', $existing, null, ['erpRevision' => $doc->revision, 'status' => $existing->status->value]);

        return ErpOutcome::updated($existing->id, $complete ? null : $draft->missing, ! $complete || $this->hasOpenWarnings($existing));
    }

    /** @return array<string, mixed> */
    private function erpColumns(ErpDocument $doc): array
    {
        return [
            'erp_system' => $doc->system, 'erp_doc_type' => $doc->docType, 'erp_doc_no' => $doc->docNoKey(),
            'erp_doc_no_display' => mb_substr($doc->docNo, 0, 100), 'erp_revision' => $doc->revision,
            'erp_payload_hash' => $doc->rawHash, 'erp_snapshot' => $doc->snapshot(),
        ];
    }

    private function replaceLines(DistributionRequest $request, ErpRequestDraft $draft): void
    {
        $direction = $request->requestType()->first()?->cargoDirection(); // null: the column default
        $request->items()->delete();
        foreach (array_values($draft->items) as $i => $item) {
            $request->items()->create($item + ['line_no' => $i + 1] + ($direction === null ? [] : ['direction' => $direction]));
        }
        $request->locations()->delete();
        foreach (array_values($draft->stops) as $i => $stop) {
            $request->locations()->create($stop + ['seq' => $i + 1]);
        }
    }

    /** Highest ERP revision already seen: the stored one or one parked in an open or acknowledged warning. */
    private function storedRevision(DistributionRequest $request): int
    {
        $pending = RequestWarning::query()->where('distribution_request_id', $request->id)
            ->whereIn('code', self::PENDING_CODES)->whereIn('status', ['open', 'acknowledged'])->get()
            ->map(fn (RequestWarning $w) => (int) ($w->data['revision'] ?? 0))->max();

        return max((int) ($request->erp_revision ?? 0), (int) $pending);
    }

    private function activeWarning(DistributionRequest $request, string $code): ?RequestWarning
    {
        return RequestWarning::query()->where('distribution_request_id', $request->id)
            ->where('code', $code)->whereIn('status', ['open', 'acknowledged'])->first();
    }

    /** One open row per request and code (`uq_rw_open`): a repeat updates the data instead of raising again. */
    private function raise(DistributionRequest $request, string $code, array $data, ErpSyncRun $run): bool
    {
        $open = RequestWarning::query()->where('distribution_request_id', $request->id)->where('code', $code)->where('status', 'open')->first();
        if ($open !== null) {
            $newRevision = ($data['revision'] ?? null) !== ($open->data['revision'] ?? null);
            $open->update(['data' => $data]);

            return $newRevision;
        }
        $request->warnings()->create([
            'code' => $code, 'severity' => 'warning', 'status' => 'open', 'data' => $data,
            'raised_by_run_id' => $run->id, 'raised_at' => now(),
        ]);

        return true;
    }

    /** Highest revision any warning of this code (open, acknowledged or resolved) already reported. */
    private function warnedRevision(DistributionRequest $request, string $code): int
    {
        return (int) RequestWarning::query()->where('distribution_request_id', $request->id)->where('code', $code)->get()
            ->map(fn (RequestWarning $w) => (int) ($w->data['revision'] ?? 0))->max();
    }

    /**
     * PC-07: a hint, never a block. The warning carries reason codes and the revision; the request keeps its status.
     * Re-evaluated on every ERP update; resolved when the document no longer looks unusual.
     */
    private function flagAnomalies(DistributionRequest $request, ErpDocument $doc, ErpSyncRun $run): void
    {
        $reasons = $this->anomalies->detect($doc);
        if ($reasons === []) {
            $this->resolve($request, self::ANOMALY);

            return;
        }
        $this->raise($request, self::ANOMALY, ['reasons' => $reasons, 'revision' => $doc->revision], $run);
    }

    private function notifyRevision(DistributionRequest $request, ErpDocument $doc): void
    {
        $this->notifier->notifyAdmins(ErpNotifier::REVISION_AVAILABLE, [
            'requestId' => $request->id, 'code' => $request->code, 'docType' => $doc->docType, 'docNo' => $doc->docNo, 'revision' => $doc->revision,
        ]);
    }

    private function resolve(DistributionRequest $request, string $code): void
    {
        RequestWarning::query()->where('distribution_request_id', $request->id)->where('code', $code)->where('status', 'open')
            ->update(['status' => 'resolved', 'resolved_at' => now()]);
    }

    private function hasOpenWarnings(DistributionRequest $request): bool
    {
        return $request->warnings()->where('status', 'open')->exists();
    }
}
