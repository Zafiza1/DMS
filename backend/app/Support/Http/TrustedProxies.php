<?php

namespace App\Support\Http;

/**
 * Parses TRUSTED_PROXIES (T-052 review F1). Empty or unset means no proxy is trusted, so `$request->ip()` is the TCP
 * peer. A wildcard (`*`, `0.0.0.0/0`, `::/0`) is dropped: trusting every peer lets a client choose its own
 * lockout key through X-Forwarded-For.
 */
final class TrustedProxies
{
    /** @return list<string> */
    public static function fromEnv(mixed $value): array
    {
        if (! is_string($value)) {
            return [];
        }
        $list = [];
        foreach (explode(',', $value) as $entry) {
            $entry = trim($entry);
            if ($entry === '' || in_array($entry, ['*', '**', '0.0.0.0/0', '::/0', '0.0.0.0/0,::/0'], true)) {
                continue;
            }
            $list[] = $entry;
        }

        return $list;
    }
}
