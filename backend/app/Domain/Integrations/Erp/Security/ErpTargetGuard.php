<?php

namespace App\Domain\Integrations\Erp\Security;

/**
 * Request-time SSRF control (ADR-0005 D9). Validates the URL, resolves the host exactly once, refuses the whole
 * target when ANY returned address is in a forbidden range (a mixed answer is a rebinding signal) and returns the
 * address to pin. The caller connects to that address; there is no second lookup to rebind.
 */
class ErpTargetGuard
{
    public function __construct(
        private readonly ErpUrlPolicy $policy,
        private readonly ErpIpGuard $ranges,
        private readonly HostResolver $resolver,
    ) {}

    /** @throws ErpUrlRejected */
    public function pin(string $baseUrl): PinnedTarget
    {
        $target = $this->policy->validate($baseUrl);

        $addresses = $this->resolver->resolve($target->host);
        if ($addresses === []) {
            throw ErpUrlRejected::because(ErpUrlRejected::UNRESOLVABLE);
        }
        foreach ($addresses as $ip) {
            if ($this->ranges->isForbidden($ip)) {
                throw ErpUrlRejected::because(ErpUrlRejected::BLOCKED_ADDRESS);
            }
        }

        return new PinnedTarget($target, $addresses[0]);
    }
}
