<?php

namespace App\Modules\Sms;

use App\Modules\Module;

class SmsModule extends Module
{
    public function key(): string
    {
        return 'sms';
    }

    public function name(): string
    {
        return 'SMS';
    }

    public function description(): string
    {
        return 'SMS sender skeleton for product code.';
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
