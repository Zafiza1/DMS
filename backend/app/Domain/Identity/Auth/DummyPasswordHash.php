<?php

namespace App\Domain\Identity\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A hash of a random secret made with the configured hasher, so that a login for an unknown or inactive account
 * costs the same `Hash::check` as a real one (SECURITY-PLAN 4.1, SR-49). Cached per hasher setting so the hash is
 * made once, not on every request.
 */
final class DummyPasswordHash
{
    public static function value(): string
    {
        $key = 'login.dummy_hash.'.config('hashing.driver').'.'.config('hashing.bcrypt.rounds').'.'.config('hashing.argon.memory').'.'.config('hashing.argon.time');

        return Cache::rememberForever($key, fn () => Hash::make(Str::random(40)));
    }
}
