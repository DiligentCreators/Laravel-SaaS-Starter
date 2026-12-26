<?php

namespace App\Support;

class PublicNetwork
{
    /**
     * IPv4 ranges that must never be targeted by tenant-controlled outbound connections.
     *
     * @var list<string>
     */
    private const BLOCKED_IPV4_CIDRS = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
    ];

    /**
     * Determine whether an IP address is publicly routable.
     */
    public function isPublicIp(string $ip): bool
    {
        $normalized = $this->normalizeIp($ip);

        if ($normalized === null) {
            return false;
        }

        if (filter_var($normalized, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($normalized, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return ! $this->ipv4IsBlocked($normalized);
        }

        return ! $this->ipv6IsBlocked($normalized);
    }

    /**
     * Determine whether a hostname is a syntactically valid DNS hostname.
     */
    public function isHostname(string $host): bool
    {
        $host = strtolower(trim($host));

        if ($host === '' || strlen($host) > 253 || filter_var($host, FILTER_VALIDATE_IP) || str_contains($host, ':')) {
            return false;
        }

        return (bool) preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host);
    }

    /**
     * Unwrap IPv4-mapped IPv6 addresses so reserved IPv4 checks still apply.
     */
    public function normalizeIp(string $ip): ?string
    {
        $ip = strtolower(trim($ip, '[]'));

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        if (str_starts_with($ip, '::ffff:')) {
            $mapped = substr($ip, 7);

            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $mapped;
            }
        }

        return $ip;
    }

    /**
     * Determine whether an IPv4 address falls in a blocked CIDR.
     */
    private function ipv4IsBlocked(string $ip): bool
    {
        foreach (self::BLOCKED_IPV4_CIDRS as $cidr) {
            if ($this->ipv4InCidr($ip, $cidr)) {
                return true;
            }
        }

        return $ip === '255.255.255.255';
    }

    /**
     * Determine whether an IPv6 address is local, mapped, or otherwise reserved.
     */
    private function ipv6IsBlocked(string $ip): bool
    {
        $packed = inet_pton($ip);

        if ($packed === false) {
            return true;
        }

        if ($ip === '::' || $ip === '::1') {
            return true;
        }

        $first = ord($packed[0]);
        $second = ord($packed[1]);

        if (($first & 0xFE) === 0xFC) {
            return true;
        }

        if ($first === 0xFE && ($second & 0xC0) === 0x80) {
            return true;
        }

        if ($first === 0xFF) {
            return true;
        }

        if (str_starts_with($ip, '2001:db8:')) {
            return true;
        }

        if (str_starts_with($ip, '2002:')) {
            return true;
        }

        if (str_starts_with($ip, '64:ff9b:')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether an IPv4 address belongs to a CIDR block.
     */
    private function ipv4InCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $mask = -1 << (32 - (int) $bits);

        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}
