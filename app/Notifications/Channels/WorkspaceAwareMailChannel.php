<?php

namespace App\Notifications\Channels;

use App\Mail\WorkspaceMailSender;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Mail\Markdown;
use Illuminate\Mail\SentMessage;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;

class WorkspaceAwareMailChannel extends MailChannel
{
    public function __construct(
        MailFactory $mailer,
        Markdown $markdown,
        private WorkspaceMailSender $workspaceMailSender,
    ) {
        parent::__construct($mailer, $markdown);
    }

    /**
     * Send the given notification through the workspace mailer when it opted in.
     *
     * @param  mixed  $notifiable
     * @return SentMessage|null
     */
    public function send($notifiable, Notification $notification)
    {
        if ($this->workspaceMailSender->shouldUseForNotification($notification)) {
            return $this->workspaceMailSender->sendNotification($notifiable, $notification);
        }

        return parent::send($notifiable, $notification);
    }
}
