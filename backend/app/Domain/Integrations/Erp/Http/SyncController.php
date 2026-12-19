<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\Exceptions\ErpSyncInProgress;
use App\Domain\Integrations\Erp\Security\ErpMockGuard;
use App\Domain\Integrations\Erp\Sync\ErpRunRegistry;
use App\Domain\Integrations\Erp\Sync\ErpStatusReport;
use App\Domain\Integrations\Erp\Sync\ErpSyncJob;
use App\Domain\Integrations\Erp\Sync\ErpSyncSchedule;
use App\Domain\Integrations\Models\ErpSyncFailure;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Support\Errors\ApiProblem;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** ERP sync endpoints (API-SPEC 5.8, T-072): Sync now, run log, status banner, quarantine and retry. */
class SyncController extends Controller
{
    use AuthorizesRequests;

    /** Items returned with one run; a run is capped at `erp.max_documents` anyway. */
    private const ITEM_LIMIT = 500;

    /** `POST /integrations/erp/sync`: queue a manual run. Never runs the pull inside the request. */
    public function store(Request $request, ErpSyncSchedule $schedule, ErpRunRegistry $registry): JsonResponse
    {
        $this->authorize('sync', ErpSyncRun::class);
        ErpMockGuard::assertAllowed();
        if (! $schedule->isConfigured()) {
            throw ApiProblem::of('ERP_NOT_CONFIGURED');
        }

        try {
            $run = $registry->enqueue($schedule->system(), (string) $request->user()->id);
        } catch (ErpSyncInProgress) {
            throw ApiProblem::of('SYNC_IN_PROGRESS');
        }

        // T-086 SR-40 (SECURITY-PLAN §8.1 `erp.sync_triggered`): the run row holds the detail, the audit row the act.
        AuditLogger::record('erp.sync_triggered', $run, null, ['system' => $run->system, 'trigger' => $run->trigger]);

        try {
            ErpSyncJob::dispatch($run->id, (string) $request->user()->id);
        } catch (Throwable $e) {
            $registry->failQueued($run->id); // never leave a queued run that nothing will pick up
            throw $e;
        }

        return response()->json(['data' => ['runId' => $run->id, 'status' => ErpSyncRun::STATUS_QUEUED]], 202);
    }

    public function runs(Request $request): AnonymousResourceCollection
    {
        $this->authorize('view', ErpSyncRun::class);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(ErpSyncRun::STATUSES)],
            'trigger' => ['nullable', Rule::in(ErpSyncRun::TRIGGERS)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return RunResource::collection(
            ErpSyncRun::query()->with('triggeredBy:id,name')
                ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
                ->when(isset($filters['trigger']), fn ($q) => $q->where('trigger', $filters['trigger']))
                ->orderByDesc('queued_at')->orderByDesc('id')
                ->cursorPaginate((int) ($filters['limit'] ?? 20))
        );
    }

    public function run(string $run): JsonResponse
    {
        $this->authorize('view', ErpSyncRun::class);
        $model = Str::isUuid($run) ? ErpSyncRun::query()->with('triggeredBy:id,name')->find($run) : null;
        abort_if($model === null, 404);

        $items = $model->items()->orderBy('created_at')->orderBy('id')->limit(self::ITEM_LIMIT + 1)->get();

        return response()->json(['data' => (new RunResource($model))->resolve() + [
            'items' => RunItemResource::collection($items->take(self::ITEM_LIMIT))->resolve(),
            'itemsTruncated' => $items->count() > self::ITEM_LIMIT,
        ]]);
    }

    public function status(ErpStatusReport $report): JsonResponse
    {
        $this->authorize('view', ErpSyncRun::class);

        return response()->json(['data' => $report->build()]);
    }

    public function quarantine(Request $request): AnonymousResourceCollection
    {
        $this->authorize('view', ErpSyncRun::class);
        $limit = (int) ($request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:100']])['limit'] ?? 20);

        return QuarantineResource::collection(
            ErpSyncFailure::query()->where('system', (string) config('erp.system'))
                ->whereNotNull('quarantined_at')->whereNull('retried_at')
                ->orderByDesc('quarantined_at')->orderByDesc('id')->cursorPaginate($limit)
        );
    }

    /**
     * `POST /integrations/erp/quarantine/{id}/retry`: stamp the failure row (`retried_at`, never deleted: `dms_app` has
     * no DELETE) and move the cursor back so the next run reads the document again. Refused (409) while a run is active:
     * a cursor move under a running worker would break the fence.
     */
    public function retry(Request $request, string $id, ErpRunRegistry $registry): JsonResponse
    {
        $this->authorize('retry', ErpSyncRun::class);

        DB::transaction(function () use ($request, $id, $registry) {
            $failure = Str::isUuid($id)
                ? ErpSyncFailure::query()->whereKey($id)->where('system', (string) config('erp.system'))
                    ->whereNotNull('quarantined_at')->whereNull('retried_at')->lockForUpdate()->first()
                : null;
            if ($failure === null) {
                throw ApiProblem::of('QUARANTINE_NOT_FOUND');
            }

            // Where the held cursor stood when the document was last read; unknown (pruned run): from the start.
            $from = $failure->lastRun?->cursor_before;
            if (! $registry->rewind($failure->system, $from === null ? null : CarbonImmutable::instance($from))) {
                throw ApiProblem::of('SYNC_IN_PROGRESS');
            }

            $failure->forceFill(['quarantined_at' => null, 'retried_at' => now(), 'retried_by' => $request->user()->id])->save();
            AuditLogger::record('erp.quarantine.retried', $failure, null, [
                'system' => $failure->system, 'docType' => $failure->doc_type, 'docNo' => $failure->doc_no,
                'reasonCode' => $failure->reason_code, 'consecutiveFailures' => $failure->consecutive_failures,
            ]);
        });

        return response()->json(['data' => ['id' => $id, 'status' => 'retry_scheduled']], 202);
    }
}
