<?php

namespace App\Domain\Requests\Exceptions;

use App\Domain\Requests\Enums\RequestStatus;
use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;

/**
 * A business refusal of the request intake API with a stable catalogue code (API-SPEC 4a block A).
 *
 * Rendered by the shared exception renderer (T-058). Every code is a string literal at its call so
 * `ErrorCatalogueTest` can scan it; the field detail repeats the code as `details[].issue`.
 */
class RequestProblem extends ApiProblem
{
    public static function urgentReasonRequired(): self
    {
        $message = ErrorCatalogue::message('URGENT_REASON_REQUIRED');

        return new self(422, 'URGENT_REASON_REQUIRED', $message, [['field' => 'urgent_reason', 'issue' => 'URGENT_REASON_REQUIRED', 'message' => $message]]);
    }

    public static function urgentReasonTooLong(): self
    {
        $message = ErrorCatalogue::message('URGENT_REASON_TOO_LONG');

        return new self(422, 'URGENT_REASON_TOO_LONG', $message, [['field' => 'urgent_reason', 'issue' => 'URGENT_REASON_TOO_LONG', 'message' => $message]]);
    }

    public static function evidenceRequired(): self
    {
        $message = ErrorCatalogue::message('EVIDENCE_REQUIRED');

        return new self(422, 'EVIDENCE_REQUIRED', $message, [['field' => 'attachments', 'issue' => 'EVIDENCE_REQUIRED', 'message' => $message]]);
    }

    /** @param  list<string>  $fields */
    public static function incomplete(array $fields): self
    {
        $message = ErrorCatalogue::message('REQUEST_INCOMPLETE', ['fields' => implode(', ', $fields)]);
        $details = array_map(fn (string $f) => ['field' => $f, 'issue' => 'REQUEST_INCOMPLETE', 'message' => $message], $fields);

        return new self(422, 'REQUEST_INCOMPLETE', $message, $details);
    }

    /** @param  list<string>  $fields  request columns that are missing or not above zero */
    public static function cargoDimensionsRequired(array $fields): self
    {
        $message = ErrorCatalogue::message('CARGO_DIMENSIONS_REQUIRED', ['fields' => implode(', ', $fields)]);
        $details = array_map(fn (string $f) => ['field' => $f, 'issue' => 'CARGO_DIMENSIONS_REQUIRED', 'message' => $message], $fields);

        return new self(422, 'CARGO_DIMENSIONS_REQUIRED', $message, $details);
    }

    public static function ownEntry(): self
    {
        return new self(403, 'SOD_OWN_ENTRY', ErrorCatalogue::message('SOD_OWN_ENTRY'));
    }

    public static function ownCompletion(): self
    {
        return new self(403, 'SOD_OWN_COMPLETION', ErrorCatalogue::message('SOD_OWN_COMPLETION'));
    }

    public static function stateInvalid(RequestStatus $status): self
    {
        return new self(409, 'REQUEST_STATE_INVALID', ErrorCatalogue::message('REQUEST_STATE_INVALID', ['status' => $status->value]));
    }

    public static function endpointRetired(): self
    {
        return new self(410, 'ENDPOINT_RETIRED', ErrorCatalogue::message('ENDPOINT_RETIRED'));
    }

    /** Stale `expected_updated_at` (API-SPEC 5.1 PATCH): the generic 409. */
    public static function stale(): self
    {
        return new self(409, 'CONFLICT', ErrorCatalogue::message('CONFLICT'));
    }

    // Attachment refusals are `details[].issue` values under 422 VALIDATION_FAILED (additions to API-SPEC 4a).

    public static function attachmentTooLarge(int $maxMb): self
    {
        $message = ErrorCatalogue::message('ATTACHMENT_TOO_LARGE', ['n' => $maxMb]);

        return new self(422, 'VALIDATION_FAILED', $message, [['field' => 'file', 'issue' => 'ATTACHMENT_TOO_LARGE', 'message' => $message]]);
    }

    public static function attachmentTypeNotAllowed(): self
    {
        $message = ErrorCatalogue::message('ATTACHMENT_TYPE_NOT_ALLOWED');

        return new self(422, 'VALIDATION_FAILED', $message, [['field' => 'file', 'issue' => 'ATTACHMENT_TYPE_NOT_ALLOWED', 'message' => $message]]);
    }

    public static function attachmentLimitReached(int $max): self
    {
        $message = ErrorCatalogue::message('ATTACHMENT_LIMIT_REACHED', ['n' => $max]);

        return new self(422, 'VALIDATION_FAILED', $message, [['field' => 'file', 'issue' => 'ATTACHMENT_LIMIT_REACHED', 'message' => $message]]);
    }
}
