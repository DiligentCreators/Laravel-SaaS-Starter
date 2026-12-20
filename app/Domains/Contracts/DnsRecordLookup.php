<?php

namespace App\Domains\Contracts;

interface DnsRecordLookup
{
    /**
     * Get TXT record values for the given hostname.
     *
     * @return list<string>
     */
    public function txtRecords(string $hostname): array;
}
