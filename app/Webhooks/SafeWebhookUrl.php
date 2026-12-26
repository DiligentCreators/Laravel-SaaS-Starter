<?php

namespace App\Webhooks;

use App\Support\Contracts\HostAddressResolver;
use App\Support\PublicNetwork;

class SafeWebhookUrl
{
    public function __construct(
        private HostAddressResolver $resolver,
        private PublicNetwork $network,
    ) {}

    /**
     * Determine whether a webhook URL is safe to store or call.
     */
    public function allows(string $url, bool $resolveDns = false): bool
    {
        return $this->reason($url, $resolveDns) === null;
    }

    /**
     * Explain why a webhook URL is rejected, or null when it is allowed.
     */
    public function reason(string $url, bool $resolveDns = false): ?string
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return 'Enter a valid HTTPS webhook URL.';
        }

        if (strtolower((string) $parts['scheme']) !== 'https') {
            return 'Webhook URLs must use HTTPS.';
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Webhook URLs cannot include credentials.';
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));

        if ($host === '' || $this->isBlockedHost($host)) {
            return 'Webhook URLs cannot target localhost or private networks.';
        }

        if (filter_var($host, FILTER_VALIDATE_IP) || $this->looksLikeIpLiteral($host)) {
            return $this->network->isPublicIp($host) ? null : 'Webhook URLs cannot target localhost or private networks.';
        }

        if (! $resolveDns) {
            return null;
        }

        $addresses = $this->resolver->resolve($host);

        if ($addresses === []) {
            return 'The webhook host could not be resolved.';
        }

        foreach ($addresses as $address) {
            if (! $this->network->isPublicIp($address)) {
                return 'Webhook URLs cannot target localhost or private networks.';
            }
        }

        return null;
    }

    /**
     * Resolve A and AAAA records for a hostname.
     *
     * @return list<string>
     */
    public function resolve(string $host): array
    {
        return $this->resolver->resolve($host);
    }

    /**
     * Determine whether a hostname is obviously local or reserved.
     */
    private function isBlockedHost(string $host): bool
    {
        if (in_array($host, ['localhost', 'localhost.localdomain', 'metadata.google.internal'], true)) {
            return true;
        }

        return str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.lan');
    }

    /**
     * Detect numeric hosts that PHP may not treat as a validated IP.
     */
    private function looksLikeIpLiteral(string $host): bool
    {
        return (bool) preg_match('/^(?:\d{1,3}\.){3}\d{1,3}$/', $host)
            || str_contains($host, ':');
    }
}
