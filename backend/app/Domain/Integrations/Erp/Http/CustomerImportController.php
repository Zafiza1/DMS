<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Sync\ErpCustomerImport;
use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** ERP customers and their delivery addresses, for whoever manages the connection. Answers like WarehouseController. */
class CustomerImportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly ErpCustomerImport $import) {}

    public function index(): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);

        return $this->answer(fn () => null);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('manage', ErpConnection::class);
        $data = $request->validate(['codes' => ['required', 'array', 'min:1', 'max:200'], 'codes.*' => ['required', 'string', 'max:60', 'distinct']]);

        return $this->answer(fn () => $this->import->import($request->user(), $data['codes']));
    }

    private function answer(callable $before): JsonResponse
    {
        try {
            $before();
            $rows = $this->import->preview();
        } catch (ErpAdapterException $e) {
            return response()->json(['data' => ['ok' => false, 'error' => $e->reason]]);
        }

        return response()->json(['data' => ['ok' => true, 'customers' => $rows->map(fn (array $row) => [
            'code' => $row['key'], 'name' => $row['name'], 'address' => $row['address']?->address ?? $row['customer']->address,
            'isActive' => $row['isActive'], 'status' => $row['status'],
            'location' => $row['location'] === null ? null : ['id' => $row['location']->id, 'code' => $row['location']->code, 'name' => $row['location']->name],
        ])->all()]]);
    }
}
