<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Models\ErpSyncRunItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One document outcome of a run: codes and field names only, never values (ADR-0005 D8). @mixin ErpSyncRunItem */
class RunItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'docType' => $this->doc_type,
            'docNo' => $this->doc_no,
            'revision' => $this->revision,
            'outcome' => $this->outcome,
            'reasonCode' => $this->reason_code,
            'fieldNames' => $this->field_names,
            'requestId' => $this->distribution_request_id,
        ];
    }
}
