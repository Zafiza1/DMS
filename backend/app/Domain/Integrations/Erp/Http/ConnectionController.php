<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Security\ErpConnectionSettings;
use App\Domain\Integrations\Erp\Security\ErpMockGuard;
use App\Domain\Integrations\Erp\Stockwise\StockwiseAdapter;
use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/** ERP connection settings, Super Admin only (API-SPEC 5.8, ADR-0005 D9). The secret is write-only. */
class ConnectionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly ErpConnectionSettings $settings) {}

    public function show(): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);

        return response()->json(['data' => ConnectionResource::shape($this->settings->current())]);
    }

    public function update(ConnectionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $saved = $this->settings->save($request->user(), [
            'base_url' => $data['base_url'], 'auth_type' => $data['auth_type'], 'is_active' => (bool) $data['is_active'],
            'interval_minutes' => (int) $data['interval_minutes'], 'secret' => $data['secret'] ?? null,
        ]);

        return response()->json(['data' => ConnectionResource::shape($saved)]);
    }

    /**
     * `ping()` through the configured adapter; the answer is `{ok: true, missingRights}` or `{ok: false, error: code}`,
     * never detail. A key can be valid and still lack the right the sync needs.
     */
    public function test(ErpAdapterResolver $adapters): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);
        ErpMockGuard::assertAllowed();

        try {
            $adapter = $adapters->make((string) config('erp.system'));
            $adapter->ping();
            $missing = $adapter instanceof StockwiseAdapter ? $adapter->missingRights() : [];
        } catch (ErpAdapterException $e) {
            AuditLogger::record('erp.connection.tested', $this->settings->current() ?? new ErpConnection, null, ['ok' => false, 'error' => $e->reason]);

            return response()->json(['data' => ['ok' => false, 'error' => $e->reason]]);
        }

        AuditLogger::record('erp.connection.tested', $this->settings->current() ?? new ErpConnection, null, ['ok' => true, 'missingRights' => $missing]);

        return response()->json(['data' => ['ok' => true, 'missingRights' => $missing]]);
    }
}
