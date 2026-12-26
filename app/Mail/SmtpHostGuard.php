<?php

namespace App\Mail;

use App\Support\Contracts\HostAddressResolver;
use App\Support\PublicNetwork;

class SmtpHostGuard
{
    /**
     * @var list<int>
     */
    public const ALLOWED_PORTS = [25, 465, 587, 2525];

    public const TIMEOUT_SECONDS = 10;

    public function __construct(
        private HostAddressResolver $resolver,
        private PublicNetwork $network,
    ) {}

    /**
     * Explain why an SMTP host and port are unsafe, or null when they are allowed.
     */
    public function reason(?string $host, mixed $port, bool $resolveDns = true): ?string
    {
        if (! is_string($host) || $host === '') {
            return 'Enter a public SMTP hostname.';
        }

        if (! $this->network->isHostname($host)) {
            return 'SMTP hosts must be a public hostname, not an IP address.';
        }

        if (! is_numeric($port) || ! in_array((int) $port, self::ALLOWED_PORTS, true)) {
            return 'SMTP ports must be 25, 465, 587, or 2525.';
        }

        if (! $resolveDns) {
            return null;
        }

        $addresses = $this->resolver->resolve(strtolower($host));

        if ($addresses === []) {
            return 'The SMTP host could not be resolved.';
        }

        foreach ($addresses as $address) {
            if (! $this->network->isPublicIp($address)) {
                return 'SMTP hosts cannot target private or reserved networks.';
            }
        }

        return null;
    }

    /**
     * Resolve a hostname to a previously checked public IP address.
     */
    public function pinnedAddress(string $host): ?string
    {
        $addresses = $this->resolver->resolve(strtolower($host));
        $public = [];

        foreach ($addresses as $address) {
            $normalized = $this->network->normalizeIp($address);

            if ($normalized === null || ! $this->network->isPublicIp($normalized)) {
                return null;
            }

            $public[] = $normalized;
        }

        if ($public === []) {
            return null;
        }

        foreach ($public as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $address;
            }
        }

        return $public[0];
    }
}
