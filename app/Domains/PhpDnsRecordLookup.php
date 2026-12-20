<?php

namespace App\Domains;

use App\Domains\Contracts\DnsRecordLookup;

class PhpDnsRecordLookup implements DnsRecordLookup
{
    /**
     * Get TXT record values for the given hostname.
     *
     * @return list<string>
     */
    public function txtRecords(string $hostname): array
    {
        $records = @dns_get_record($hostname, DNS_TXT);

        if (! is_array($records)) {
            return [];
        }

        return array_values(collect($records)
            ->map(function (array $record): ?string {
                $value = $record['txt'] ?? null;

                return is_string($value) ? $value : null;
            })
            ->filter()
            ->all());
    }
}
