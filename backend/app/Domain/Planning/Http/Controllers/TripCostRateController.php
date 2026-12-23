<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Planning\Models\DistributionPlan;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Rates behind the cost estimate of the planning canvas: crew allowance per region and fuel price per litre (rupiah).
 * One `app_settings` value, replaced as a whole. Estimates only: nothing is paid or posted from here.
 */
class TripCostRateController extends Controller
{
    use AuthorizesRequests;

    private const KEY = 'trip_cost_rates';

    private const NONE = ['regions' => [], 'fuels' => []];

    public function show(): JsonResponse
    {
        $this->authorize('viewAny', DistributionPlan::class);

        return response()->json(['data' => AppSetting::valueOr(self::KEY, self::NONE)]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorize('manageCosts', DistributionPlan::class);
        $amount = ['required', 'integer', 'min:0', 'max:100000000'];
        $data = $request->validate([
            'regions' => ['present', 'array', 'max:200'],
            'regions.*' => ['array:region,driver,helper'],
            'regions.*.region' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'regions.*.driver' => $amount,
            'regions.*.helper' => $amount,
            'fuels' => ['present', 'array', 'max:20'],
            'fuels.*' => ['array:type,price'],
            'fuels.*.type' => ['required', 'string', 'max:20', 'distinct:ignore_case'],
            'fuels.*.price' => $amount,
        ]);
        $rates = [
            'regions' => array_map(fn (array $r) => ['region' => trim($r['region']), 'driver' => (int) $r['driver'], 'helper' => (int) $r['helper']], array_values($data['regions'])),
            'fuels' => array_map(fn (array $f) => ['type' => trim($f['type']), 'price' => (int) $f['price']], array_values($data['fuels'])),
        ];

        DB::transaction(function () use ($request, $rates) {
            $before = AppSetting::valueOr(self::KEY, self::NONE);
            AppSetting::query()->updateOrCreate(['key' => self::KEY], ['value' => $rates, 'updated_by' => $request->user()->id]);
            // The key of a setting is text and audit_logs.entity_id is a uuid: name the type only.
            AuditLogger::record('trip_costs.updated', new AppSetting, $before, $rates);
        });

        return response()->json(['data' => $rates]);
    }
}
