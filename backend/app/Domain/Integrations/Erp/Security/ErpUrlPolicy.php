<?php

namespace App\Domain\Integrations\Erp\Security;

/**
 * The single parser and rule set for an ERP `base_url` (ADR-0005 D9, SR-30, T-070 review F9). Everything downstream
 * (settings save, request time, the model's "host changed" hook) uses the `ErpTarget` this class produces, so no
 * second parser can disagree about which host a URL names.
 *
 * Refused: anything but https (http only in the local environment), user info, backslashes, whitespace and control
 * characters, non-ASCII hosts, query and fragment, a host outside `erp.allowed_hosts` (an empty list denies all) and
 * a port the allow-list does not grant.
 */
class ErpUrlPolicy
{
    /** @throws ErpUrlRejected */
    public function validate(string $url): ErpTarget
    {
        $target = self::parse($url);
        if ($target === null) {
            throw ErpUrlRejected::because(ErpUrlRejected::INSECURE);
        }
        if ($target->scheme !== 'https' && ! ($target->scheme === 'http' && $this->httpPermitted())) {
            throw ErpUrlRejected::because(ErpUrlRejected::INSECURE);
        }

        [$hostListed, $portListed] = $this->allowListMatch($target);
        if (! $hostListed) {
            throw ErpUrlRejected::because(ErpUrlRejected::HOST_NOT_ALLOWED);
        }
        if (! $portListed) {
            throw ErpUrlRejected::because(ErpUrlRejected::PORT_NOT_ALLOWED);
        }

        return $target;
    }

    /**
     * Identity of a stored or submitted URL for the "new host" decision. A URL this policy cannot parse is its own
     * identity (prefixed), so any change from or to it counts as a host change and the secret is discarded.
     */
    public static function identityOf(?string $url): string
    {
        // Query and fragment never change the authority (it ends at `/`, `?` or `#`): cut them so a stored URL with a
        // query still compares by host. Everything else, `@` and backslash forms included, must parse cleanly.
        $target = self::parse((string) preg_replace('/[?#].*\z/s', '', trim((string) $url)));

        return $target !== null ? $target->identity() : 'raw:'.mb_strtolower(trim((string) $url));
    }

    /** Pure syntax: no allow-list, no scheme restriction beyond http/https. Null when the string is not acceptable. */
    public static function parse(string $url): ?ErpTarget
    {
        if ($url === '' || strlen($url) > 255 || preg_match('/[\x00-\x20\x7F\\\\]|[^\x00-\x7F]/', $url) === 1) {
            return null;
        }
        // Authority is everything between `//` and the first `/`, `?` or `#`; user info (`@`) is refused outright.
        if (preg_match('#\A(https?)://([^/?\#@]+)(/[^?\#]*)?\z#i', $url, $m) !== 1) {
            return null; // also refuses query, fragment and `@` anywhere
        }
        $scheme = strtolower($m[1]);
        $authority = $m[2];
        $path = $m[3] ?? '';

        if (preg_match('/\A(?:\[([0-9a-fA-F:.]+)\]|([A-Za-z0-9.-]+))(?::(\d{1,5}))?\z/', $authority, $a) !== 1) {
            return null;
        }
        $host = strtolower($a[1] !== '' ? $a[1] : $a[2]);
        if ($a[1] !== '' && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return null;
        }
        $host = rtrim($host, '.');
        // curl reads a host whose last label is numeric (0177.0.0.1, 2130706433, 0x7f.1) as an IPv4 literal and would skip the
        // pinned lookup: only a canonical dotted quad may look like that.
        $last = substr($host, (int) strrpos('.'.$host, '.'));
        if ($a[1] === '' && preg_match('/\A(?:\d+|0x[0-9a-f]*)\z/', $last) === 1 && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return null;
        }
        if ($host === '' || str_contains($host, '..') || strlen($host) > 253) {
            return null;
        }
        $port = isset($a[3]) && $a[3] !== '' ? (int) $a[3] : ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            return null;
        }
        if (str_contains($path, '/../') || str_ends_with($path, '/..') || str_contains($path, '/./') || str_contains($path, '%')) {
            return null;
        }

        return new ErpTarget($scheme, $host, $port, $path);
    }

    private function httpPermitted(): bool
    {
        return app()->environment('local');
    }

    /** @return array{0: bool, 1: bool} [host is on the list, the port is granted for it] */
    private function allowListMatch(ErpTarget $target): array
    {
        $default = [443];
        if ($this->httpPermitted()) {
            $default[] = 80;
        }
        $hostListed = false;
        $portListed = false;
        foreach ((array) config('erp.allowed_hosts', []) as $entry) {
            $entry = strtolower(trim((string) $entry));
            if ($entry === '') {
                continue;
            }
            $port = null;
            if (preg_match('/\A(.+):(\d{1,5})\z/', $entry, $m) === 1 && ! str_contains($m[1], ':')) {
                [$entry, $port] = [$m[1], (int) $m[2]];
            }
            if ($entry !== $target->host) {
                continue;
            }
            $hostListed = true;
            if ($port === null ? in_array($target->port, $default, true) : $port === $target->port) {
                $portListed = true;
            }
        }

        return [$hostListed, $portListed];
    }
}
