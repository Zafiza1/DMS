<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpLine;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\RequestLocation;

/**
 * PC-07 anomaly hints (SECURITY-PLAN T-33, APR-0009). An ERP request carries no human-authored content, so a doubtful
 * document gets a visible hint: a warning plus the `ERP` provenance, listed in the Manager control view. A hint never
 * blocks the import and never changes a status. Thresholds are configuration (`erp.anomaly.*`), not code.
 */
class ErpAnomalyDetector
{
    public const WEIGHT = 'WEIGHT_ABOVE_THRESHOLD';

    public const QTY = 'QTY_ABOVE_THRESHOLD';

    public const NEW_PARTNER = 'NEW_PARTNER';

    public const UNKNOWN_LOCATION = 'UNKNOWN_LOCATION';

    /** @return list<string> reason codes, in a fixed order */
    public function detect(ErpDocument $doc): array
    {
        $reasons = [];

        $maxWeight = (float) config('erp.anomaly.max_total_weight_kg', 30000);
        $weight = array_sum(array_map(fn (ErpLine $l) => (float) ($l->weightKg ?? 0), $doc->lines));
        if ($maxWeight > 0 && $weight > $maxWeight) {
            $reasons[] = self::WEIGHT;
        }

        $maxQty = (float) config('erp.anomaly.max_line_qty', 10000);
        foreach ($doc->lines as $line) {
            if ($maxQty > 0 && (float) $line->qty > $maxQty) {
                $reasons[] = self::QTY;
                break;
            }
        }

        $partner = Location::query()->where('erp_partner_code', $doc->partner->code)->first();
        if ($partner === null) {
            $reasons[] = self::UNKNOWN_LOCATION;
        } elseif (! $this->seenBefore($partner, $doc)) {
            $reasons[] = self::NEW_PARTNER;
        }

        return $reasons;
    }

    /** True when an earlier ERP request (another document) already used this partner's location. */
    private function seenBefore(Location $partner, ErpDocument $doc): bool
    {
        return RequestLocation::query()->where('location_id', $partner->id)
            ->whereHas('request', fn ($r) => $r->where('source', 'erp')
                ->where(fn ($q) => $q->where('erp_doc_type', '!=', $doc->docType)->orWhere('erp_doc_no', '!=', $doc->docNoKey())))
            ->exists();
    }
}
