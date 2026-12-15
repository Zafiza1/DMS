<?php

namespace Tests\Feature\Auth;

use Illuminate\Contracts\Hashing\Hasher;

/** Test double: forwards to the real hasher and counts `check()` calls (constant behaviour, ST-49). */
final class CountingHasher implements Hasher
{
    public int $checks = 0;

    public function __construct(private readonly Hasher $inner) {}

    public function info($hashedValue)
    {
        return $this->inner->info($hashedValue);
    }

    public function make($value, array $options = [])
    {
        return $this->inner->make($value, $options);
    }

    public function check($value, $hashedValue, array $options = [])
    {
        $this->checks++;

        return $this->inner->check($value, $hashedValue, $options);
    }

    public function needsRehash($hashedValue, array $options = [])
    {
        return $this->inner->needsRehash($hashedValue, $options);
    }
}
