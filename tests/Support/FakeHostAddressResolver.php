<?php

namespace Tests\Support;

use App\Support\Contracts\HostAddressResolver;
use App\Support\PhpHostAddressResolver;

class FakeHostAddressResolver implements HostAddressResolver
{
    /**
     * @param  array<string, list<string>>  $map
     */
    public function __construct(
        private PhpHostAddressResolver $fallback,
        private array $map = [],
    ) {}

    /**
     * @param  list<string>  $addresses
     */
    public function set(string $host, array $addresses): void
    {
        $this->map[strtolower($host)] = $addresses;
    }

    /**
     * Resolve A and AAAA addresses for a hostname.
     *
     * @return list<string>
     */
    public function resolve(string $host): array
    {
        $host = strtolower($host);

        if (array_key_exists($host, $this->map)) {
            return $this->map[$host];
        }

        return $this->fallback->resolve($host);
    }
}
