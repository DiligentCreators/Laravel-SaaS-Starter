<?php

namespace App\Enums;

enum EmailLogStatus: string
{
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';

    /**
     * Get the display label for the email log status.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }
}
