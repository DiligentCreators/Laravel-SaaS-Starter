<?php

namespace App\Enums;

enum EmailLogOrigin: string
{
    case Central = 'central';
    case Tenant = 'tenant';

    /**
     * Get the display label for the email log origin.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }
}
