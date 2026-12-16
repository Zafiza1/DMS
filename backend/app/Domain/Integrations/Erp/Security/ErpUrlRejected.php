<?php

namespace App\Domain\Integrations\Erp\Security;

use RuntimeException;

/**
 * A connection target was refused before any byte left the server. Carries a stable reason only, never the URL or an
 * address (the message is the reason), so nothing the operator typed or DNS returned reaches logs or responses.
 */
class ErpUrlRejected extends RuntimeException
{
    /** Save-time reasons, shown to the Super Admin as `details[].issue`. */
    public const INSECURE = 'URL_INSECURE';

    public const HOST_NOT_ALLOWED = 'HOST_NOT_ALLOWED';

    public const PORT_NOT_ALLOWED = 'PORT_NOT_ALLOWED';

    /** Request-time reasons (DNS answer), never shown with the address. */
    public const BLOCKED_ADDRESS = 'BLOCKED_ADDRESS';

    public const UNRESOLVABLE = 'UNRESOLVABLE';

    private function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }

    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
