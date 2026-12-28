<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/** Super Admin issues or revokes the ERP's key for reading delivery statuses. */
class StatusKeyController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly ErpStatusKey $key) {}

    public function store(Request $request): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);

        return response()->json(['data' => ['key' => $this->key->issue($request->user())]], 201)->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request): Response
    {
        $this->authorize('manage', ErpConnection::class);
        $this->key->revoke($request->user());

        return response()->noContent();
    }
}
