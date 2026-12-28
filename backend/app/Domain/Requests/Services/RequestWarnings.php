<?php

namespace App\Domain\Requests\Services;

use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestWarning;
use Illuminate\Database\Eloquent\Collection;

/**
 * Soft warnings kept in `request_warnings` (API-SPEC 4a A, never an HTTP error). Intake raises
 * `WEIGHT_MISSING_ENTRY` while a line has no weight and resolves it when every line has one; the ERP pull (T-070)
 * raises the ERP codes on the same table.
 */
class RequestWarnings
{
    public const WEIGHT_MISSING_ENTRY = 'WEIGHT_MISSING_ENTRY';

    public const ERP_NEEDS_COMPLETION = 'ERP_NEEDS_COMPLETION';

    /** Open or close the weight warning to match the request's lines. Call inside the transaction that saved them. */
    public function syncWeight(DistributionRequest $request): void
    {
        $lines = $request->items()->whereNull('weight_kg')->pluck('line_no')->map(fn ($n) => (int) $n)->all();
        $open = $request->warnings()->where('code', self::WEIGHT_MISSING_ENTRY)->where('status', 'open')->first();

        if ($lines !== []) {
            if ($open === null) {
                $request->warnings()->create([
                    'code' => self::WEIGHT_MISSING_ENTRY, 'severity' => 'warning', 'status' => 'open',
                    'data' => ['lines' => $lines], 'raised_at' => now(),
                ]);
            } else {
                $open->update(['data' => ['lines' => $lines]]);
            }
        } elseif ($open !== null) {
            $open->update(['status' => 'resolved', 'resolved_at' => now()]);
        }
    }

    /**
     * Keep the completion warning of an ERP draft to what a person has not filled in yet; the ERP pull raises it.
     *
     * @param  list<string>  $missing
     */
    public function syncCompletion(DistributionRequest $request, array $missing): void
    {
        $open = $request->warnings()->where('code', self::ERP_NEEDS_COMPLETION)->where('status', 'open')->first();
        $open?->update($missing === [] ? ['status' => 'resolved', 'resolved_at' => now()] : ['data' => ['fields' => $missing]]);
    }

    /** @return Collection<int, RequestWarning> open and acknowledged, oldest first */
    public function active(DistributionRequest $request)
    {
        return $request->warnings()->whereIn('status', ['open', 'acknowledged'])->orderBy('raised_at')->orderBy('code')->get();
    }
}
