<?php

namespace App\Support;

use App\Support\Contracts\HostAddressResolver;

class PhpHostAddressResolver implements HostAddressResolver
{
    /**
     * Resolve A and AAAA addresses for a hostname.
     *
     * @return list<string>
     */
    public function resolve(string $host): array
    {
        $addresses = [];

        $ipv4 = gethostbynamel($host);

        if (is_array($ipv4)) {
            $addresses = [...$addresses, ...$ipv4];
        }

        $aaaa = @dns_get_record($host, DNS_AAAA);

        if (is_array($aaaa)) {
            foreach ($aaaa as $record) {
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
