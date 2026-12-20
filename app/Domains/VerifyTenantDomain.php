<?php

namespace App\Domains;

use App\Domains\Contracts\DnsRecordLookup;
use App\Models\TenantDomain;

class VerifyTenantDomain
{
    public function __construct(private DnsRecordLookup $dnsRecordLookup) {}

    /**
     * Verify domain ownership from the published DNS TXT record.
     */
    public function handle(TenantDomain $domain): bool
    {
        $records = $this->dnsRecordLookup->txtRecords($domain->verificationHost());

        if (! in_array($domain->verificationValue(), $records, true)) {
            return false;
        }

        $domain->forceFill(['verified_at' => now()])->save();

        return true;
    }
}
