<?php

namespace App\Modules\Support;

use App\Modules\Module;

class SupportModule extends Module
{
    public function key(): string
    {
        return 'support';
    }

    public function name(): string
    {
        return 'Support';
    }

    public function description(): string
    {
        return 'Authenticated team support requests.';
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
