<?php

namespace App\Domain\Integrations\Erp\Mapping;

use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpLine;
use App\Domain\Integrations\Erp\Dto\ErpPartner;
use App\Domain\Integrations\Erp\Dto\ErpReceipt;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * ERP payload (the mock ERP's JSON shape) to `ErpDocument`, by an explicit field map (ADR-0005 D7, SR-33): only the
 * keys listed here are read, everything else is dropped and never assigned to a model. Every value is validated
 * before a DTO exists; a payload that fails comes back as an `ErpRejectedDocument` carrying field names only.
 * A real connector replaces this class with its own mapper; the DTO is the contract.
 */
class ErpPayloadMapper
{
    /** @var array<string, string> */
    private const RULES = [
        'doc_type' => 'required|string|max:20',
        'doc_no' => 'required|string|max:60', // business_ref_no is varchar(60)
        'revision' => 'required|integer|min:0|max:2147483647',
        'changed_at' => 'required|string|date|after:2000-01-01',
        'cancelled' => 'nullable|boolean',
        'needed_by' => 'nullable|string|date|after:2000-01-01',
        'partner' => 'required|array',
        'partner.code' => 'required|string|max:100',
        'partner.name' => 'nullable|string|max:255',
        'partner.address' => 'nullable|string|max:2000',
        'lines' => 'present|array|max:500',
        'lines.*' => 'array',
        'lines.*.item_code' => 'nullable|string|max:100',
        'lines.*.description' => 'required|string|max:255',
        'lines.*.qty' => 'required|numeric|gt:0|max:1000000|decimal:0,3',
        'lines.*.uom' => 'required|string|max:20',
        'lines.*.weight_kg' => 'nullable|numeric|gt:0|max:1000000',
        'remarks' => 'nullable|string|max:2000',
        'warehouses' => 'nullable|array|max:20',
        'warehouses.*' => 'required|string|max:60',
        'receipt' => 'nullable|array',
        'receipt.state' => 'required_with:receipt|string|in:partial,full,closed',
        'receipt.outstanding' => 'nullable|array|max:500',
        'receipt.outstanding.*' => 'required|string|max:200',
    ];

    /** @param  array<string, mixed>  $payload */
    public function map(string $system, array $payload): ErpDocument|ErpRejectedDocument
    {
        $payload = $this->stripControlCharacters($payload);
        $validator = Validator::make($payload, self::RULES);

        $errors = array_keys($validator->errors()->toArray());
        $lines = $payload['lines'] ?? null;
        if (! $errors && is_array($lines) && $lines === [] && empty($payload['cancelled'])) {
            $errors[] = 'lines';
        }
        if ($errors !== []) {
            return $this->reject($payload, $errors);
        }

        $validated = $validator->validated();
        try {
            $changedAt = $this->instant((string) $validated['changed_at']);
            $neededBy = isset($validated['needed_by']) ? $this->instant((string) $validated['needed_by']) : null;
        } catch (Throwable) {
            return $this->reject($payload, ['changed_at']);
        }
        if ($neededBy !== null && $neededBy->greaterThan(now()->addYears(5))) {
            return $this->reject($payload, ['needed_by']);
        }

        $docType = mb_strtoupper(trim((string) $validated['doc_type']));
        $lineObjects = array_map(fn (array $line) => new ErpLine(
            $this->nullableString($line['item_code'] ?? null),
            trim((string) $line['description']),
            $this->decimal($line['qty'], 3),
            trim((string) $line['uom']),
            isset($line['weight_kg']) ? $this->decimal($line['weight_kg'], 2) : null,
        ), array_values($validated['lines']));

        $canonical = [
            'doc_type' => $docType, 'doc_no' => ErpDocument::normaliseDocNo((string) $validated['doc_no']),
            'revision' => (int) $validated['revision'], 'changed_at' => $changedAt->toIso8601String(),
            'cancelled' => (bool) ($validated['cancelled'] ?? false), 'needed_by' => $neededBy?->toIso8601String(),
            'partner' => ['code' => trim((string) $validated['partner']['code']), 'name' => $this->nullableString($validated['partner']['name'] ?? null)],
            'lines' => array_map(fn (ErpLine $line) => $line->toArray(), $lineObjects),
            'remarks' => $this->nullableString($validated['remarks'] ?? null),
            'warehouses' => array_values(array_unique(array_map('trim', $validated['warehouses'] ?? []))),
        ];

        return new ErpDocument(
            system: $system,
            docType: $docType,
            docNo: trim((string) $validated['doc_no']),
            revision: $canonical['revision'],
            changedAt: $changedAt,
            isCancelled: $canonical['cancelled'],
            neededBy: $neededBy,
            partner: new ErpPartner($canonical['partner']['code'], $canonical['partner']['name'], $this->nullableString($validated['partner']['address'] ?? null)),
            lines: $lineObjects,
            remarks: $canonical['remarks'],
            rawHash: hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
            warehouseCodes: $canonical['warehouses'],
            receipt: isset($validated['receipt']) ? new ErpReceipt($validated['receipt']['state'], array_values($validated['receipt']['outstanding'] ?? [])) : null,
            pickups: $payload['pickups'] ?? null, // made by the adapter, already checked
            createdBy: is_string($payload['created_by'] ?? null) && trim($payload['created_by']) !== '' ? mb_substr(trim($payload['created_by']), 0, 120) : null,
        );
    }

    /**
     * Best-effort key and position of a payload that failed validation, so the sync can hold or release the cursor.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $errors  validator keys (field names only)
     */
    public function reject(array $payload, array $errors): ErpRejectedDocument
    {
        $docType = is_string($payload['doc_type'] ?? null) && trim($payload['doc_type']) !== '' && mb_strlen($payload['doc_type']) <= 20
            ? mb_strtoupper(trim($payload['doc_type'])) : null;
        $docNo = is_string($payload['doc_no'] ?? null) && trim($payload['doc_no']) !== '' && mb_strlen($payload['doc_no']) <= 100
            ? ErpDocument::normaliseDocNo($payload['doc_no']) : null;
        try {
            $changedAt = is_string($payload['changed_at'] ?? null) ? $this->instant($payload['changed_at']) : null;
        } catch (Throwable) {
            $changedAt = null;
        }
        $fields = array_values(array_unique(array_map(fn (string $e) => (string) preg_replace('/\.\d+(\.|$)/', '.*$1', $e), $errors)));

        return new ErpRejectedDocument($docType, $docNo, $changedAt, $fields);
    }

    private function instant(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value)->setTimezone((string) config('app.timezone', 'UTC'));
    }

    private function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }

    private function decimal(mixed $value, int $places): string
    {
        return number_format((float) $value, $places, '.', '');
    }

    /** Control characters (except tab and line breaks) are removed from every string before validation (D7). */
    private function stripControlCharacters(mixed $value): mixed
    {
        if (is_string($value)) {
            // Control characters plus bidi overrides and zero-width characters (invisible look-alike doc numbers, review F7).
            return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{2066}-\x{2069}\x{FEFF}]/u', '', $value);
        }
        if (is_array($value)) {
            return array_map(fn ($v) => $this->stripControlCharacters($v), $value);
        }

        return $value;
    }
}
