<?php

namespace App\Enums;

enum MailDelivery: string
{
    case Queue = 'queue';
    case Request = 'request';

    /**
     * Get the display label for the delivery mode.
     */
    public function label(): string
    {
        return match ($this) {
            self::Queue => 'Queue',
            self::Request => 'On request',
        };
    }
}
