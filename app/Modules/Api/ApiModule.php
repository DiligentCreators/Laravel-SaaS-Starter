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
        return 'Versioned Sanctum API tokens.';
    }

    public function category(): string
    {
        return 'foundation';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }
}
