<?php

namespace App\Modules\Platform;

use App\Modules\Module;

class PlatformModule extends Module
{
    public function key(): string
    {
        return 'platform';
    }

    public function name(): string
    {
        return 'Platform';
    }

    public function description(): string
    {
        return 'Platform administration. Always enabled from this screen.';
    }

    public function category(): string
    {
        return 'foundation';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }

    public function locked(): bool
    {
        return true;
    }
}
