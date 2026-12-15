<?php

namespace App\Domain\Integrations\Erp\Security;

/** The validated target plus the one IP chosen for it: the connection goes to `$ip` and nowhere else. */
final readonly class PinnedTarget
{
    public function __construct(public ErpTarget $target, public string $ip) {}

    /** Value for CURLOPT_RESOLVE: curl connects to the pinned address and performs no DNS lookup of its own. */
    public function curlResolve(): string
    {
        $ip = str_contains($this->ip, ':') ? '['.$this->ip.']' : $this->ip;

        return $this->target->host.':'.$this->target->port.':'.$ip;
    }
}
