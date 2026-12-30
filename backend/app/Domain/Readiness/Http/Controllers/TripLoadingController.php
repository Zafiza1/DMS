<?php

namespace App\Domain\Readiness\Http\Controllers;

use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingLine;
use App\Domain\Readiness\Services\ErpStockLookup;
use App\Domain\Readiness\Services\TripLoadingService;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** `/readiness/trips/{trip}/loading`: stock and loaded quantity per line, and buying a shortage from a supplier. */
class TripLoadingController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly TripLoadingService $loading) {}

    public function show(Trip $trip): JsonResponse
    {
        $this->authorize('viewReadiness', TripLoadingLine::class);

        return $this->answer($trip);
    }

    public function update(Request $request, Trip $trip): JsonResponse
    {
        $this->authorize('recordLoading', TripLoadingLine::class);
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.request_item_id' => ['required', 'uuid', 'distinct'],
            'lines.*.location_id' => ['sometimes', 'uuid'],
            'lines.*.available_qty' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999'],
            'lines.*.loaded_qty' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999'],
        ]);
        $this->loading->record($trip, $request->user(), $data['lines']);

        return $this->answer($trip->refresh());
    }

    /** ERP stock per line, on request. An ERP failure answers `{ok: false, error: code}` so the manual count stays usable. */
    public function stock(Trip $trip, ErpStockLookup $lookup): JsonResponse
    {
        $this->authorize('recordLoading', TripLoadingLine::class);
        try {
            return response()->json(['data' => ['ok' => true, 'lines' => $lookup->forTrip($trip)]]);
        } catch (ErpAdapterException $e) {
            return response()->json(['data' => ['ok' => false, 'error' => $e->reason]]);
        }
    }

    /** Stock for one request while a plan is made: only a warning, nothing is stored or reserved. */
    public function requestStock(DistributionRequest $distributionRequest, ErpStockLookup $lookup): JsonResponse
    {
        $this->authorize('create', DistributionPlan::class);
        $this->authorize('view', $distributionRequest);
        try {
            return response()->json(['data' => ['ok' => true] + $lookup->forRequest($distributionRequest)]);
        } catch (ErpAdapterException $e) {
            return response()->json(['data' => ['ok' => false, 'error' => $e->reason]]);
        }
    }

    public function purchase(Request $request, Trip $trip): JsonResponse
    {
        $this->authorize('recordLoading', TripLoadingLine::class);
        $this->authorize('create', DistributionRequest::class);
        $data = $request->validate([
            'supplier_location_id' => ['required', 'uuid', Rule::exists('locations', 'id')->where('type', LocationType::Supplier->value)->where('is_active', true)],
            'request_item_ids' => ['required', 'array', 'min:1', 'max:100'],
            'request_item_ids.*' => ['required', 'uuid', 'distinct'],
        ]);
        $purchase = $this->loading->purchase($trip, $request->user(), $data['supplier_location_id'], $data['request_item_ids']);

        return response()->json(['data' => ['requestId' => $purchase->id, 'code' => $purchase->code]], 201);
    }

    private function answer(Trip $trip): JsonResponse
    {
        $trip->loadMissing(['plan', 'loadingLocation']);

        return response()->json(['data' => [
            'tripId' => $trip->id,
            'tripCode' => $trip->code,
            'planStatus' => $trip->plan->status->value,
            'departed' => $trip->actual_depart_at !== null,
            'warehouse' => $trip->loadingLocation?->name,
            'loadingPoint' => $trip->loading_point,
            'loadingAt' => $trip->loading_at?->toIso8601String(),
            'lines' => $this->loading->lines($trip)->map(fn (array $row) => [
                'requestItemId' => $row['item']->id,
                'requestId' => $row['item']->distribution_request_id,
                'requestCode' => $row['item']->request->code,
                'description' => $row['item']->description,
                'uom' => $row['item']->uom,
                'warehouseId' => $row['warehouseId'],
                'warehouses' => array_map(fn (string $id, string $name) => ['id' => $id, 'name' => $name], array_keys($row['warehouses']), $row['warehouses']),
                'plannedQty' => $row['planned'],
                'availableQty' => $row['line']?->available_qty,
                'loadedQty' => $row['line']?->loaded_qty,
                'stockSource' => $row['line']?->stock_source,
                'stockCheckedAt' => $row['line']?->stock_checked_at?->toIso8601String(),
                'status' => $row['status'],
                'purchase' => $row['line']?->purchaseRequest === null ? null : [
                    'requestId' => $row['line']->purchaseRequest->id,
                    'code' => $row['line']->purchaseRequest->code,
                    'status' => $row['line']->purchaseRequest->status->value,
                ],
            ])->all(),
        ]]);
    }
}
