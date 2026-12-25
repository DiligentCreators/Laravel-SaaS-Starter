<?php

namespace App\Mail;

use App\Enums\MailDriver;
use App\Models\MailSetting;
use Illuminate\Support\Facades\Mail;

class ApplyMailSettings
{
    public function __construct(private MailSettings $mailSettings) {}

    /**
     * Apply stored mail settings to the runtime mail configuration.
     */
    public function apply(): void
    {
        $settings = $this->mailSettings->current();

        if ($settings === null) {
            return;
        }

        config([
            'mail.default' => $settings->mailer->value,
            'mail.from.address' => $settings->from_address,
            'mail.from.name' => $settings->from_name,
        ]);

        match ($settings->mailer) {
            MailDriver::Log => $this->applyLog(),
            MailDriver::Smtp => $this->applySmtp($settings),
            MailDriver::Postmark => $this->applyPostmark($settings),
            MailDriver::Mailgun => $this->applyMailgun($settings),
            MailDriver::Ses => $this->applySes($settings),
        };

        Mail::purge($settings->mailer->value);
    }

    /**
     * Keep the log mailer available for local and staging delivery.
     */
    private function applyLog(): void
    {
        config([
            'mail.mailers.log' => [
                'transport' => 'log',
                'channel' => config('mail.mailers.log.channel'),
            ],
        ]);
    }

    /**
     * Apply custom SMTP credentials from platform settings.
     */
    private function applySmtp(MailSetting $settings): void
    {
        config([
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'scheme' => $settings->smtp_scheme,
                'host' => $settings->smtp_host,
                'port' => $settings->smtp_port,
                'username' => $settings->smtp_username,
                'password' => $settings->smtp_password,
                'timeout' => null,
                'local_domain' => config('mail.mailers.smtp.local_domain'),
            ],
        ]);
    }

    /**
     * Send Postmark mail through the provider SMTP endpoint.
     */
    private function applyPostmark(MailSetting $settings): void
    {
        $token = $settings->postmark_token ?: config('services.postmark.key');

        config([
            'services.postmark.key' => $token,
            'mail.mailers.postmark' => [
                'transport' => 'smtp',
                'scheme' => 'smtp',
                'host' => 'smtp.postmarkapp.com',
                'port' => 587,
                'username' => $token,
                'password' => $token,
                'timeout' => null,
                'local_domain' => config('mail.mailers.smtp.local_domain'),
                'message_stream_id' => $settings->postmark_message_stream,
            ],
        ]);
    }

    /**
     * Send Mailgun mail through the provider SMTP endpoint.
     */
    private function applyMailgun(MailSetting $settings): void
    {
        $secret = $settings->mailgun_secret ?: config('services.mailgun.secret');
        $region = $settings->mailgun_region === 'eu' ? 'eu' : 'us';

        config([
            'services.mailgun.domain' => $settings->mailgun_domain,
            'services.mailgun.secret' => $secret,
            'services.mailgun.username' => $settings->mailgun_username,
            'mail.mailers.mailgun' => [
                'transport' => 'smtp',
                'scheme' => 'smtp',
                'host' => $region === 'eu' ? 'smtp.eu.mailgun.org' : 'smtp.mailgun.org',
                'port' => 587,
                'username' => $settings->mailgun_username,
                'password' => $secret,
                'timeout' => null,
                'local_domain' => $settings->mailgun_domain,
            ],
        ]);
    }

    /**
     * Apply Amazon SES credentials from platform settings, falling back to AWS_* config.
     */
    private function applySes(MailSetting $settings): void
    {
        $key = $settings->ses_key ?: config('services.ses.key');
        $secret = $settings->ses_secret ?: config('services.ses.secret');
        $region = $settings->ses_region ?: config('services.ses.region', 'us-east-1');

        config([
            'services.ses.key' => $key,
            'services.ses.secret' => $secret,
            'services.ses.region' => $region,
            'mail.mailers.ses' => [
                'transport' => 'ses',
            ],
        ]);
    }
}
