<?php

namespace App\Modules\Branches;

use App\Modules\Module;

class BranchesModule extends Module
{
    public function key(): string
    {
        return 'branches';
    }

    public function name(): string
    {
        return 'Branches';
    }

    public function description(): string
    {
        return 'Team branches and branch membership.';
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
