<?php

namespace App\Modules\Domains;

use App\Modules\Module;

class DomainsModule extends Module
{
    public function key(): string
    {
        return 'domains';
    }

    public function name(): string
    {
        return 'Domains';
    }

    public function description(): string
    {
        return 'Subdomain and custom domain resolution.';
    }

    public function category(): string
    {
        return 'optional';
    }

    public function enabledByDefault(): bool
    {
        return false;
    }
}
