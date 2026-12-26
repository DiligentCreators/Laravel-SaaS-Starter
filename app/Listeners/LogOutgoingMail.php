<?php

namespace App\Listeners;

use App\Mail\EmailLogger;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Symfony\Component\Mime\Email;

class LogOutgoingMail
{
    public function __construct(private EmailLogger $emailLogger) {}

    /**
     * Record mail as it is being sent or after it has been accepted.
     */
    public function handle(MessageSending|MessageSent $event): void
    {
        if ($event instanceof MessageSending) {
            $this->emailLogger->recordSending($event->message, $event->data);

            return;
        }

        $message = $event->sent->getOriginalMessage();

        if (! $message instanceof Email) {
            return;
        }

        $this->emailLogger->recordSent($message, $event->sent->getMessageId());
    }
}
