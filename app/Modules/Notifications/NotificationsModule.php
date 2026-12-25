<?php

namespace App\Modules\Notifications;

use App\Modules\Module;

class NotificationsModule extends Module
{
    public function key(): string
    {
        return 'notifications';
    }

    public function name(): string
    {
        return 'Notifications';
    }

    public function description(): string
    {
        return 'In-app notification center.';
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
            $this->permission('notifications.view', 'View notifications', 'notifications', 'Notifications', 'view'),
        ];
    }
}
