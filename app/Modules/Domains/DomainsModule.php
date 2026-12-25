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

    public function permissions(): array
    {
        return [
            $this->permission('domains.view', 'View domains', 'domains', 'Domains', 'view'),
            $this->permission('domains.create', 'Add domains', 'domains', 'Domains', 'create'),
            $this->permission('domains.edit', 'Verify domains', 'domains', 'Domains', 'edit'),
            $this->permission('domains.delete', 'Delete domains', 'domains', 'Domains', 'delete'),
        ];
    }
}
