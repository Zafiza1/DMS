<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestWarning;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Soft warnings kept in `request_warnings` (API-SPEC 4a A, never an HTTP error). Intake raises
 * `WEIGHT_MISSING_ENTRY` while a line has no weight and resolves it when every line has one; the ERP pull (T-070)
 * raises the ERP codes on the same table.
 */
class RequestWarnings
{
    public const WEIGHT_MISSING_ENTRY = 'WEIGHT_MISSING_ENTRY';

    public const ERP_NEEDS_COMPLETION = 'ERP_NEEDS_COMPLETION';

    /**
     * Open or close the weight warning to match the request's lines; one a person has read opens again only when other
     * lines lack a weight. Call inside the transaction that saved them.
     */
    public function syncWeight(DistributionRequest $request): void
    {
        $lines = $request->items()->whereNull('weight_kg')->pluck('line_no')->map(fn ($n) => (int) $n)->all();
        $active = $this->activeOf($request, self::WEIGHT_MISSING_ENTRY);

        if ($lines !== []) {
            if ($active === null) {
                $request->warnings()->create([
                    'code' => self::WEIGHT_MISSING_ENTRY, 'severity' => 'warning', 'status' => 'open',
                    'data' => ['lines' => $lines], 'raised_at' => now(),
                ]);
            } elseif (($active->data['lines'] ?? null) !== $lines) {
                $active->update(['data' => ['lines' => $lines], 'status' => 'open', 'acknowledged_by' => null, 'acknowledged_at' => null]);
            }
        } elseif ($active !== null) {
            $active->update(['status' => 'resolved', 'resolved_at' => now()]);
        }
    }

    /**
     * Keep the completion warning of an ERP draft to what a person has not filled in yet; the ERP pull raises it.
     *
     * @param  list<string>  $missing
     */
    public function syncCompletion(DistributionRequest $request, array $missing): void
    {
        $this->activeOf($request, self::ERP_NEEDS_COMPLETION)?->update($missing === [] ? ['status' => 'resolved', 'resolved_at' => now()] : ['data' => ['fields' => $missing]]);
    }

    /** A person has read the warning and keeps the request; it changes nothing else. Reading it twice keeps the first reader. */
    public function dismiss(DistributionRequest $request, string $code, User $actor): RequestWarning
    {
        return DB::transaction(function () use ($request, $code, $actor): RequestWarning {
            $warning = $request->warnings()->where('code', $code)->whereIn('status', ['open', 'acknowledged'])
                ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")->lockForUpdate()->firstOrFail();
            if ($warning->status === 'open') {
                $warning->update(['status' => 'acknowledged', 'acknowledged_by' => $actor->id, 'acknowledged_at' => now()]);
                AuditLogger::record('request.warning_dismissed', $request, null, ['code' => $code], $actor->id);
            }

            return $warning;
        });
    }

    private function activeOf(DistributionRequest $request, string $code): ?RequestWarning
    {
        return $this->active($request)->where('code', $code)->sortByDesc(fn (RequestWarning $w) => $w->status === 'open')->first();
    }

    /** @return Collection<int, RequestWarning> open and acknowledged, oldest first */
    public function active(DistributionRequest $request)
    {
        return $request->warnings()->whereIn('status', ['open', 'acknowledged'])->orderBy('raised_at')->orderBy('code')->get();
    }
}
