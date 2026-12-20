<?php

namespace App\Sms\Contracts;

interface SmsSender
{
    /**
     * Send a text message to the given phone number.
     */
    public function send(string $to, string $message): void;
}
