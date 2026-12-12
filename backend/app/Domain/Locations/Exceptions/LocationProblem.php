<?php

namespace App\Domain\Locations\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A business refusal of the locations API with a stable catalogue code (API-SPEC section 4 and 4a).
 *
 * Renders `{message, error: {code, message, details}}`; 422 also carries Laravel's `errors` key for one
 * release, like the rest of the API (API-SPEC section 4). The shared exception renderer is T-058: when it
 * lands this class can map onto it without changing callers.
 */
class LocationProblem extends RuntimeException
{
    /**
     * @param  list<array<string, mixed>>  $details  `[{field, issue, message, ...}]`
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    /** 403: Admin may add locations only from the request form (API-SPEC 5.4a, S5 review L1). */
    public static function createRestricted(): self
    {
        return new self(403, 'LOCATION_CREATE_RESTRICTED', 'Anda hanya dapat menambah lokasi dari formulir request.');
    }

    public static function codeTaken(): self
    {
        return new self(422, 'LOCATION_CODE_TAKEN', 'Kode lokasi sudah dipakai.', [
            ['field' => 'code', 'issue' => 'LOCATION_CODE_TAKEN', 'message' => 'Kode lokasi sudah dipakai.'],
        ]);
    }

    public static function erpCodeTaken(): self
    {
        return new self(422, 'VALIDATION_FAILED', 'Kode mitra ERP sudah dipakai lokasi lain.', [
            ['field' => 'erp_partner_code', 'issue' => 'ERP_PARTNER_CODE_TAKEN', 'message' => 'Kode mitra ERP sudah dipakai lokasi lain.'],
        ]);
    }

    /**
     * 422 VALIDATION_FAILED with `details[].issue = POSSIBLE_DUPLICATE` and the matching locations (API-SPEC 5.4a).
     *
     * @param  list<array{id: string, code: string, name: string, address: string, isActive: bool}>  $matches
     */
    public static function possibleDuplicate(array $matches): self
    {
        $message = 'Lokasi dengan nama dan alamat yang sama sudah ada. Kirim ulang dengan confirm_duplicate=true untuk tetap menyimpan.';

        return new self(422, 'VALIDATION_FAILED', $message, [[
            'field' => 'name',
            'issue' => 'POSSIBLE_DUPLICATE',
            'message' => $message,
            'matchingIds' => array_column($matches, 'id'),
            'matches' => $matches,
        ]]);
    }

    public function render(): JsonResponse
    {
        $body = [
            'message' => $this->getMessage(),
            'error' => ['code' => $this->errorCode, 'message' => $this->getMessage(), 'details' => $this->details],
        ];
        if ($this->status === 422) {
            $errors = [];
            foreach ($this->details as $detail) {
                $errors[$detail['field'] ?? 'location'][] = $detail['message'] ?? $this->getMessage();
            }
            $body['errors'] = $errors;
        }

        return response()->json($body, $this->status);
    }
}
