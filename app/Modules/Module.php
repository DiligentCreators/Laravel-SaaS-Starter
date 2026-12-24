<?php

namespace App\Modules;

use App\Modules\Contracts\SaasModule;

abstract class Module implements SaasModule
{
    /**
     * Determine whether Central cannot turn this module off.
     */
    public function locked(): bool
    {
        return false;
    }
}
