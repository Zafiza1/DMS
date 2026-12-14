<?php

namespace App\Domain\Locations\Exceptions;

use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;

/**
 * A business refusal of the locations API with a stable catalogue code (API-SPEC section 4 and 4a).
 *
 * Rendered by the shared exception renderer (T-058, `App\Support\Errors`); this class only names the cases.
 */
class LocationProblem extends ApiProblem
{
    /** 403: Admin may add locations only from the request form (API-SPEC 5.4a, S5 review L1). */
    public static function createRestricted(): self
    {
        return self::of('LOCATION_CREATE_RESTRICTED');
    }

    public static function codeTaken(): self
    {
        return self::of('LOCATION_CODE_TAKEN', details: [
            ['field' => 'code', 'issue' => 'LOCATION_CODE_TAKEN', 'message' => ErrorCatalogue::message('LOCATION_CODE_TAKEN')],
        ]);
    }

    public static function erpCodeTaken(): self
    {
        $message = ErrorCatalogue::message('ERP_PARTNER_CODE_TAKEN');

        return new self(422, 'VALIDATION_FAILED', $message, [
            ['field' => 'erp_partner_code', 'issue' => 'ERP_PARTNER_CODE_TAKEN', 'message' => $message],
        ]);
    }

    /**
     * 422 VALIDATION_FAILED with `details[].issue = POSSIBLE_DUPLICATE` and the matching locations (API-SPEC 5.4a).
     *
     * @param  list<array{id: string, code: string, name: string, address: string, isActive: bool}>  $matches
     */
    public static function possibleDuplicate(array $matches): self
    {
        $message = ErrorCatalogue::message('POSSIBLE_DUPLICATE');

        return new self(422, 'VALIDATION_FAILED', $message, [[
            'field' => 'name',
            'issue' => 'POSSIBLE_DUPLICATE',
            'message' => $message,
            'matchingIds' => array_column($matches, 'id'),
            'matches' => $matches,
        ]]);
    }
}
