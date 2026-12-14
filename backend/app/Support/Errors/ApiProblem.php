<?php

namespace App\Support\Errors;

use RuntimeException;

/**
 * A business refusal with a stable catalogue code (API-SPEC 4 and 4a). Throw it from any domain code; the one
 * exception renderer (`ErrorRenderer`) turns it into `{error: {code, message, details, correlationId}}`.
 *
 * Prefer `ApiProblem::of('CODE', [...params])`: status and Indonesian message come from the catalogue, and an
 * unknown code fails loudly. The constructor stays open for subclasses that carry their own wording.
 */
class ApiProblem extends RuntimeException
{
    /**
     * @param  list<array<string, mixed>>  $details  `[{field, issue, message, ...}]`
     * @param  array<string, mixed>  $extra  additive top-level keys kept beside `error` (for example `validation`)
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        public readonly array $extra = [],
        public readonly array $headers = [],
    ) {
        ErrorCatalogue::entry($errorCode); // an uncatalogued code fails where it is thrown, not in production
        parent::__construct($message);
    }

    /**
     * @param  array<string, scalar|null>  $params  values for the `:name` placeholders of the message
     * @param  list<array<string, mixed>>  $details
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public static function of(string $code, array $params = [], array $details = [], array $extra = [], ?int $status = null, array $headers = []): static
    {
        return new static($status ?? ErrorCatalogue::status($code), $code, ErrorCatalogue::message($code, $params), $details, $extra, $headers);
    }
}
