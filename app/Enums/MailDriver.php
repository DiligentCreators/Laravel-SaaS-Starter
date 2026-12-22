<?php

namespace App\Enums;

enum MailDriver: string
{
    case Log = 'log';
    case Smtp = 'smtp';
    case Postmark = 'postmark';
    case Mailgun = 'mailgun';

    /**
     * Get the display label for the mail driver.
     */
    public function label(): string
    {
        return match ($this) {
            self::Log => 'Log',
            self::Smtp => 'SMTP',
            self::Postmark => 'Postmark',
            self::Mailgun => 'Mailgun',
        };
    }
}
