<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Erp\Security\ErpMockGuard;
use App\Domain\Integrations\Erp\Sync\ErpMasterSync;
use App\Domain\Integrations\Erp\Sync\ErpMasterSyncJob;
use App\Domain\Integrations\Erp\Sync\ErpSyncSchedule;
use App\Domain\Integrations\Models\ErpConnection;
use App\Support\Errors\ApiProblem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Throwable;

/** All master data of the ERP at once, Super Admin only: start it, and see how the last one went. */
class MasterDataController extends Controller
{
    use AuthorizesRequests;

    public function show(ErpMasterSync $sync): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);

        return response()->json(['data' => $sync->last()]);
    }

    public function store(Request $request, ErpMasterSync $sync, ErpSyncSchedule $schedule): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);
        ErpMockGuard::assertAllowed();
        if (! $schedule->isConfigured()) {
            throw ApiProblem::of('ERP_NOT_CONFIGURED');
        }
        if ($sync->isActive()) {
            throw ApiProblem::of('SYNC_IN_PROGRESS');
        }

        $sync->mark('queued');
        try {
            ErpMasterSyncJob::dispatch((string) $request->user()->id);
        } catch (Throwable $e) {
            $sync->mark('failed');
            throw $e;
        }

        return response()->json(['data' => ['status' => 'queued']], 202);
    }
}
