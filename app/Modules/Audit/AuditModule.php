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
        return 'Review recent workspace activity.';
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
            $this->permission('audit.view', 'View audit log', 'audit', 'Audit log', 'view'),
        ];
    }
}
