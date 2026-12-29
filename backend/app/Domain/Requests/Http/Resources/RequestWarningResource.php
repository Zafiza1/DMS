<?php

namespace App\Domain\Requests\Http\Resources;

use App\Domain\Requests\Services\MissingFieldText;
use App\Support\Language\Language;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One row of `request_warnings` as API-SPEC 5.1 lists it: `{code, message, severity, raisedAt, acknowledgedBy?, acknowledgedAt?, data}`. */
class RequestWarningResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = is_array($this->data) ? $this->data : [];

        return [
            'code' => $this->code,
            'message' => $this->message($data),
            'severity' => $this->severity,
            'status' => $this->status,
            'raisedAt' => $this->raised_at?->toIso8601String(),
            'acknowledgedBy' => $this->acknowledged_by,
            'acknowledgedAt' => $this->acknowledged_at?->toIso8601String(),
            'data' => $data,
        ];
    }

    /** Catalogue text; `fields` of the data fill `:fields`. A code the catalogue does not know shows as the code. */
    private function message(array $data): string
    {
        $key = 'errors.'.$this->code;
        $fields = $data['fields'] ?? null;
        $request = $this->resource->relationLoaded('request') ? $this->resource->request : null;
        // Warning codes come from the rows (intake here, the ERP pull in T-070), so the code is data, not a literal.
        $text = trans($key, ['fields' => is_array($fields) ? MissingFieldText::list(array_map('strval', array_values($fields)), $request) : (string) $fields], Language::current());

        return $text === $key ? $this->code : $text;
    }
}
