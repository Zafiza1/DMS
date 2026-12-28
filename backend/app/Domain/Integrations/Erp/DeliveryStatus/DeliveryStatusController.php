<?php

namespace App\Domain\Integrations\Erp\DeliveryStatus;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

class DeliveryStatusController extends Controller
{
    /** Read by the ERP with its status key; same paging as the STOCKWISE API. */
    public function index(Request $request, DeliveryStatusQuery $query): JsonResponse
    {
        $data = $request->validate([
            'so_number' => ['sometimes', 'string', 'max:100'],
            'updated_since' => ['sometimes', 'date'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $page = $query->page($data['so_number'] ?? null, isset($data['updated_since']) ? Carbon::parse($data['updated_since'])->utc() : null, (int) ($data['page'] ?? 1), (int) ($data['per_page'] ?? 50));

        return response()->json(['data' => $page->items(), 'meta' => [
            'page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage(),
        ]]);
    }
}
