<?php

namespace App\Domain\Integrations\Erp\Exceptions;

use RuntimeException;

/**
 * An ERP read failed in a way that ends the run. Carries only a stable code from the catalogue; the message is the
 * code itself so no ERP-supplied text, URL or credential can travel with the exception (ADR-0005 D8). `detail` is for
 * the run log and is made only of our own words: the API path, the HTTP status, names of fields.
 */
class ErpAdapterException extends RuntimeException
{
    public const UNREACHABLE = 'ERP_UNREACHABLE';

    public const TIMEOUT = 'ERP_TIMEOUT';

    public const AUTH_FAILED = 'ERP_AUTH_FAILED';

    public const PAYLOAD_INVALID = 'PAYLOAD_INVALID';

    public const ORDER_VIOLATION = 'ERP_ORDER_VIOLATION';

    public const CODES = [self::UNREACHABLE, self::TIMEOUT, self::AUTH_FAILED, self::PAYLOAD_INVALID, self::ORDER_VIOLATION];

    private function __construct(public readonly string $reason, public readonly ?string $detail = null)
    {
        parent::__construct($reason);
    }

    public static function because(string $reason, ?string $detail = null): self
    {
        return new self(in_array($reason, self::CODES, true) ? $reason : self::UNREACHABLE, $detail);
    }
}
