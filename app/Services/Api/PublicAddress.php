<?php

namespace App\Services\Api;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Decides whether we may call an address a customer gave us. Without this,
 * our own server could be asked to open things only it can reach.
 */
class PublicAddress
{
    /** @return string|null why the URL cannot be used, going by how it is written */
    public function problem(string $url, bool $live): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');

        return match (true) {
            ! $parts || filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true) => 'Enter a full web address, like https://example.com/hooks/windsms.',
            $live && $scheme !== 'https' => 'Live endpoints must start with https://.',
            isset($parts['user']) || isset($parts['pass']) => 'Leave the user name and password out of the address.',
            // Not an IP address in any spelling: those end in a number.
            ! preg_match('/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]*[a-z0-9]$/i', $parts['host'] ?? '') => 'Use a domain name that is open to the internet, not an IP address or localhost.',
            ! in_array($parts['port'] ?? ($scheme === 'https' ? 443 : 80), [80, 443], true) => 'Use the normal web port. Others are not supported.',
            default => null,
        };
    }

    /** One public address of the host to connect to, or null if any of them is not public. */
    public function resolve(string $host): ?string
    {
        $found = $this->lookUp($host);

        foreach ($found as $ip) {
            if (! self::isPublic($ip)) {
                return null;
            }
        }

        return $found[0] ?? null;
    }

    public static function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // The flags leave out carrier-grade, benchmark and multicast ranges.
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
                && ! IpUtils::checkIp($ip, ['100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/3']);
        }

        // Only ordinary internet addresses, and none that wrap an IPv4 one.
        return IpUtils::checkIp($ip, '2000::/3')
            && ! IpUtils::checkIp($ip, ['2001::/23', '2001:db8::/32', '2002::/16', '3fff::/20']);
    }

    /** @return string[] IPv4 first, as not every server can use IPv6 */
    protected function lookUp(string $host): array
    {
        $six = @dns_get_record($host, DNS_AAAA) ?: [];

        return [...(gethostbynamel($host) ?: []), ...array_column($six, 'ipv6')];
    }
}
