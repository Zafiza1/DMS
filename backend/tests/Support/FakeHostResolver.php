<?php

namespace Tests\Support;

use App\Domain\Integrations\Erp\Security\HostResolver;

/** Scripted DNS: each lookup of a host returns the next answer (the last one repeats). No network. */
class FakeHostResolver extends HostResolver
{
    public int $calls = 0;

    /** @param  array<string, list<list<string>>>  $answers host => successive answers */
    public function __construct(private array $answers = []) {}

    public function resolve(string $host): array
    {
        $this->calls++;
        $seq = $this->answers[$host] ?? [[]];
        $answer = count($seq) > 1 ? array_shift($seq) : $seq[0];
        $this->answers[$host] = $seq === [] ? [$answer] : (count($seq) > 0 ? $seq : [$answer]);

        return $answer;
    }
}
