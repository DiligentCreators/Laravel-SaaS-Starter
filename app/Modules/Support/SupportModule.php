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
        return 'Send support requests from signed-in members.';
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
            $this->permission('support.view', 'View support requests', 'support', 'Support', 'view'),
            $this->permission('support.create', 'Send support requests', 'support', 'Support', 'create'),
        ];
    }
}
