<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Models\ErpSyncRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Read shape of a run (API-SPEC 5.8). Field by field: no payload, no secret, only catalogue text. @mixin ErpSyncRun */
class RunResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trigger' => $this->trigger,
            'triggeredBy' => $this->relationLoaded('triggeredBy') ? $this->triggeredBy?->name : null,
            'queuedAt' => $this->queued_at?->toIso8601String(),
            'startedAt' => $this->started_at?->toIso8601String(),
            'finishedAt' => $this->finished_at?->toIso8601String(),
            'status' => $this->status,
            'read' => $this->docs_read,
            'created' => $this->docs_created,
            'updated' => $this->docs_updated,
            'skipped' => $this->docs_skipped,
            'failed' => $this->docs_failed,
            'warnings' => $this->docs_warned,
            'errorCode' => $this->error_code,
            'errorMessage' => $this->error_message,
        ];
    }
}
