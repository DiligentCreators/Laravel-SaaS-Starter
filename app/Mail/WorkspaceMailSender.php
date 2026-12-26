<?php

namespace App\Mail;

use App\Enums\MailDriver;
use App\Mail\Contracts\UsesWorkspaceMailer;
use App\Models\TeamMailSetting;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

class WorkspaceMailSender
{
    public const CONTEXT_MAILER = 'workspace_mailer';

    public const FAILURE_MESSAGE = 'The workspace mail provider could not send this message.';

    public function __construct(
        private ApplyTenantMailSettings $applyTenantMailSettings,
        private Markdown $markdown,
    ) {}

    /**
     * Determine whether a notification opted into the workspace mailer.
     */
    public function shouldUseForNotification(Notification $notification): bool
    {
        return $notification instanceof UsesWorkspaceMailer
            && $this->applyTenantMailSettings->currentOverride() instanceof TeamMailSetting;
    }

    /**
     * Send a mailable, using the workspace provider only when explicitly requested.
     *
     * @param  string|array<int, string>  $recipient
     */
    public function send(string|array $recipient, Mailable $mailable, bool $allowWorkspaceMailer = false): void
    {
        $settings = $allowWorkspaceMailer ? $this->applyTenantMailSettings->currentOverride() : null;

        if (! $settings instanceof TeamMailSetting) {
            Mail::to($recipient)->send($mailable);

            return;
        }

        $this->usingWorkspaceMailer($settings, function () use ($recipient, $mailable, $settings): void {
            if ($this->mailIsFaked()) {
                Mail::to($recipient)->send($mailable);

                return;
            }

            $this->applyTenantMailSettings->mailerFor($settings)->to($recipient)->send($mailable);
        });
    }

    /**
     * Send an allowlisted notification through an isolated workspace mailer.
     */
    public function sendNotification(object $notifiable, Notification $notification): mixed
    {
        $settings = $this->applyTenantMailSettings->currentOverride();

        if (! $settings instanceof TeamMailSetting) {
            return (new MailChannel(Mail::getFacadeRoot(), $this->markdown))->send($notifiable, $notification);
        }

        return $this->usingWorkspaceMailer($settings, function () use ($notifiable, $notification, $settings): mixed {
            if ($this->mailIsFaked()) {
                return (new MailChannel(Mail::getFacadeRoot(), $this->markdown))->send($notifiable, $notification);
            }

            $factory = new SingleMailerFactory($this->applyTenantMailSettings->mailerFor($settings));

            return (new MailChannel($factory, $this->markdown))->send($notifiable, $notification);
        });
    }

    /**
     * Stamp the workspace mailer for logging and convert provider failures to a generic error.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function usingWorkspaceMailer(TeamMailSetting $settings, callable $callback): mixed
    {
        Context::addHidden(
            self::CONTEXT_MAILER,
            $settings->mailer instanceof MailDriver ? $settings->mailer->value : 'smtp',
        );

        try {
            return $callback();
        } catch (Throwable $exception) {
            report($exception);

            throw new \RuntimeException(self::FAILURE_MESSAGE, previous: $exception);
        } finally {
            Context::forgetHidden(self::CONTEXT_MAILER);
        }
    }

    /**
     * Determine whether the mail facade is currently faked.
     */
    private function mailIsFaked(): bool
    {
        return Mail::getFacadeRoot() instanceof MailFake;
    }
}
