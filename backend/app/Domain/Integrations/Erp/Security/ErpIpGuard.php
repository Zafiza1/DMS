<?php

namespace App\Domain\Integrations\Erp\Security;

/**
 * Address ranges the ERP client must never connect to (ADR-0005 D9, SR-31). RFC1918 is the one exception: the ERP is
 * expected on the company network, and only an allow-listed host can resolve here at all. IPv6 forms that embed an
 * IPv4 address (mapped, compatible, NAT64, 6to4) are judged by the embedded address.
 */
class ErpIpGuard
{
    /** @var list<string> CIDR blocks refused for IPv4. */
    private const V4_BLOCKED = [
        '0.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '192.0.0.0/24', '192.0.2.0/24',
        '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
    ];

    /** @var list<string> CIDR blocks refused for IPv6 (fc00::/7 covers every unique-local address). */
    private const V6_BLOCKED = ['::/128', '::1/128', 'fc00::/7', 'fe80::/10', 'fec0::/10', 'ff00::/8', '2001:db8::/32', '100::/64', '2001::/32', '64:ff9b:1::/48'];

    public function isForbidden(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return true; // not an address at all: refuse
        }
        if (strlen($packed) === 4) {
            return $this->v4Forbidden($packed);
        }

        $embedded = $this->embeddedV4($packed);
        if ($embedded !== null) {
            return $this->v4Forbidden($embedded);
        }

        foreach (self::V6_BLOCKED as $cidr) {
            if ($this->inCidr($packed, $cidr)) {
                return true;
            }
        }

        return false;
    }

    private function v4Forbidden(string $packed): bool
    {
        foreach (self::V4_BLOCKED as $cidr) {
            if ($this->inCidr($packed, $cidr)) {
                return true;
            }
        }

        return $packed === "\xff\xff\xff\xff";
    }

    /** The IPv4 address hidden in `::ffff:a.b.c.d`, `::a.b.c.d`, `64:ff9b::/96` and `2002:ab:cd::/16` (6to4). */
    private function embeddedV4(string $packed): ?string
    {
        if (str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")) {
            return substr($packed, 12);
        }
        // IPv4-compatible `::a.b.c.d` (deprecated); `::` and `::1` fall through to the IPv6 list.
        if (str_starts_with($packed, str_repeat("\0", 12)) && substr($packed, 12) !== "\0\0\0\0" && substr($packed, 12) !== "\0\0\0\x01") {
            return substr($packed, 12);
        }
        if (str_starts_with($packed, hex2bin('0064ff9b').str_repeat("\0", 8))) {
            return substr($packed, 12);
        }
        if (str_starts_with($packed, "\x20\x02")) {
            return substr($packed, 2, 4);
        }

        return null;
    }

    private function inCidr(string $packed, string $cidr): bool
    {
        [$net, $bits] = explode('/', $cidr);
        $netPacked = inet_pton($net);
        if ($netPacked === false || strlen($netPacked) !== strlen($packed)) {
            return false;
        }
        $bits = (int) $bits;
        $bytes = intdiv($bits, 8);
        if ($bytes > 0 && substr($packed, 0, $bytes) !== substr($netPacked, 0, $bytes)) {
            return false;
        }
        $rest = $bits % 8;
        if ($rest === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $rest)) & 0xFF;

        return (ord($packed[$bytes]) & $mask) === (ord($netPacked[$bytes]) & $mask);
    }
}
