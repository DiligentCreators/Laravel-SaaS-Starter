<?php

namespace App\Sms;

use App\Sms\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

class LogSmsSender implements SmsSender
{
    /**
     * Write the outbound message to the application log.
     */
    public function send(string $to, string $message): void
    {
        Log::info('SMS message queued for the log driver.', [
            'to' => $to,
            'from' => config('sms.from'),
            'message' => $message,
        ]);
    }
}
