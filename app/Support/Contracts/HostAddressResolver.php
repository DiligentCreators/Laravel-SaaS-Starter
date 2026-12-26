<?php

namespace App\Support\Contracts;

interface HostAddressResolver
{
    /**
     * Resolve A and AAAA addresses for a hostname.
     *
     * @return list<string>
     */
    public function resolve(string $host): array;
}
