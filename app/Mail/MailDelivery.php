<?php

namespace App\Mail;

use App\Enums\MailDelivery as MailDeliveryMode;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class MailDelivery
{
    public function __construct(
        private MailSettings $mailSettings,
        private ApplyMailSettings $applyMailSettings,
    ) {}

    /**
     * Determine whether outbound mail should use the queue.
     */
    public function shouldQueue(bool $queueByDefault = false): bool
    {
        $settings = $this->mailSettings->current();

        if ($settings === null) {
            return $queueByDefault;
        }

        return $settings->delivery === MailDeliveryMode::Queue;
    }

    /**
     * Get the queue connection used for a mail notification.
     */
    public function connectionForMail(bool $queueByDefault = false): string
    {
        if ($this->shouldQueue($queueByDefault)) {
            return (string) config('queue.default');
        }

        return 'sync';
    }

    /**
     * Send or queue a mailable using the platform delivery setting.
     *
     * @param  string|array<int, string>  $recipient
     */
    public function send(string|array $recipient, Mailable $mailable, bool $queueByDefault = false): void
    {
        $this->applyMailSettings->apply();

        $pendingMail = Mail::to($recipient);

        if ($this->shouldQueue($queueByDefault)) {
            $pendingMail->queue($mailable);

            return;
        }

        $pendingMail->send($mailable);
    }
}
