<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Models\ErpSyncFailure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** A quarantined document (ADR-0005 D3): key, reason code and counters; no payload exists to show. @mixin ErpSyncFailure */
class QuarantineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'docType' => $this->doc_type,
            'docNo' => $this->doc_no,
            'reasonCode' => $this->reason_code,
            'consecutiveFailures' => $this->consecutive_failures,
            'lastRevision' => $this->last_revision,
            'firstFailedAt' => $this->first_failed_at?->toIso8601String(),
            'lastFailedAt' => $this->last_failed_at?->toIso8601String(),
            'quarantinedAt' => $this->quarantined_at?->toIso8601String(),
            'lastRunId' => $this->last_run_id,
        ];
    }
}
