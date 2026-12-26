<?php

namespace App\Modules\Api;

use App\Modules\Module;

class ApiModule extends Module
{
    public function key(): string
    {
        return 'api';
    }

    public function name(): string
    {
        return 'API';
    }

    public function description(): string
    {
        return 'Create and manage API tokens for signed-in access.';
    }

    public function category(): string
    {
        return 'foundation';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return [
            $this->permission('api.view', 'View API tokens', 'api', 'API tokens', 'view'),
            $this->permission('api.edit', 'Manage API tokens', 'api', 'API tokens', 'edit'),
        ];
    }
}
