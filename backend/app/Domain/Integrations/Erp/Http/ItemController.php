<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Erp\Dto\ErpItem;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpItemSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Items of the ERP for whoever enters a request. Read live, nothing is stored; a failure is an answer, so typing goes on. */
class ItemController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, ErpAdapterResolver $adapters): JsonResponse
    {
        $this->authorize('create', DistributionRequest::class);
        $data = $request->validate(['search' => ['required', 'string', 'min:2', 'max:100']]);

        try {
            $adapter = $adapters->make((string) config('erp.system'));
            if (! $adapter instanceof ErpItemSource) {
                throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
            }
            $items = $adapter->searchItems(trim($data['search']));
        } catch (ErpAdapterException $e) {
            return response()->json(['data' => ['ok' => false, 'error' => $e->reason]]);
        }

        return response()->json(['data' => ['ok' => true, 'items' => array_map(fn (ErpItem $i) => ['code' => $i->code, 'name' => $i->name, 'uom' => $i->uom], $items)]]);
    }
}
