<?php

namespace App\Modules\Realtime;

use App\Modules\Module;

class RealtimeModule extends Module
{
    public function key(): string
    {
        return 'realtime';
    }

    public function name(): string
    {
        return 'Realtime';
    }

    public function description(): string
    {
        return 'Realtime broadcasting through Reverb.';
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
