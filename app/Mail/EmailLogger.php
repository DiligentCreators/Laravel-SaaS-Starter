<?php

namespace App\Mail;

use App\Enums\EmailLogOrigin;
use App\Enums\EmailLogStatus;
use App\Models\EmailLog;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

class EmailLogger
{
    public const CONTEXT_KEY = 'email_log_id';

    public function __construct(
        private EmailLogOriginResolver $originResolver,
        private EmailBodyRedactor $redactor,
    ) {}

    /**
     * Record an email before the mailer attempts delivery.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordSending(Email $message, array $data = []): void
    {
        if (! Schema::hasTable('email_logs') || ! Schema::hasColumn('email_logs', 'origin')) {
            return;
        }

        $stamp = $this->originResolver->resolve($message, $data);

        if ($stamp === null) {
            return;
        }

        $from = $message->getFrom()[0] ?? null;
        $workspaceMailer = Context::getHidden(WorkspaceMailSender::CONTEXT_MAILER);

        $log = EmailLog::query()->create([
            'team_id' => $stamp['team_id'],
            'origin' => $stamp['origin'],
            'mailer' => is_string($workspaceMailer) && $workspaceMailer !== ''
                ? $workspaceMailer
                : (string) config('mail.default'),
            'status' => EmailLogStatus::Sending,
            'from_address' => $from?->getAddress(),
            'from_name' => $from?->getName() ?: null,
            'to' => $this->addresses($message->getTo()),
            'cc' => $this->addresses($message->getCc()),
            'bcc' => $this->addresses($message->getBcc()),
            'reply_to' => $this->addresses($message->getReplyTo()),
            'subject' => $message->getSubject(),
            'html_body' => $this->body($message->getHtmlBody()),
            'text_body' => $this->body($message->getTextBody()),
        ]);

        $message->getHeaders()->addTextHeader('X-Email-Log-Id', (string) $log->id);
        Context::addHidden(self::CONTEXT_KEY, $log->id);
    }

    /**
     * Mark the current email log as sent.
     */
    public function recordSent(Email $message, ?string $messageId = null): void
    {
        $log = $this->logFromMessage($message);

        if ($log === null) {
            return;
        }

        $log->forceFill([
            'status' => EmailLogStatus::Sent,
            'message_id' => $messageId,
            'sent_at' => now(),
            'error' => null,
        ])->save();

        Context::forgetHidden(self::CONTEXT_KEY);
    }

    /**
     * Mark the in-flight email log as failed.
     */
    public function markCurrentFailed(Throwable $exception): void
    {
        $logId = Context::getHidden(self::CONTEXT_KEY);

        if (! is_numeric($logId) || ! Schema::hasTable('email_logs')) {
            return;
        }

        $log = EmailLog::query()->find((int) $logId);

        if ($log === null || $log->status !== EmailLogStatus::Sending) {
            return;
        }

        $log->forceFill([
            'status' => EmailLogStatus::Failed,
            'error' => $this->failureMessage($log, $exception),
            'failed_at' => now(),
        ])->save();

        Context::forgetHidden(self::CONTEXT_KEY);
    }

    /**
     * Resolve the email log attached to a Symfony message.
     */
    private function logFromMessage(Email $message): ?EmailLog
    {
        if (! Schema::hasTable('email_logs')) {
            return null;
        }

        $header = $message->getHeaders()->get('X-Email-Log-Id');
        $logId = $header?->getBodyAsString() ?? Context::getHidden(self::CONTEXT_KEY);

        if (! is_numeric($logId)) {
            return null;
        }

        return EmailLog::query()->find((int) $logId);
    }

    /**
     * Normalize Symfony addresses for storage.
     *
     * @param  array<int, Address>  $addresses
     * @return list<array{address: string, name: string|null}>
     */
    private function addresses(array $addresses): array
    {
        return array_values(array_map(
            fn (Address $address): array => [
                'address' => $address->getAddress(),
                'name' => $address->getName() !== '' ? $address->getName() : null,
            ],
            $addresses,
        ));
    }

    /**
     * Store a bounded, redacted copy of an email body.
     */
    private function body(mixed $body): ?string
    {
        if (! is_string($body) || $body === '') {
            return null;
        }

        return Str::limit((string) $this->redactor->redact($body), 200000, '');
    }

    /**
     * Hide provider banners from tenant-visible logs.
     */
    private function failureMessage(EmailLog $log, Throwable $exception): string
    {
        if ($log->origin === EmailLogOrigin::Tenant || Context::getHidden(WorkspaceMailSender::CONTEXT_MAILER)) {
            return WorkspaceMailSender::FAILURE_MESSAGE;
        }

        return Str::limit($exception->getMessage(), 2000);
    }
}
