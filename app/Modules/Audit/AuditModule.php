<?php

namespace App\Modules\Audit;

use App\Modules\Module;

class AuditModule extends Module
{
    public function key(): string
    {
        return 'audit';
    }

    public function name(): string
    {
        return 'Audit';
    }

    public function description(): string
    {
        return 'Append-only team audit log.';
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
