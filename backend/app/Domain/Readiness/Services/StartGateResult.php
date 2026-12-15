<?php

namespace App\Domain\Readiness\Services;

/** Outcome of the start-trip gate (AD-03): `reasons` are catalogue codes of API-SPEC 4a C that block the start; `warnings` never do. */
final class StartGateResult
{
    /**
     * @param  list<string>  $reasons
     * @param  list<string>  $warnings
     */
    public function __construct(
        public readonly array $reasons,
        public readonly array $warnings,
        public readonly bool $loadingCheckRequired,
    ) {}

    public function startable(): bool
    {
        return $this->reasons === [];
    }
}
